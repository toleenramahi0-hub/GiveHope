<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Single resources are returned without the {"data": ...} wrapper.
        JsonResource::withoutWrapping();

        // Password-reset emails link to the React app, not to a Laravel page.
        ResetPassword::createUrlUsing(function ($user, string $token) {
            $frontend = rtrim(explode(',', config('app.frontend_url'))[0], '/');

            return $frontend.'/reset-password?token='.$token.'&email='.urlencode($user->email);
        });
    }
}
