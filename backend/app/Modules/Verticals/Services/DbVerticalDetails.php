<?php

namespace App\Modules\Verticals\Services;

use App\Modules\Verticals\Contracts\VerticalDetails;
use App\Modules\Verticals\Contracts\VerticalFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class DbVerticalDetails implements VerticalDetails
{
    private const TABLES = ['real_estate' => 'property_details', 'vehicles' => 'vehicle_details', 'handicrafts' => 'handicraft_details'];

    private const FIELDS = [
        'real_estate' => ['purpose', 'property_type', 'area_m2', 'rooms', 'floor', 'has_deed', 'deed_type', 'features'],
        'vehicles' => ['make', 'model', 'year', 'mileage_km', 'fuel', 'transmission', 'plate_province', 'customs_cleared', 'vin'],
        'handicrafts' => ['origin_province', 'artisan_name', 'materials', 'technique', 'handmade'],
    ];

    /** Features a property may list (codes; the apps translate them). */
    public const FEATURES = ['water', 'electricity', 'solar', 'generator', 'well', 'parking', 'garden', 'furnished', 'heating', 'basement', 'balcony', 'security'];

    public function needsDetails(?string $vertical): bool
    {
        return in_array($vertical, self::WITH_DETAILS, true);
    }

    public function enquiryOnly(?string $vertical): bool
    {
        return $vertical !== null && in_array($vertical, (array) config('tolbazar.verticals.enquiry_only'), true);
    }

    public function validate(string $vertical, mixed $input, string $parent): array
    {
        if (! is_array($input)) {
            throw ValidationException::withMessages(['details' => __('validation.array', ['attribute' => 'details'])]);
        }
        $province = ['nullable', 'string', 'max:8', Rule::exists('provinces', 'code')->where('is_active', true)];
        $rules = match ($vertical) {
            'real_estate' => [
                'purpose' => ['required', $parent === 'auction' ? Rule::in(['sale']) : Rule::in(['sale', 'rent'])],
                'property_type' => ['required', Rule::in(self::PROPERTY_TYPES)],
                'area_m2' => ['required', 'integer', 'between:1,10000000'],
                'rooms' => ['nullable', 'integer', 'between:0,100'],
                'floor' => ['nullable', 'integer', 'between:-5,200'],
                'has_deed' => ['required', 'boolean'],
                'deed_type' => ['nullable', Rule::in(['sharia', 'customary', 'other']), 'prohibited_if:has_deed,false,0'],
                'features' => ['sometimes', 'array', 'max:12'],
                'features.*' => ['distinct', Rule::in(self::FEATURES)],
            ],
            'vehicles' => [
                'make' => ['required', 'string', 'min:2', 'max:40'],
                'model' => ['required', 'string', 'min:1', 'max:60'],
                'year' => ['required', 'integer', 'between:1950,'.((int) now('Asia/Kabul')->format('Y') + 1)],
                'mileage_km' => ['nullable', 'integer', 'between:0,5000000'],
                'fuel' => ['required', Rule::in(self::FUELS)],
                'transmission' => ['required', Rule::in(['manual', 'automatic'])],
                'plate_province' => $province,
                'customs_cleared' => ['required', 'boolean'],
                'vin' => ['nullable', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{11,17}$/i'],
            ],
            'handicrafts' => [
                'origin_province' => $province,
                'artisan_name' => ['nullable', 'string', 'min:2', 'max:80'],
                'materials' => ['required', 'array', 'min:1', 'max:8'],
                'materials.*' => ['string', 'min:2', 'max:40', 'distinct:ignore_case'],
                'technique' => ['nullable', 'string', 'min:2', 'max:80'],
                'handmade' => ['required', 'accepted'],
            ],
        };
        $v = Validator::make($input, $rules);
        if ($v->fails()) {
            $errors = [];
            foreach ($v->errors()->messages() as $key => $messages) {
                $errors["details.$key"] = $messages;
            }
            throw ValidationException::withMessages($errors);
        }
        $d = $v->validated();
        $text = fn (?string $s) => $s === null ? null : (preg_replace('/\s+/u', ' ', trim($s)) ?: null);
        $out = [];
        foreach (self::FIELDS[$vertical] as $f) {
            $out[$f] = $d[$f] ?? null;
        }

        foreach (['area_m2', 'rooms', 'floor', 'year', 'mileage_km'] as $f) {
            if (array_key_exists($f, $out) && $out[$f] !== null) {
                $out[$f] = (int) $out[$f];
            }
        }
        foreach (['has_deed', 'customs_cleared', 'handmade'] as $f) {
            if (array_key_exists($f, $out)) {
                $out[$f] = (bool) $out[$f];
            }
        }
        foreach (['make', 'model', 'artisan_name', 'technique'] as $f) {
            if (array_key_exists($f, $out)) {
                $out[$f] = $text($out[$f]);
            }
        }
        foreach (['plate_province', 'origin_province', 'vin'] as $f) {
            if (array_key_exists($f, $out) && $out[$f] !== null) {
                $out[$f] = strtoupper($out[$f]);
            }
        }
        if ($vertical === 'real_estate') {
            $out['features'] = array_values($d['features'] ?? []);
            $out['deed_type'] = $out['has_deed'] ? $out['deed_type'] : null;
        }
        if ($vertical === 'handicrafts') {
            $out['materials'] = array_values(array_map($text, $d['materials']));
        }

        return $out;
    }

    public function put(string $parent, int $parentId, string $vertical, array $columns): bool
    {
        $col = self::parentColumn($parent);
        $table = self::TABLES[$vertical];
        $changed = false;
        foreach (self::TABLES as $v => $t) {
            if ($v !== $vertical) {
                $changed = DB::table($t)->where($col, $parentId)->delete() > 0 || $changed;
            }
        }
        $row = [];
        foreach (self::FIELDS[$vertical] as $f) {
            $value = $columns[$f] ?? null;
            $row[$f] = is_array($value) ? self::pgArray($value) : $value;
        }
        $current = $this->present($parent, [$parentId], private: true)[$parentId] ?? null;
        if ($current !== null && $current['vertical'] === $vertical) {
            $wanted = [];
            foreach (self::FIELDS[$vertical] as $f) {
                $wanted[$f] = $columns[$f] ?? null;
            }
            unset($current['vertical']);
            if ($current === $wanted) {
                return $changed;
            }
            DB::table($table)->where($col, $parentId)->update($row + ['updated_at' => now()]);

            return true;
        }
        DB::table($table)->insert($row + [$col => $parentId]);

        return true;
    }

    public function clear(string $parent, int $parentId): bool
    {
        $removed = 0;
        foreach (self::TABLES as $t) {
            $removed += DB::table($t)->where(self::parentColumn($parent), $parentId)->delete();
        }

        return $removed > 0;
    }

    public function has(string $parent, int $parentId, string $vertical): bool
    {
        return isset(self::TABLES[$vertical]) && DB::table(self::TABLES[$vertical])->where(self::parentColumn($parent), $parentId)->exists();
    }

    public function present(string $parent, array $parentIds, bool $private = false): array
    {
        if ($parentIds === []) {
            return [];
        }
        $col = self::parentColumn($parent);
        $out = [];
        foreach (self::TABLES as $vertical => $table) {
            foreach (DB::table($table)->whereIn($col, $parentIds)->get() as $r) {
                $d = ['vertical' => $vertical];
                foreach (self::FIELDS[$vertical] as $f) {
                    if ($f === 'vin' && ! $private) {
                        continue;
                    }
                    $d[$f] = match ($f) {
                        'features', 'materials' => self::phpArray($r->{$f}),
                        'has_deed', 'customs_cleared', 'handmade' => (bool) $r->{$f},
                        'area_m2', 'rooms', 'floor', 'year', 'mileage_km' => $r->{$f} === null ? null : (int) $r->{$f},
                        default => $r->{$f},
                    };
                }
                $out[(int) $r->{$col}] = $d;
            }
        }

        return $out;
    }

    public function matching(string $parent, VerticalFilter $filter): ?Builder
    {
        if ($filter->isEmpty()) {
            return null;
        }
        $col = self::parentColumn($parent);
        $vehicle = $filter->vehicleFields();
        $property = $filter->propertyFields();
        // Fields of two verticals at once can never match one listing.
        if (($vehicle && $property) || ($vehicle && ! in_array($filter->vertical, [null, 'vehicles'], true))
            || ($property && ! in_array($filter->vertical, [null, 'real_estate'], true))) {
            return DB::table('vehicle_details')->select($col)->whereRaw('false');
        }
        $vertical = $vehicle ? 'vehicles' : ($property ? 'real_estate' : $filter->vertical);
        $q = DB::table(self::TABLES[$vertical])->select($col)->whereNotNull($col);
        if ($vertical === 'vehicles') {
            $filter->make !== null && $q->whereRaw('lower(make) = ?', [$filter->make]);
            $filter->yearMin !== null && $q->where('year', '>=', $filter->yearMin);
            $filter->yearMax !== null && $q->where('year', '<=', $filter->yearMax);
            $filter->fuel !== null && $q->where('fuel', $filter->fuel);
            $filter->transmission !== null && $q->where('transmission', $filter->transmission);
        } elseif ($vertical === 'real_estate') {
            $filter->purpose !== null && $q->where('purpose', $filter->purpose);
            $filter->propertyType !== null && $q->where('property_type', $filter->propertyType);
            $filter->roomsMin !== null && $q->where('rooms', '>=', $filter->roomsMin);
            $filter->areaMin !== null && $q->where('area_m2', '>=', $filter->areaMin);
        }

        return $q;
    }

    private static function parentColumn(string $parent): string
    {
        return match ($parent) {
            'product' => 'product_id',
            'auction' => 'auction_id',
        };
    }

    /** @param list<string> $values */
    private static function pgArray(array $values): string
    {
        return '{'.implode(',', array_map(fn ($v) => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v).'"', $values)).'}';
    }

    /** @return list<string> */
    private static function phpArray(?string $literal): array
    {
        if ($literal === null || $literal === '{}') {
            return [];
        }
        $items = str_getcsv(substr($literal, 1, -1), ',', '"', '\\');

        return array_values(array_map(fn ($s) => (string) $s, $items));
    }
}
