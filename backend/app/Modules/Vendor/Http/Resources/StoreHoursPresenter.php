<?php

namespace App\Modules\Vendor\Http\Resources;

use Illuminate\Support\Collection;

final class StoreHoursPresenter
{
    /** @return list<array{weekday:int,is_closed:bool,opens_at:?string,closes_at:?string}> */
    public static function present(Collection $hours): array
    {
        return $hours->sortBy('weekday')->map(fn ($h) => [
            'weekday' => $h->weekday,
            'is_closed' => $h->is_closed,
            'opens_at' => $h->opens_at ? substr($h->opens_at, 0, 5) : null,
            'closes_at' => $h->closes_at ? substr($h->closes_at, 0, 5) : null,
        ])->values()->all();
    }
}
