<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Api\OpenApiContract;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Javna dokumentacija API-ja, generisana iz openapi.yaml: nikad ručno pisana lista, pa ne može
 * tvrditi ono čega nema u ugovoru. Planirane operacije su označene. Sirovi ugovor je na
 * /api-docs/openapi.yaml.
 */
class ApiDocsController extends Controller
{
    public function index(): View
    {
        $groups = [];

        foreach (OpenApiContract::operations() as $op) {
            $groups[$op['tag'] !== '' ? $op['tag'] : ucfirst(explode('/', trim($op['path'], '/'))[0])][] = $op;
        }

        ksort($groups);

        return view('public.api-docs', ['groups' => $groups]);
    }

    public function contract(): Response
    {
        return response((string) file_get_contents(OpenApiContract::servedPath()), 200, ['Content-Type' => 'application/yaml; charset=utf-8']);
    }
}
