<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Safety net: removes credential fields from every API JSON response, so a
 * `select users.*` can never leak password hashes to a client.
 */
class StripSensitiveFields
{
    private const KEYS = ['password', 'remember_token'];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            if (is_array($data)) {
                $response->setData($this->strip($data));
            }
        }

        return $response;
    }

    private function strip(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, self::KEYS, true)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = $this->strip($value);
            }
        }
        return $data;
    }
}
