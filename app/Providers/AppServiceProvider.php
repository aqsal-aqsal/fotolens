<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        RateLimiter::for('forensic-web', function (Request $request): Limit {
            return Limit::perMinute(120)->by((string) $request->ip());
        });

        RateLimiter::for('forensic-upload', function (Request $request): array {
            $ipKey = (string) $request->ip();
            $message = 'Terlalu banyak permintaan analisis dalam waktu singkat. Silakan tunggu sekitar satu menit sebelum mencoba kembali.';

            $throttleResponder = static function (Request $req, array $headers) use ($message): Response {
                if ($req->expectsJson()) {
                    return response()->json([
                        'message' => $message,
                        'error_category' => 'rate_limited',
                    ], 429, $headers);
                }

                return response($message, 429, $headers);
            };

            return [
                Limit::perMinute(10)->by('min:'.$ipKey)->response($throttleResponder),
                Limit::perHour(60)->by('hr:'.$ipKey)->response($throttleResponder),
            ];
        });
    }
}
