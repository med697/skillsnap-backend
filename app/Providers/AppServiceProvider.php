<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\InterfacesServices\UserServiceInterface;
use App\Services\InterfacesServices\ProjectServiceInterface;
use App\Services\InterfacesServices\ReviewServiceInterface;
use App\Services\InterfacesServices\InteractionServiceInterface;
use App\Services\InterfacesServices\AiMetadataServiceInterface;
use App\Services\InterfacesServices\StripeServiceInterface;
use App\Services\ImplementationsServices\UserService;
use App\Services\ImplementationsServices\ProjectService;
use App\Services\ImplementationsServices\ReviewService;
use App\Services\ImplementationsServices\InteractionService;
use App\Services\ImplementationsServices\AiMetadataService;
use App\Services\ImplementationsServices\StripeService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind service interfaces to their implementations
        $this->app->bind(UserServiceInterface::class, UserService::class);
        $this->app->bind(ProjectServiceInterface::class, ProjectService::class);
        $this->app->bind(ReviewServiceInterface::class, ReviewService::class);
        $this->app->bind(InteractionServiceInterface::class, InteractionService::class);
        $this->app->bind(AiMetadataServiceInterface::class, AiMetadataService::class);
        // Bind Stripe service interface to real implementation
        $this->app->bind(StripeServiceInterface::class, StripeService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
