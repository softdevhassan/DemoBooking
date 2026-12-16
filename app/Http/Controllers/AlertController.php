<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SmartAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AlertController extends Controller
{
    public function markRead(Request $request, SmartAlertService $alertService): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:120'],
        ]);

        if ($request->user()) {
            $alertService->markRead($request->user(), $validated['key']);
        }

        return response()->json(['ok' => true]);
    }

    public function markAllRead(Request $request, SmartAlertService $alertService): JsonResponse
    {
        if ($request->user()) {
            $alertService->markAllRead($request->user());
        }

        return response()->json(['ok' => true]);
    }
}
