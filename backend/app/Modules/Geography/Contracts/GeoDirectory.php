<?php

namespace App\Modules\Geography\Contracts;

/** Read access to geography reference data for other modules. */
interface GeoDirectory
{
    public function provinceByCode(string $code): ?ProvinceData;

    public function provinceById(int $id): ?ProvinceData;

    /** @return list<ProvinceData> active provinces in display order */
    public function activeProvinces(): array;
}
