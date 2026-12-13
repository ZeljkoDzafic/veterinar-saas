<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Anthropic Messages API adapter. Ne loguje zahtjev ni odgovor; greška nosi samo HTTP status.
 * Provajder je treća strana (subprocessor): DPA, zero-retention i regija moraju biti riješeni PRIJE
 * uključenja flaga (.specify/specs/006-tender-ai-portal-booking/tasks.md, odluke O-1..O-4).
 * Ključ dolazi isključivo iz okruženja (`services.anthropic.key`); u repou ga nema.
 */
final class AnthropicAiGateway implements AiGateway
{
    public function __construct(private readonly string $key, private readonly string $model, private readonly string $endpoint = 'https://api.anthropic.com/v1/messages') {}

    public function enabled(): bool
    {
        return $this->key !== '';
    }

    public function complete(string $system, string $user, int $maxTokens): AiCompletion
    {
        if (! $this->enabled()) {
            throw new AiDisabledException('AI nacrt bilješke nije uključen.');
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders(['x-api-key' => $this->key, 'anthropic-version' => '2023-06-01'])
                ->post($this->endpoint, [
                    'model' => $this->model,
                    'max_tokens' => $maxTokens,
                    'system' => $system,
                    'messages' => [['role' => 'user', 'content' => $user]],
                ]);
        } catch (Throwable $e) {
            throw new AiGatewayException('AI provajder nedostupan ('.$e::class.').');
        }

        $text = $response->json('content.0.text');

        if (! $response->successful() || ! is_string($text) || trim($text) === '') {
            throw new AiGatewayException('AI provajder je vratio neispravan odgovor (HTTP '.$response->status().').');
        }

        $in = $response->json('usage.input_tokens');
        $out = $response->json('usage.output_tokens');

        return new AiCompletion(trim($text), 'anthropic', $this->model, is_int($in) ? $in : null, is_int($out) ? $out : null);
    }
}
