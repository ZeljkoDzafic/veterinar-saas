<?php

namespace Tests\Feature\Api;

use App\Support\Api\OpenApiContract;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ugovor (openapi.yaml) i rute su sinhronizovani: test pada kad API ruta nije u ugovoru, a i kad
 * ugovor tvrdi operaciju koja nije planirana a ne postoji kao ruta.
 */
class OpenApiContractTest extends TestCase
{
    /**
     * Rute koje namjerno nisu u ugovoru (webhookovi: oblik tijela diktira treća strana; l5-swagger UI).
     * `public/emergency` (osim `nearby`): ugovor hitnog toka (token umjesto
     * rednog ID-a) definiše sigurnosna grana (spec 004 A-05); dok ne stigne, ne zamrzavamo ga ovdje.
     */
    private const EXEMPT = ['#^webhooks/#', '#^up$#', '#^documentation$#', '#^oauth2-callback$#', '#^public/emergency(/(?!nearby$)|$)#'];

    /** @return array<string, true> */
    private function documented(bool $includePlanned = true): array
    {
        $out = [];
        foreach (OpenApiContract::operations() as $op) {
            if ($op['planned'] && ! $includePlanned) {
                continue;
            }
            $out[$op['method'].' '.OpenApiContract::normalize($op['path'])] = true;
        }

        return $out;
    }

    /** @return array<string, string> key => uri */
    private function apiRoutes(): array
    {
        $out = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/')) {
                continue;
            }
            $relative = substr($uri, 4);
            if (collect(self::EXEMPT)->contains(fn (string $pattern) => preg_match($pattern, $relative) === 1)) {
                continue;
            }
            foreach ($route->methods() as $method) {
                if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }
                $out[strtolower($method).' '.OpenApiContract::normalize($relative)] = '/'.$relative;
            }
        }

        return $out;
    }

    #[Test]
    public function everyApiRouteIsDocumentedInTheContract(): void
    {
        $documented = $this->documented();
        $missing = [];
        foreach ($this->apiRoutes() as $key => $uri) {
            if (! isset($documented[$key])) {
                $missing[] = $key;
            }
        }

        $this->assertSame([], $missing, "Rute koje nisu u openapi.yaml:\n".implode("\n", $missing));
    }

    #[Test]
    public function everyNonPlannedOperationInTheContractExistsAsARoute(): void
    {
        $routes = $this->apiRoutes();
        $stale = [];
        foreach (array_keys($this->documented(false)) as $key) {
            if (! isset($routes[$key])) {
                $stale[] = $key;
            }
        }

        $this->assertSame([], $stale, "Operacije u ugovoru bez rute (označi x-status: planned ili ukloni):\n".implode("\n", $stale));
    }

    #[Test]
    public function servedCopyMatchesTheSourceContract(): void
    {
        $source = OpenApiContract::sourcePath();

        if (! is_file($source)) {
            $this->markTestSkipped('Izvorni ugovor nije dostupan (kontejner bez .specify).');
        }

        $this->assertSame(file_get_contents($source), file_get_contents(OpenApiContract::servedPath()), 'Kopiraj ugovor u platform/resources/api/openapi.yaml.');
    }

    #[Test]
    public function contractHasParsableOperationsAndTheApiKeyScheme(): void
    {
        $ops = OpenApiContract::operations();
        $this->assertNotEmpty($ops);
        $this->assertStringContainsString('apiKeyAuth', (string) file_get_contents(OpenApiContract::servedPath()));

        $integration = array_values(array_filter($ops, fn (array $op) => $op['tag'] === 'integration'));
        $this->assertCount(2, $integration);
        $this->assertTrue($integration[0]['secured']);
    }

    #[Test]
    public function aNewUndocumentedRouteWouldFailTheContractTest(): void
    {
        Route::get('/api/public/novi-endpoint-bez-ugovora', fn () => 'x');
        $documented = $this->documented();

        $this->assertArrayNotHasKey('get /public/novi-endpoint-bez-ugovora', $documented);
        $this->assertArrayHasKey('get /public/novi-endpoint-bez-ugovora', $this->apiRoutes());
    }
}
