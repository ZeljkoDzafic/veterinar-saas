<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Zajednička osnova grešaka plana: poruka je lokalizovana i bezbjedna za prikaz (bez internih ID-eva). Rezultat nije
 * HTTP 500: API dobija 422 sa kodom `plan_limit_reached` / `plan_feature_missing`, web se vraća sa porukom.
 */
abstract class PlanException extends RuntimeException
{
    abstract public function errorCode(): string;

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), 'code' => $this->errorCode()], 422);
        }

        return back()->withErrors(['plan' => $this->getMessage()]);
    }
}
