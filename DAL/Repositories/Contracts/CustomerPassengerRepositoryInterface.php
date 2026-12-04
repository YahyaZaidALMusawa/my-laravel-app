<?php

namespace DAL\Repositories\Contracts;

use DAL\Models\Customer;
use DAL\Models\Passenger;
use Illuminate\Support\Collection;

interface CustomerPassengerRepositoryInterface
{
    public function searchCustomers(?string $query): Collection;
    public function findCustomerById(int $customerId): ?Customer;
    public function findCustomerByPhone(string $phone): ?Customer;
    public function createOrUpdateCustomer(array $data): Customer;
    public function createPassenger(array $data): Passenger;
    public function findPassengerById(int $passengerId): ?Passenger;
    public function getAllPassengers(): Collection;
}
