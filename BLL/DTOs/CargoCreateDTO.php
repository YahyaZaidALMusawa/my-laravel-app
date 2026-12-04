<?php

namespace BLL\DTOs;

class CargoCreateDTO
{
    public function __construct(
        public readonly int $tripId,
        public readonly ?int $bookingId,
        public readonly string $senderName,
        public readonly string $senderPhone,
        public readonly string $receiverName,
        public readonly string $receiverPhone,
        public readonly int $originLocationId,
        public readonly int $destLocationId,
        public readonly float $weightKg,
        public readonly int $piecesCount,
        public readonly float $cargoFee,
        public readonly string $currency,
        public readonly int $handledByUserId,
        public readonly int $agencyId,
    ) {
    }
}
