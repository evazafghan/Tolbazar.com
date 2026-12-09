<?php

namespace App\Modules\Auctions\Http\Controllers;

use App\Modules\Auctions\Models\Auction;
use App\Modules\Auctions\Models\AuctionImage;
use App\Modules\Auctions\Models\SellerProfile;
use App\Modules\Auctions\Services\AuctionPresenter;
use App\Modules\Auctions\Services\AuctionWorkflow;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Media\ImageProcessor;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\TranslatableText;
use App\Modules\Verticals\Contracts\VerticalDetails;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A customer's seller profile and their own auctions (AUCTION_ENGINE.md §1–2). Every lookup is
 * scoped to the caller: another seller's auction is 404.
 */
final class MyAuctionController
{
    public function __construct(
        private readonly AuctionWorkflow $workflow,
        private readonly AuctionPresenter $present,
        private readonly ProductCatalog $catalog,
        private readonly GeoDirectory $geo,
        private readonly ImageProcessor $images,
        private readonly UserDirectory $users,
        private readonly VerticalDetails $verticals,
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $p = SellerProfile::query()->where('user_id', $this->me($request))->first() ?? throw ProblemException::make(404, 'NOT_FOUND');

        return response()->json(['data' => $this->present->profile($p, own: true)]);
    }

    /** Create or update the caller's seller profile. Active at once; the phone is already verified. */
    public function saveProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:80'],
            'province' => ['required', 'string', 'max:10'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $province = $this->geo->provinceByCode($data['province']);
        if ($province === null || ! $province->isActive) {
            throw ValidationException::withMessages(['province' => __('validation.exists', ['attribute' => 'province'])]);
        }
        $me = $this->me($request);
        if (! ($this->users->find($me)?->phoneVerified ?? false)) {
            throw ProblemException::make(403, 'PHONE_NOT_VERIFIED');
        }
        $p = SellerProfile::query()->where('user_id', $me)->first();
        $created = $p === null;
        $p ??= new SellerProfile;
        $p->forceFill(['user_id' => $me, 'display_name' => trim($data['display_name']), 'province_id' => $province->id, 'bio' => $data['bio'] ?? null])->save();
        Audit::record($created ? 'auctions.seller_profile_created' : 'auctions.seller_profile_updated', $p);

        return response()->json(['data' => $this->present->profile($p->refresh(), own: true)], $created ? 201 : 200);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['draft', 'pending_review', 'scheduled', 'live', 'won', 'unsold', 'cancelled', 'rejected'])]]);
        $me = $this->me($request);
        $rows = Auction::query()->where('seller_id', $me)->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->with('images')->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn (Auction $a) => $this->present->auction($a, $me))->all()]);
    }

    public function store(Request $request): JsonResponse
    {
        $attributes = $this->attributes($request, partial: false);
        $details = $this->detailsInput($request, (int) $attributes['category_id']);
        $a = DB::transaction(function () use ($request, $attributes, $details) {
            $a = $this->workflow->create($this->me($request), $attributes, $request->ip());
            $this->saveDetails($a, ...$details);

            return $a;
        });

        return response()->json(['data' => $this->present->auction($a->refresh(), $a->seller_id, detail: true)], 201);
    }

    public function show(Request $request, string $auction): JsonResponse
    {
        $a = $this->mine($request, $auction);

        return response()->json(['data' => $this->present->auction($a, $a->seller_id, detail: true)]);
    }

    public function update(Request $request, string $auction): JsonResponse
    {
        $a = $this->mine($request, $auction);
        if ($a->status !== 'draft') {
            throw ProblemException::make(409, 'AUCTION_STATUS_CONFLICT', ['status' => $a->status]);
        }
        $attributes = $this->attributes($request, partial: true, current: $a);
        $details = $this->detailsInput($request, (int) ($attributes['category_id'] ?? $a->category_id));
        $a = DB::transaction(function () use ($a, $attributes, $details) {
            $a = $this->workflow->update($a, $attributes);
            $this->saveDetails($a, ...$details);

            return $a;
        });

        return response()->json(['data' => $this->present->auction($a->refresh(), $a->seller_id, detail: true)]);
    }

    public function submit(Request $request, string $auction): JsonResponse
    {
        $a = $this->mine($request, $auction);
        $vertical = $this->catalog->categorySummary((int) $a->category_id)['vertical'] ?? null;
        if ($this->verticals->needsDetails($vertical) && ! $this->verticals->has('auction', $a->id, $vertical)) {
            throw ProblemException::make(422, 'AUCTION_DETAILS_REQUIRED', ['vertical' => $vertical]);
        }
        $a = $this->workflow->submit($a);

        return response()->json(['data' => $this->present->auction($a->refresh(), $a->seller_id, detail: true)]);
    }

    public function cancel(Request $request, string $auction): JsonResponse
    {
        $data = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $a = $this->workflow->cancel($this->mine($request, $auction), $this->me($request), $data['reason'] ?? null, byModerator: false);

        return response()->json(['data' => $this->present->auction($a->refresh(), $a->seller_id, detail: true)]);
    }

    /** Upload a photo (multipart `image`: JPEG, PNG or WebP) to a draft. */
    public function addImage(Request $request, string $auction): JsonResponse
    {
        $a = $this->mine($request, $auction);
        $request->validate(['image' => ['required', 'file', 'max:'.config('tolbazar.media.max_kb')]]);
        if ($a->status !== 'draft') {
            throw ProblemException::make(409, 'AUCTION_STATUS_CONFLICT', ['status' => $a->status]);
        }
        $stored = $this->images->store($request->file('image'), 'auctions/'.$a->uuid);
        try {
            $img = DB::transaction(function () use ($a, $stored) {
                $a = Auction::query()->whereKey($a->id)->lockForUpdate()->firstOrFail();
                if ($a->images()->count() >= (int) config('tolbazar.auctions.max_images')) {
                    throw ProblemException::make(422, 'IMAGE_LIMIT_REACHED', ['limit' => (int) config('tolbazar.auctions.max_images')]);
                }
                $img = new AuctionImage($stored + ['auction_id' => $a->id, 'sort' => (int) $a->images()->max('sort') + 1]);
                $img->save();

                return $img;
            });
        } catch (\Throwable $e) {
            $this->images->delete($stored['disk'], $stored['path']);
            throw $e;
        }

        return response()->json(['data' => $this->present->image($img->refresh())], 201);
    }

    public function removeImage(Request $request, string $auction, string $image): JsonResponse
    {
        $a = $this->mine($request, $auction);
        if ($a->status !== 'draft') {
            throw ProblemException::make(409, 'AUCTION_STATUS_CONFLICT', ['status' => $a->status]);
        }
        $img = $a->images()->where('uuid', Str::isUuid($image) ? $image : null)->first() ?? throw ProblemException::make(404, 'NOT_FOUND');
        $img->delete();
        $this->images->delete($img->disk, $img->path);

        return response()->json(null, 204);
    }

    /** @return array<string,mixed> validated input mapped to columns */
    private function attributes(Request $request, bool $partial, ?Auction $current = null): array
    {
        $cfg = config('tolbazar.auctions');
        $req = $partial ? 'sometimes' : 'required';
        $data = $request->validate([
            'title' => [$req, new TranslatableText(120, 3)],
            'description' => [$req, new TranslatableText(5000, 10)],
            'condition' => [$req, Rule::in(['new', 'used', 'refurbished'])],
            'category_uuid' => [$req, 'uuid'],
            'province' => [$req, 'string', 'max:10'],
            'starting_price' => [$req, 'integer', 'min:1', 'max:100000000000'],
            'reserve_price' => ['sometimes', 'nullable', 'integer', 'max:100000000000'],
            'min_increment' => [$req, 'integer', 'min:1', 'max:1000000000'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'duration_hours' => [$req, 'integer', 'between:'.$cfg['min_duration_hours'].','.($cfg['max_duration_days'] * 24)],
            'allows_pickup' => ['sometimes', 'boolean'],
            'allows_seller_delivery' => ['sometimes', 'boolean'],
        ]);
        $out = [];
        if (isset($data['title'])) {
            $out['title'] = Translations::clean($data['title']);
        }
        if (isset($data['description'])) {
            $out['description'] = Translations::clean($data['description']);
        }
        if (isset($data['condition'])) {
            $out['condition'] = $data['condition'];
        }
        if (isset($data['category_uuid'])) {
            $id = $this->catalog->categoryIdByUuid($data['category_uuid']);
            if ($id === null || ! ($this->catalog->categorySummary($id)['is_active'] ?? false)) {
                throw ValidationException::withMessages(['category_uuid' => __('validation.exists', ['attribute' => 'category_uuid'])]);
            }
            $out['category_id'] = $id;
        }
        if (isset($data['province'])) {
            $p = $this->geo->provinceByCode($data['province']);
            if ($p === null || ! $p->isActive) {
                throw ValidationException::withMessages(['province' => __('validation.exists', ['attribute' => 'province'])]);
            }
            $out['province_id'] = $p->id;
        }
        foreach (['starting_price' => 'starting_price_amount', 'min_increment' => 'min_increment_amount'] as $in => $col) {
            if (isset($data[$in])) {
                $out[$col] = (int) $data[$in];
            }
        }
        if (array_key_exists('reserve_price', $data)) {
            $out['reserve_price_amount'] = $data['reserve_price'] === null ? null : (int) $data['reserve_price'];
        }
        $starting = $out['starting_price_amount'] ?? $current?->starting_price_amount;
        $reserve = array_key_exists('reserve_price_amount', $out) ? $out['reserve_price_amount'] : $current?->reserve_price_amount;
        if ($reserve !== null && $reserve < $starting) {
            throw ValidationException::withMessages(['reserve_price' => __('validation.gte.numeric', ['attribute' => 'reserve_price', 'value' => $starting])]);
        }
        foreach (['allows_pickup', 'allows_seller_delivery'] as $k) {
            if (isset($data[$k])) {
                $out[$k] = (bool) $data[$k];
            }
        }
        if (! ($out['allows_pickup'] ?? $current->allows_pickup ?? true) && ! ($out['allows_seller_delivery'] ?? $current->allows_seller_delivery ?? false)) {
            throw ValidationException::withMessages(['allows_pickup' => __('validation.accepted', ['attribute' => 'allows_pickup'])]);
        }
        if (array_key_exists('starts_at', $data) || isset($data['duration_hours'])) {
            $starts = isset($data['starts_at']) ? CarbonImmutable::parse($data['starts_at']) : ($current && ! array_key_exists('starts_at', $data) ? $current->starts_at : CarbonImmutable::now());
            $hours = (int) ($data['duration_hours'] ?? intdiv($current->ends_at->getTimestamp() - $current->starts_at->getTimestamp(), 3600));
            $out['starts_at'] = $starts;
            $out['ends_at'] = $starts->addHours($hours);
        }

        return $out;
    }

    /**
     * The category's vertical and validated `details` (null: not sent). Validated before anything
     * is written. @return array{0: ?string, 1: ?array<string,mixed>}
     */
    private function detailsInput(Request $request, int $categoryId): array
    {
        $request->validate(['details' => ['sometimes', 'nullable', 'array']]);
        $vertical = $this->catalog->categorySummary($categoryId)['vertical'] ?? null;
        $input = $request->input('details');
        if (! $this->verticals->needsDetails($vertical) || $input === null) {
            return [$vertical, null];
        }

        return [$vertical, $this->verticals->validate($vertical, $input, 'auction')];
    }

    /** Real estate, vehicle or handicraft details (RATING_SYSTEM.md Part B); others are dropped. */
    private function saveDetails(Auction $a, ?string $vertical, ?array $details): void
    {
        if (! $this->verticals->needsDetails($vertical)) {
            $this->verticals->clear('auction', $a->id);
        } elseif ($details !== null) {
            $this->verticals->put('auction', $a->id, $vertical, $details);
        } elseif (! $this->verticals->has('auction', $a->id, $vertical)) {
            $this->verticals->clear('auction', $a->id);
        }
    }

    private function mine(Request $request, string $uuid): Auction
    {
        return Auction::query()->where('seller_id', $this->me($request))->where('uuid', Str::isUuid($uuid) ? $uuid : null)->with('images')->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function me(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
