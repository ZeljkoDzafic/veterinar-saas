<?php

namespace App\Domain\Push;

/** Nema provajdera: ne salje nista (i ne loguje token). */
class NullPushSender implements PushSender
{
    public function send(string $token, string $platform, string $title, string $body, array $data = []): void {}
}
