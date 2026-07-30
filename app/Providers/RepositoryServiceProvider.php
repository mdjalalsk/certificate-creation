<?php

namespace App\Providers;

use App\Repositories\CertificateBatchRepository;
use App\Repositories\Contracts\CertificateBatchRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\UserRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the repository interfaces to their Eloquent implementations, so
 * controllers/services can type-hint UserRepositoryInterface and
 * CertificateBatchRepositoryInterface instead of the concrete classes.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Bind each repository contract to its concrete implementation.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(CertificateBatchRepositoryInterface::class, CertificateBatchRepository::class);
    }
}
