<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Messaging\Linking\OwnerChannelSelfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * C-12: "Moji kanali": the owner sees which chat channels can be linked, links one (one-time deep link) and
 * unlinks it (consent withdrawn). The owner is always the portal principal; no id from the request is trusted.
 * Responses never carry chat ids or stored tokens and are not cacheable (the deep link holds a one-time token).
 */
class ChannelsController extends PortalController
{
    public function __construct(private readonly OwnerChannelSelfService $channels) {}

    public function index(Request $request): JsonResponse
    {
        return $this->noStore(response()->json(['data' => $this->channels->overview($this->owner($request))]));
    }

    public function link(Request $request, string $channel): JsonResponse
    {
        $owner = $this->owner($request);
        $result = $this->channels->startLink($owner, $channel);
        if ($result === null) {
            return $this->noStore(response()->json(['message' => __('messaging.owner.unavailable')], 404));
        }
        $this->audit($owner, 'portal.channel_link_requested', ['channel' => $channel]);

        return $this->noStore(response()->json(['data' => $result], 201));
    }

    public function unlink(Request $request, string $channel): JsonResponse
    {
        $owner = $this->owner($request);
        $stopped = $this->channels->unlink($owner, $channel);
        $this->audit($owner, 'portal.channel_unlinked', ['channel' => $channel, 'was_linked' => $stopped]);

        return $this->noStore(response()->json(['data' => ['channel' => $channel, 'linked' => false]]));
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response->header('Cache-Control', 'no-store, private');
    }
}
