<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Routing\Middleware\ThrottleRequests;

/** Request limits. When the cache (Redis) cannot be reached the site keeps working without limits instead of going down. */
class LimitRequests extends ThrottleRequests
{
    protected function handleRequest($request, Closure $next, array $limits)
    {
        try {
            foreach ($limits as $limit) {
                if ($this->limiter->tooManyAttempts($limit->key, $limit->maxAttempts)) {
                    throw $this->buildException($request, $limit->key, $limit->maxAttempts, $limit->responseCallback);
                }
                $this->limiter->hit($limit->key, $limit->decayMinutes * 60);
            }
            $left = array_map(fn ($limit) => $this->calculateRemainingAttempts($limit->key, $limit->maxAttempts), $limits);
        } catch (HttpResponseException $e) {
            return $e->getResponse(); // thrown further, the error handler would turn it into the general error page
        } catch (ThrottleRequestsException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return $next($request);
        }

        $response = $next($request);
        foreach ($limits as $i => $limit) {
            $response = $this->addHeaders($response, $limit->maxAttempts, $left[$i]);
        }

        return $response;
    }
}
