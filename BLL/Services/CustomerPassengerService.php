<?php

namespace BLL\Services;

use DAL\Models\Customer;
use DAL\Models\Passenger;
use DAL\Repositories\Contracts\CustomerPassengerRepositoryInterface;
use Illuminate\Support\Collection;

class CustomerPassengerService
{
    public function __construct(
        private readonly CustomerPassengerRepositoryInterface $repo,
        private readonly AuthAuditService $authAudit
    ) {
    }

    public function searchCustomers(?string $query): Collection
    {
        return $this->repo->searchCustomers($query);
    }

    public function lookupByPhone(string $phone): ?Customer
    {
        return $this->repo->findCustomerByPhone($phone);
    }

    public function getCustomerDetails(int $customerId): ?Customer
    {
        return $this->repo->findCustomerById($customerId);
    }

    public function saveCustomer(array $data, int $actorUserId, int $agencyId): Customer
    {
        $customer = $this->repo->createOrUpdateCustomer($data);

        $this->authAudit->logAction(
            $actorUserId,
            $agencyId,
            'Customers',
            $customer->CustomerID,
            'CREATE',
            null,
            ['FullName' => $customer->FullName, 'PhoneNumber' => $customer->PhoneNumber]
        );

        return $customer;
    }

    public function createPassenger(array $data): Passenger
    {
        return $this->repo->createPassenger($data);
    }

    public function getAllPassengers(): Collection
    {
        return $this->repo->getAllPassengers();
    }
}
