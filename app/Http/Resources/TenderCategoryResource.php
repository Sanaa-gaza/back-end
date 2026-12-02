<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenderCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // Frontend translation key: createTender.categories.<slug>
            'slug' => $this->slug,
            'name' => $this->name,
        ];
    }
}
