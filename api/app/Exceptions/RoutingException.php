<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class RoutingException extends Exception
{
    abstract public function status(): int;

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return [];
    }

    public function render(Request $request): JsonResponse
    {
        $response = response()->json(['message' => $this->getMessage()], $this->status());

        foreach ($this->headers() as $name => $value) {
            $response->header($name, $value);
        }

        return $response;
    }
}
