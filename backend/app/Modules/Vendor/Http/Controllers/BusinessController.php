<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Shared\Support\PhoneNumber;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\AfghanMobile;
use App\Modules\Shared\Validation\TranslatableText;
use App\Modules\Vendor\Http\Resources\BusinessResource;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use App\Modules\Vendor\Services\VendorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Vendor onboarding (acceptance scenario 2, vendor side). */
final class BusinessController
{
    private const MAX_OPEN_BUSINESSES_PER_OWNER = 3;

    public function __construct(private readonly VendorAccess $access, private readonly GeoDirectory $geo) {}

    /** Businesses I belong to (active memberships), with my role. */
    public function index(Request $request): JsonResponse
    {
        $members = BusinessMember::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->where('status', 'active')->with('business')->orderBy('id')->get();

        return response()->json(['data' => $members->map(
            fn (BusinessMember $m) => (new BusinessResource($m->business))->withRole($m->role)->toArray($request)
        )]);
    }

    /**
     * Apply to sell on TolBazar: creates a business in `draft` with me as owner.
     * Requires a password on my account, because owners sign in with password + code.
     */
    public function store(Request $request, UserDirectory $users): JsonResponse
    {
        $data = $request->validate($this->rules(true));
        $userId = (int) $request->user()->getAuthIdentifier();

        if (! $users->find($userId)?->hasPassword) {
            throw ProblemException::make(422, 'PASSWORD_REQUIRED');
        }

        $business = DB::transaction(function () use ($data, $userId) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['business-owner:'.$userId]);
            $open = Business::query()->where('owner_user_id', $userId)->where('status', '!=', Business::REJECTED)->count();
            if ($open >= self::MAX_OPEN_BUSINESSES_PER_OWNER) {
                throw ProblemException::make(422, 'BUSINESS_LIMIT_REACHED', ['limit' => self::MAX_OPEN_BUSINESSES_PER_OWNER]);
            }

            $b = new Business;
            $this->apply($b, $data, true);
            $b->owner_user_id = $userId;
            $b->status = Business::DRAFT;
            $b->save();

            BusinessMember::query()->create([
                'business_id' => $b->id, 'user_id' => $userId, 'role' => BusinessMember::OWNER,
                'status' => 'active', 'joined_at' => now(),
            ]);
            Audit::record('vendor.business_created', $b, after: ['legal_name' => $b->legal_name, 'type' => $b->type]);

            return $b;
        });

        return (new BusinessResource($business->refresh()))->withRole('owner')->response()->setStatusCode(201);
    }

    public function show(Request $request, string $business): BusinessResource
    {
        [$b, $m] = $this->access->business($request, $business, 'business.view');

        return (new BusinessResource($b))->withRole($m->role);
    }

    /** Update business details. Legal fields are locked while under review or approved. */
    public function update(Request $request, string $business): BusinessResource
    {
        [$b, $m] = $this->access->business($request, $business, 'business.update');
        $data = $request->validate($this->rules(false));

        $legal = array_intersect(array_keys($data), ['legal_name', 'type', 'licence_number', 'tax_number']);
        if ($legal !== []) {
            $this->access->authorize($m, 'business.update_legal');
            if ($b->legalFieldsLocked()) {
                throw ProblemException::make(409, 'BUSINESS_LEGAL_FIELDS_LOCKED', ['fields' => array_values($legal)]);
            }
        }

        DB::transaction(function () use ($b, $data) {
            $before = $b->only(['legal_name', 'type', 'licence_number', 'phone', 'email', 'address_text', 'display_name']);
            $this->apply($b, $data, false);
            $b->save();
            Audit::record('vendor.business_updated', $b, $before, $b->only(array_keys($before)));
        });

        return (new BusinessResource($b->refresh()))->withRole($m->role);
    }

    /** Submit for review (draft or rejected → pending_review). Needs at least one document. */
    public function submit(Request $request, string $business): BusinessResource
    {
        [$b, $m] = $this->access->business($request, $business, 'business.submit');

        DB::transaction(function () use ($b) {
            $b = Business::query()->lockForUpdate()->findOrFail($b->id);
            if (! $b->canTransitionTo(Business::PENDING_REVIEW, 'owner')) {
                throw ProblemException::make(409, 'BUSINESS_INVALID_TRANSITION', ['status' => $b->status]);
            }
            if (! $b->documents()->where('status', '!=', 'rejected')->exists()) {
                throw ProblemException::make(422, 'BUSINESS_DOCUMENTS_REQUIRED');
            }
            $from = $b->status;
            $b->forceFill(['status' => Business::PENDING_REVIEW, 'status_reason' => null, 'submitted_at' => now()])->save();
            Audit::record('vendor.business_submitted', $b, ['status' => $from], ['status' => $b->status]);
            Outbox::record('vendor.business_submitted', 'business', $b->uuid, ['business_uuid' => $b->uuid]);
        });

        return (new BusinessResource($b->refresh()))->withRole($m->role);
    }

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'legal_name' => [$req, 'string', 'min:2', 'max:200'],
            'display_name' => [$req, new TranslatableText(120, 2)],
            'type' => [$req, Rule::in(['sole_trader', 'company', 'cooperative', 'ngo'])],
            'licence_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'tax_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'phone' => [$req, 'string', 'max:32', new AfghanMobile],
            'email' => ['sometimes', 'nullable', 'email:rfc', 'max:254'],
            'province_code' => [$req, 'string', 'max:8'],
            'address_text' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    private function apply(Business $b, array $data, bool $creating): void
    {
        foreach (['legal_name', 'type', 'licence_number', 'tax_number', 'email', 'address_text'] as $f) {
            if (array_key_exists($f, $data)) {
                $b->{$f} = is_string($data[$f]) ? trim($data[$f]) : $data[$f];
            }
        }
        if (isset($data['display_name'])) {
            $b->display_name = Translations::clean($data['display_name']);
        }
        if (isset($data['phone'])) {
            $b->phone = PhoneNumber::normalize($data['phone']);
        }
        if (isset($data['province_code'])) {
            $p = $this->geo->provinceByCode($data['province_code']);
            if (! $p || ! $p->isActive) {
                throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['province_code' => ['PROVINCE_INVALID']]]);
            }
            $b->province_id = $p->id;
        }
    }
}
