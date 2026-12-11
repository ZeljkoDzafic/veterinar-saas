<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Push\DeviceTokenService;
use App\Domain\Push\PushNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Push device registration for the owner's mobile app. Off (404) unless PUSH_ENABLED=true. */
class DeviceController extends PortalController
{
    public function register(Request $request, DeviceTokenService $tokens): JsonResponse
    {
        abort_unless(PushNotifier::enabled(), 404);
        $owner = $this->owner($request);
        $data = $request->validate(['token' => 'required|string|max:4096', 'platform' => 'required|in:android,ios']);

        $tokens->register($owner, $data['token'], $data['platform']);
        $this->audit($owner, 'portal.device_registered', ['platform' => $data['platform']]); // never the token

        return response()->json(null, 204);
    }

    public function unregister(Request $request, DeviceTokenService $tokens): JsonResponse
    {
        abort_unless(PushNotifier::enabled(), 404);
        $owner = $this->owner($request);
        $data = $request->validate(['token' => 'required|string|max:4096']);

        $tokens->unregister($owner, $data['token']);
        $this->audit($owner, 'portal.device_unregistered');

        return response()->json(null, 204);
    }
}
