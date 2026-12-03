<?php

namespace App\Modules\Vendor\Http\Resources;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Business */
final class BusinessResource extends JsonResource
{
    public ?string $myRole = null;

    public function withRole(?string $role): self
    {
        $this->myRole = $role;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $tax = $this->tax_number;

        return [
            'uuid' => $this->uuid,
            'legal_name' => $this->legal_name,
            'display_name' => Translations::present($this->display_name, $request),
            'type' => $this->type,
            'licence_number' => $this->licence_number,
            // Only the last 4 characters are ever returned.
            'tax_number_last4' => $tax ? mb_substr($tax, -4) : null,
            'phone' => $this->phone,
            'email' => $this->email,
            'province' => app(GeoDirectory::class)->provinceById($this->province_id)?->toPublicArray(),
            'address_text' => $this->address_text,
            'status' => $this->status,
            'status_reason' => $this->status_reason,
            'submitted_at' => $this->submitted_at?->toIso8601ZuluString(),
            'approved_at' => $this->approved_at?->toIso8601ZuluString(),
            'my_role' => $this->when($this->myRole !== null, $this->myRole),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
