<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Lets one report reuse astrology provider responses, and load many of them in parallel.
 *
 * Only active inside run(). Outside it every request is sent normally. Failures are remembered
 * too, so a slow or broken provider is waited for once instead of once per report section.
 */
class ProviderRequestCache
{
    /** Requests sent at the same time; kept low to stay clear of provider rate limits. */
    private const PARALLEL = 6;

    /** @var array<string, Response|\Throwable>|null null when inactive */
    private static ?array $results = null;

    public static function run(callable $callback)
    {
        self::$results = [];
        try {
            return $callback();
        } finally {
            self::$results = null;
        }
    }

    /** @param array{method:string,url:string,params:array,headers:array,timeout:int} $request */
    public static function send(array $request): Response
    {
        $key = self::key($request);
        if (!isset(self::$results[$key])) {
            try {
                $result = Http::withHeaders($request['headers'])
                    ->timeout($request['timeout'])
                    ->{$request['method']}($request['url'], $request['params']);
            } catch (\Exception $e) {
                $result = $e;
            }
            if (self::$results !== null) {
                self::$results[$key] = $result;
            }
        } else {
            $result = self::$results[$key];
        }

        if ($result instanceof \Throwable) {
            throw $result;
        }

        return $result;
    }

    public static function prefetch(array $requests): void
    {
        if (self::$results === null) {
            return;
        }

        $pending = [];
        foreach ($requests as $request) {
            $key = self::key($request);
            if (!isset(self::$results[$key])) {
                $pending[$key] = $request;
            }
        }

        foreach (array_chunk($pending, self::PARALLEL, true) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk) {
                foreach ($chunk as $key => $request) {
                    $pool->as($key)
                        ->withHeaders($request['headers'])
                        ->timeout($request['timeout'])
                        ->{$request['method']}($request['url'], $request['params']);
                }
            });
            foreach ($responses as $key => $response) {
                if ($response instanceof Response || $response instanceof \Throwable) {
                    self::$results[$key] = $response;
                }
            }
        }
    }

    public static function succeeded(array $request): bool
    {
        $result = self::$results[self::key($request)] ?? null;

        return $result instanceof Response && $result->successful();
    }

    private static function key(array $request): string
    {
        $params = $request['params'];
        ksort($params);

        return md5($request['method'] . '|' . $request['url'] . '|' . json_encode($params));
    }
}
