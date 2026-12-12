<?php

namespace App\Support\Portal;

use App\Models\Owner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The web portal reuses the portal API controllers (single source of truth for shapes, rules and
 * audit events) by calling them in-process with a synthetic request whose principal is the owner of
 * the web session. The database context (owner-scoped RLS) was already applied by the web gate.
 * 404/403 raised by a controller propagate as HTTP errors; validation errors and JSON error
 * answers come back as a result the page can show.
 */
class PortalApiBridge
{
    /**
     * @param  class-string  $controller
     * @param  array<int, string|int>  $args  route parameters, in order
     * @param  array<string, mixed>  $input  query (GET) or body (other verbs)
     */
    public function call(Owner $owner, string $controller, string $method, array $args = [], array $input = [], string $verb = 'GET'): PortalResult
    {
        $request = Request::create('/portal-bridge', $verb, $input);
        $request->setUserResolver(fn () => $owner);
        $request->headers->set('Accept', 'application/json');

        try {
            /** @var callable $action */
            $action = [app($controller), $method];
            $response = $action($request, ...$args);
        } catch (ValidationException $e) {
            return new PortalResult(422, [], null, $e->errors(), null);
        }

        if ($response instanceof JsonResponse) {
            /** @var array<string, mixed> $json */
            $json = $response->getData(true);

            return new PortalResult($response->getStatusCode(), $json['data'] ?? [], $json['message'] ?? null, [], $response, $json);
        }

        return new PortalResult($response instanceof Response ? $response->getStatusCode() : 200, [], null, [], $response instanceof Response ? $response : null);
    }
}
