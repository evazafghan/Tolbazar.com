<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\ProductAttribute;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Validates product attribute values against the category's attribute definitions. */
final class AttributeValues
{
    /**
     * @param  Collection<string,ProductAttribute>  $defs
     * @return array<string,mixed> normalized values
     */
    public function normalize(Collection $defs, array $values): array
    {
        $errors = [];
        $out = [];
        foreach ($values as $code => $value) {
            $def = $defs->get($code);
            if ($def === null) {
                $errors[$code] = 'ATTRIBUTE_UNKNOWN';

                continue;
            }
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $ok = match ($def->type) {
                'text' => is_string($value) && mb_strlen($value) <= 255,
                'number' => is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)),
                'bool' => is_bool($value),
                'select' => is_scalar($value) && in_array((string) $value, $def->optionValues(), true),
                'multiselect' => is_array($value) && array_is_list($value) && count($value) <= 50
                    && array_diff(array_map('strval', $value), $def->optionValues()) === [],
            };
            if (! $ok) {
                $errors[$code] = 'ATTRIBUTE_INVALID';

                continue;
            }
            $out[$code] = match ($def->type) {
                'text' => trim($value),
                'number' => $value + 0,
                'select' => (string) $value,
                'multiselect' => array_values(array_unique(array_map('strval', $value))),
                default => $value,
            };
        }
        if ($errors !== []) {
            $msgs = [];
            foreach ($errors as $code => $err) {
                $msgs['attributes.'.$code] = $err;
            }
            throw ValidationException::withMessages($msgs);
        }

        return $out;
    }

    /** @param Collection<string,ProductAttribute> $defs @return list<string> codes of required attributes without a value */
    public function missingRequired(Collection $defs, array $values): array
    {
        return $defs->filter(fn (ProductAttribute $d) => $d->is_required && ! array_key_exists($d->code, $values))->keys()->values()->all();
    }
}
