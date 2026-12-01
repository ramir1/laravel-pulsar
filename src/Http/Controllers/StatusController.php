<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Ramir1\LaravelPulsar\Pulsar;

class StatusController
{
    public function __invoke(Pulsar $pulsar): JsonResponse
    {
        return response()
            ->json($pulsar->payload(), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'no-store');
    }
}
