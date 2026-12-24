<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';
    protected $namespace = 'App\Http\Controllers';
    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            // Uploaded files that are not on this server's disk (Cloudflare R2)
            Route::get('media/document/{key}', [\App\Http\Controllers\MediaController::class, 'document'])
                ->where('key', '.*')->middleware('signed:relative')->name('media.document');
            foreach (['storage/{path}', 'public/storage/{path}', 'assets/images/aiastrologer-profile/{path}', 'public/assets/images/aiastrologer-profile/{path}'] as $uri) {
                Route::get($uri, [\App\Http\Controllers\MediaController::class, 'show'])->where('path', '.*');
            }

            Route::middleware('api')
                ->prefix('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->prefix('admin')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));

            Route::namespace($this->namespace)
                ->group(base_path('routes/website.php'));

        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            if ($request->is(
                'api/callRequest/*',
                'api/generateRtcToken',
                'api/getIncomingScheduledCalls',
                'api/addCallStatus',
                'api/addStatus'
            )) {
                return Limit::perMinute(600)->by($request->user()?->id ?: $request->ip());
            }

            return Limit::perMinute(300)->by($request->user()?->id ?: $request->ip());
        });
    }
}
