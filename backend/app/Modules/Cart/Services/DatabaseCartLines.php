<?php

namespace App\Modules\Cart\Services;

use App\Modules\Cart\Contracts\CartLines;
use Illuminate\Support\Facades\DB;

final class DatabaseCartLines implements CartLines
{
    public function forUser(int $userId): array
    {
        return DB::table('cart_items')->join('carts', 'carts.id', '=', 'cart_items.cart_id')
            ->where('carts.user_id', $userId)
            ->orderBy('cart_items.created_at')->orderBy('cart_items.store_product_id')
            ->get(['cart_items.store_product_id', 'cart_items.qty'])
            ->map(fn ($r) => ['offer_id' => (int) $r->store_product_id, 'qty' => (int) $r->qty])->all();
    }

    public function removeOrdered(int $userId, array $qtyByOffer): void
    {
        $cartId = DB::table('carts')->where('user_id', $userId)->lockForUpdate()->value('id');
        if ($cartId === null || $qtyByOffer === []) {
            return;
        }
        foreach ($qtyByOffer as $offerId => $qty) {
            $line = DB::table('cart_items')->where('cart_id', $cartId)->where('store_product_id', $offerId);
            (clone $line)->where('qty', '<=', (int) $qty)->delete();
            $line->update(['qty' => DB::raw('qty - '.(int) $qty), 'updated_at' => now()]);
        }
        DB::table('carts')->where('id', $cartId)->update(['updated_at' => now()]);
    }
}
