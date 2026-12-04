<?php

namespace App\Providers;

use DAL\Repositories\Contracts\CustomerPassengerRepositoryInterface;
use DAL\Repositories\Contracts\FinancialNotificationRepositoryInterface;
use DAL\Repositories\Contracts\NetworkFleetRepositoryInterface;
use DAL\Repositories\Contracts\OrganizationRbacRepositoryInterface;
use DAL\Repositories\Contracts\PricingSeatRepositoryInterface;
use DAL\Repositories\Contracts\ReservationRepositoryInterface;
use DAL\Repositories\Contracts\TicketingManifestCargoRepositoryInterface;
use DAL\Repositories\Eloquent\EloquentCustomerPassengerRepository;
use DAL\Repositories\Eloquent\EloquentFinancialNotificationRepository;
use DAL\Repositories\Eloquent\EloquentNetworkFleetRepository;
use DAL\Repositories\Eloquent\EloquentOrganizationRbacRepository;
use DAL\Repositories\Eloquent\EloquentPricingSeatRepository;
use DAL\Repositories\Eloquent\EloquentReservationRepository;
use DAL\Repositories\Eloquent\EloquentTicketingManifestCargoRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrganizationRbacRepositoryInterface::class, EloquentOrganizationRbacRepository::class);
        $this->app->bind(NetworkFleetRepositoryInterface::class, EloquentNetworkFleetRepository::class);
        $this->app->bind(PricingSeatRepositoryInterface::class, EloquentPricingSeatRepository::class);
        $this->app->bind(CustomerPassengerRepositoryInterface::class, EloquentCustomerPassengerRepository::class);
        $this->app->bind(ReservationRepositoryInterface::class, EloquentReservationRepository::class);
        $this->app->bind(TicketingManifestCargoRepositoryInterface::class, EloquentTicketingManifestCargoRepository::class);
        $this->app->bind(FinancialNotificationRepositoryInterface::class, EloquentFinancialNotificationRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
