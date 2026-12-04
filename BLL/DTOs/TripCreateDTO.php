<?php

namespace BLL\DTOs;

class TripCreateDTO
{
    public function __construct(
        public readonly int $carrierId,
        public readonly int $routeId,
        public readonly int $vehicleId,
        public readonly ?int $primaryCrewId,
        public readonly string $tripOrFlightNo,
        public readonly string $tripDate,
        public readonly ?string $attendanceTime,
        public readonly int $waitDurationMins,
        public readonly string $departureDateTime,
        public readonly string $arrivalDateTime,
        public readonly string $cabinOrBusClass,
        public readonly string $fareCode,
        public readonly float $basePrice,
        public readonly float $taxesAndFees,
        public readonly string $currency,
        public readonly string $seasonTag,
        public readonly int $baggageAllowanceKg,
        public readonly float $changeFee,
        public readonly float $cancelPenaltyPct,
        public readonly int $actorUserId,
        public readonly int $actorAgencyId,
    ) {
    }
}
