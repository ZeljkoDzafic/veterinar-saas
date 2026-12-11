<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/** Informational list of red flags from config/triage.php. Never a diagnosis. */
class RedFlagsController extends Controller
{
    public function index(): JsonResponse
    {
        $items = [];
        foreach ((array) config('triage.red_flags', []) as $code => $flag) {
            $items[] = [
                'code' => $code,
                'name' => $code,
                'species' => $flag['species'] ?? [],
                'symptoms' => $flag['keywords'] ?? [],
                'urgency' => $flag['urgency'] ?? 'urgent',
                'action' => $flag['message'] ?? '',
            ];
        }

        return response()->json([
            'red_flags' => $items,
            'disclaimer' => 'Samo informativno. Ne zamjenjuje veterinarski pregled; u hitnom slučaju odmah pozovite veterinarsku službu.',
        ])->header('Cache-Control', 'public, max-age=3600');
    }
}
