<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\TenantBusiness;
use Illuminate\Support\Str;

/** Business-scoped lookups: another business's product is indistinguishable from a missing one (404). */
final class ProductLocator
{
    public function product(TenantBusiness $b, string $uuid, bool $lock = false): Product
    {
        $q = Product::query()->where('business_id', $b->id)->where('uuid', Str::isUuid($uuid) ? $uuid : null);
        if ($lock) {
            $q->lockForUpdate();
        }

        return $q->first() ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    public function variant(Product $p, string $uuid): ProductVariant
    {
        return $p->variants()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
