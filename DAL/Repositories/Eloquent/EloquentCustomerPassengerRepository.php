<?php

namespace DAL\Repositories\Eloquent;

use DAL\Models\Customer;
use DAL\Models\Passenger;
use DAL\Repositories\Contracts\CustomerPassengerRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentCustomerPassengerRepository implements CustomerPassengerRepositoryInterface
{
    public function searchCustomers(?string $query): Collection
    {
        $builder = Customer::withCount('reservations');

        if ($query) {
            $builder->where(function ($q) use ($query) {
                $q->where('FullName', 'like', "%{$query}%")
                    ->orWhere('PhoneNumber', 'like', "%{$query}%")
                    ->orWhere('WhatsAppNumber', 'like', "%{$query}%")
                    ->orWhere('PassportNumber', 'like', "%{$query}%");
            });
        }

        return $builder->orderByDesc('CustomerID')->get();
    }

    public function findCustomerById(int $customerId): ?Customer
    {
        return Customer::with(['reservations.segments.trip.route.origin', 'reservations.segments.trip.route.destination'])
            ->find($customerId);
    }

    public function findCustomerByPhone(string $phone): ?Customer
    {
        return Customer::with('reservations')->where('PhoneNumber', $phone)->first();
    }

    public function createOrUpdateCustomer(array $data): Customer
    {
        return Customer::updateOrCreate(
            ['PhoneNumber' => $data['PhoneNumber']],
            $data
        );
    }

    public function createPassenger(array $data): Passenger
    {
        return Passenger::create($data);
    }

    public function findPassengerById(int $passengerId): ?Passenger
    {
        return Passenger::find($passengerId);
    }

    public function getAllPassengers(): Collection
    {
        return Passenger::orderByDesc('PassengerID')->get();
    }
}
