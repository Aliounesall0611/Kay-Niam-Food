<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class HealthController extends Controller
{
    public function live(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }

    public function ready(): JsonResponse
    {
        $key = 'health:'.Str::random(24);

        try {
            DB::select('SELECT 1');
            Cache::put($key, 'ok', 10);

            if (Cache::get($key) !== 'ok') {
                throw new \RuntimeException('Le cache ne peut pas être relu.');
            }

            Cache::forget($key);

            return response()->json(['status' => 'ready']);
        } catch (Throwable $exception) {
            Cache::forget($key);
            Log::warning('Le contrôle de disponibilité a échoué.', [
                'exception' => $exception::class,
            ]);

            return response()->json(['status' => 'unavailable'], 503);
        }
    }
}
