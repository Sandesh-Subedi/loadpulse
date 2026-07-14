<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'after_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Alert::query()
            ->with('trackingSession.load_')
            ->orderByDesc('id')
            ->limit($validated['limit'] ?? 50);

        if (isset($validated['after_id'])) {
            $query->where('id', '>', $validated['after_id']);
        }

        $alerts = $query->get()->map(fn (Alert $alert) => [
            'id' => $alert->id,
            'type' => $alert->type,
            'message' => $alert->message,
            'load_reference' => $alert->trackingSession->load_->reference,
            'created_at' => $alert->created_at->toIso8601String(),
        ]);

        return response()->json(['alerts' => $alerts]);
    }
}
