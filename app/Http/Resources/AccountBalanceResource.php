<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'available' => $this->resource['available'],
            'used' => $this->resource['used'],
            'reserved' => $this->resource['reserved'],
            'unsettled' => $this->resource['unsettled'],
            'settlements' => $this->resource['settlements'],
        ];
    }
}
