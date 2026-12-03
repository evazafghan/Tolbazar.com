<?php

namespace App\Modules\Geography\Services;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Geography\Contracts\ProvinceData;
use App\Modules\Geography\Models\Province;

final class EloquentGeoDirectory implements GeoDirectory
{
    /** @var array<int, ProvinceData>|null per-request memo; the table has 34 rows */
    private ?array $all = null;

    public function provinceByCode(string $code): ?ProvinceData
    {
        foreach ($this->all() as $p) {
            if ($p->code === strtoupper($code)) {
                return $p;
            }
        }

        return null;
    }

    public function provinceById(int $id): ?ProvinceData
    {
        return $this->all()[$id] ?? null;
    }

    public function activeProvinces(): array
    {
        return array_values(array_filter($this->all(), fn (ProvinceData $p) => $p->isActive));
    }

    /** @return array<int, ProvinceData> */
    private function all(): array
    {
        return $this->all ??= Province::query()->orderBy('sort_order')->get()
            ->mapWithKeys(fn (Province $p) => [$p->id => new ProvinceData($p->id, $p->code, $p->name, $p->is_active)])
            ->all();
    }
}
