<?php

// Push notifikacije vlasnickoj aplikaciji. Iskljuceno dok se ne podesi provajder; tokeni uredjaja se
// cuvaju (owner_devices), a slanje ide kroz PushSender implementaciju (podrazumijevano NullPushSender).
return [
    'enabled' => (bool) env('PUSH_ENABLED', false),
];
