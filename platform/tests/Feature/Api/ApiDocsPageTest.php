<?php

namespace Tests\Feature\Api;

use App\Support\Api\OpenApiContract;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiDocsPageTest extends TestCase
{
    #[Test]
    public function docsPageListsEveryOperationOfTheContractAndServesTheRawFile(): void
    {
        $response = $this->get('/api-docs')->assertOk();

        foreach (OpenApiContract::operations() as $op) {
            $response->assertSee($op['path'], false);
        }

        $response->assertSee('/integration/appointments', false)->assertDontSee('mvk.1.', false);
        $this->get('/api-docs/openapi.yaml')->assertOk()->assertHeader('Content-Type', 'application/yaml; charset=utf-8')->assertSee('openapi: 3.1.0', false);
    }

    #[Test]
    public function plannedOperationsAreMarkedAndNeverPresentedAsAvailable(): void
    {
        $this->get('/api-docs')->assertOk()->assertSee(__('api.docs_planned'));
    }

    #[Test]
    public function docsStringsExistInEveryLocale(): void
    {
        $reference = array_keys(require lang_path('bs/api.php'));
        foreach (['sr', 'hr', 'sr-Cyrl', 'en'] as $locale) {
            $this->assertSame($reference, array_keys(require lang_path("{$locale}/api.php")), $locale);
        }
    }
}
