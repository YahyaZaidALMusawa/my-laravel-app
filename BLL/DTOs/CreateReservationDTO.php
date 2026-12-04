<?php

namespace BLL\DTOs;

class CreateReservationDTO
{
    /**
     * @param array<int, array{
     *   full_name: string,
     *   passport_no: string,
     *   passport_expiry?: ?string,
     *   date_of_birth?: ?string,
     *   nationality?: ?string,
     *   visa_no?: ?string,
     *   passenger_type: string,
     *   seat_inv_id?: ?int,
     *   special_requests?: ?string
     * }> $passengers
     */
    public function __construct(
        public readonly string $customerName,
        public readonly string $customerPhone,
        public readonly ?string $customerWhatsapp,
        public readonly ?string $customerEmail,
        public readonly int $tripId,
        public readonly int $fareClassId,
        public readonly ?int $returnTripId,
        public readonly ?int $returnFareClassId,
        public readonly int $boardingLocationId,
        public readonly int $dropoffLocationId,
        public readonly string $tripType,
        public readonly int $agencyId,
        public readonly int $createdByUserId,
        public readonly array $passengers,
        public readonly bool $issueImmediately = false,
        public readonly ?float $initialPaymentAmount = null,
        public readonly ?string $paymentMethod = null,
        public readonly ?string $payerName = null,
        public readonly ?string $paymentReference = null,
        public readonly int $ttlHours = 24,
    ) {
    }
}
