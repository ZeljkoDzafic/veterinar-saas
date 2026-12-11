<?php

namespace App\Domain\Push;

interface PushSender
{
    /** @param array<string, scalar|null> $data  samo identifikatori, nikad klinicki sadrzaj */
    public function send(string $token, string $platform, string $title, string $body, array $data = []): void;
}
