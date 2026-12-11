<?php

namespace App\Http\Controllers\Public;

use App\Domain\Scheduling\CalendarFeed;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class CalendarFeedController extends Controller
{
    public function show(CalendarFeed $feed, string $token): Response
    {
        $ics = $feed->render($token);
        abort_if($ics === null, 404);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Cache-Control' => 'no-store, private',
            'Content-Disposition' => 'inline; filename="termini.ics"',
        ]);
    }
}
