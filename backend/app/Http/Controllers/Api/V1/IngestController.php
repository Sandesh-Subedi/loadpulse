<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationBatchRequest;
use App\Jobs\ProcessLocationBatch;
use Illuminate\Http\JsonResponse;

class IngestController extends Controller
{
    /**
     * Accepts a batch of GPS pings and returns immediately (202).
     * No database writes on the request path: the queue absorbs bursts
     * and keeps ingest available even during DB incidents.
     */
    public function store(StoreLocationBatchRequest $request): JsonResponse
    {
        $truck = $request->attributes->get('truck');
        $pings = $request->validated('pings');

        ProcessLocationBatch::dispatch(
            truckId: $truck->id,
            pings: $pings,
            receivedAtIso: now()->toISOString(),
        );

        return response()->json(['accepted' => count($pings)], 202);
    }
}
