<?php

namespace App\Modules\Search\Engines;

use App\Modules\Verticals\Contracts\VerticalFilter;

/** Vertical filters as engine-neutral conditions: [document field, view column, operator, value]. */
final class VerticalConditions
{
    /** Index document field → `search_offers` column. */
    public const FIELDS = [
        'vertical' => 'category_vertical',
        'make' => 'vehicle_make',
        'year' => 'vehicle_year',
        'fuel' => 'vehicle_fuel',
        'transmission' => 'vehicle_transmission',
        'purpose' => 'property_purpose',
        'property_type' => 'property_type',
        'rooms' => 'property_rooms',
        'area_m2' => 'property_area_m2',
    ];

    /** @return list<array{0:string,1:string,2:string,3:string|int}> */
    public static function of(?VerticalFilter $f): array
    {
        if ($f === null) {
            return [];
        }
        $out = [];
        foreach ([
            ['vertical', '=', $f->vertical], ['make', '=', $f->make], ['year', '>=', $f->yearMin], ['year', '<=', $f->yearMax],
            ['fuel', '=', $f->fuel], ['transmission', '=', $f->transmission], ['purpose', '=', $f->purpose],
            ['property_type', '=', $f->propertyType], ['rooms', '>=', $f->roomsMin], ['area_m2', '>=', $f->areaMin],
        ] as [$field, $op, $value]) {
            if ($value !== null) {
                $out[] = [$field, self::FIELDS[$field], $op, $value];
            }
        }

        return $out;
    }

    /** Index document fields from a `search_offers` row. @return array<string, string|int|null> */
    public static function document(object $row): array
    {
        $doc = [];
        foreach (self::FIELDS as $field => $column) {
            $v = $row->{$column} ?? null;
            $doc[$field] = $v === null ? null : (in_array($field, ['year', 'rooms', 'area_m2'], true) ? (int) $v : (string) $v);
        }

        return $doc;
    }

    public static function matches(array $doc, array $conditions): bool
    {
        foreach ($conditions as [$field, , $op, $value]) {
            $v = $doc[$field] ?? null;
            if ($v === null || ! match ($op) {
                '=' => $v === $value, '>=' => $v >= $value, '<=' => $v <= $value
            }) {
                return false;
            }
        }

        return true;
    }
}
