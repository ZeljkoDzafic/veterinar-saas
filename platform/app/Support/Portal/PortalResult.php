<?php

namespace App\Support\Portal;

use Symfony\Component\HttpFoundation\Response;

/** Result of an in-process portal API call (see PortalApiBridge). */
final class PortalResult
{
    /**
     * @param  mixed  $data  the `data` member of the JSON answer
     * @param  array<string, list<string>>  $errors  validation errors
     * @param  array<string, mixed>  $json  complete JSON answer (meta, disclaimer, ...)
     */
    public function __construct(
        public readonly int $status,
        public readonly mixed $data,
        public readonly ?string $message,
        public readonly array $errors,
        public readonly ?Response $response,
        public readonly array $json = [],
    ) {}

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300 && $this->errors === [];
    }

    /** @return list<array<string, mixed>> */
    public function rows(): array
    {
        return is_array($this->data) ? array_values($this->data) : [];
    }

    /** @return array<string, mixed> */
    public function item(): array
    {
        return is_array($this->data) ? $this->data : [];
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $messages) {
            return $messages[0] ?? null;
        }

        return $this->message;
    }
}
