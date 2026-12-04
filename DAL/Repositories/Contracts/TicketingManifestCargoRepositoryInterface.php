<?php

namespace DAL\Repositories\Contracts;

use DAL\Models\CargoLuggage;
use DAL\Models\Ticket;
use DAL\Models\TripManifest;
use Illuminate\Support\Collection;

interface TicketingManifestCargoRepositoryInterface
{
    public function getAllTickets(?string $status = null, ?string $search = null): Collection;
    public function findTicketById(int $ticketId): ?Ticket;
    public function findTicketByNumber(string $ticketNumber): ?Ticket;
    public function createTicket(array $data): Ticket;
    public function updateTicketStatus(int $ticketId, string $status): Ticket;
    public function getAllManifests(): Collection;
    public function findManifestById(int $manifestId): ?TripManifest;
    public function createManifest(array $data): TripManifest;
    public function updateManifestStatus(int $manifestId, string $status): TripManifest;
    public function getConfirmedPassengersForTrip(int $tripId): Collection;
    public function getAllCargo(?string $status = null): Collection;
    public function findCargoById(int $cargoId): ?CargoLuggage;
    public function createCargo(array $data): CargoLuggage;
    public function updateCargoStatus(int $cargoId, string $status): CargoLuggage;
}
