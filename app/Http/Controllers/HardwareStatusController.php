<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\JsonResponse;

class HardwareStatusController extends Controller
{
    // ESP32 posts here to check in (heartbeat)
    public function checkIn(Request $request): JsonResponse
    {
        \Log::info('ESP32 check-in POST received', [
            'ip' => $request->ip(),
            'headers' => $request->headers->all(),
            'body' => $request->getContent()
        ]);
        // Store the current timestamp in cache for 2 minutes
        Cache::put('esp32_last_checkin', now()->timestamp, 120);
        return response()->json(['status' => 'ok', 'message' => 'Check-in received']);
    }

    // Frontend gets status here
    public function getStatus(): JsonResponse
    {
        $lastCheckin = Cache::get('esp32_last_checkin');
        $now = now()->timestamp;
        $isOnline = $lastCheckin && ($now - $lastCheckin) < 90; // 90 seconds threshold
        return response()->json([
            'online' => $isOnline,
            'last_checkin' => $lastCheckin ? date('Y-m-d H:i:s', $lastCheckin) : null
        ]);
    }
}
