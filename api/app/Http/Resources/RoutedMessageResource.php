<?php

namespace App\Http\Resources;

use App\Support\RoutingResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoutedMessageResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        /** @var RoutingResult $result */
        $result = $this->resource;

        return $result->toArray();
    }
}