<?php

namespace App\Providers;

use App\OpenApi\FortifyRoutesExtension;
use Dedoc\Scramble\Scramble;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        Password::defaults(function () {
            $rule = Password::min(8)->mixedCase();

            return $this->app->isProduction()
                ? $rule->uncompromised()
                : $rule;
        });

        Scramble::configure()->withOperationTransformers([FortifyRoutesExtension::class]);
    }
}
