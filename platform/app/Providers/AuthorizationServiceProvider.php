<?php

namespace App\Providers;

use App\Support\Authorization\PermissionRegistrar;
use Illuminate\Support\ServiceProvider;

class AuthorizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        PermissionRegistrar::register();
    }
}
