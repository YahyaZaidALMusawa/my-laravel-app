<?php

namespace BLL\Services;

use BLL\DTOs\TripCreateDTO;
use BLL\Exceptions\BusinessRuleException;
use Carbon\Carbon;
use DAL\DataAccessSettings;
use DAL\Models\ScheduledTrip;
use DAL\Repositories\Contracts\FinancialNotificationRepositoryInterface;
use DAL\Repositories\Contracts\NetworkFleetRepositoryInterface;
use DAL\Repositories\Contracts\PricingSeatRepositoryInterface;
use Illuminate\Support\Collection;

class NetworkTripService
{
    public function __construct(
        private readonly NetworkFleetRepositoryInterface $networkRepo,
        private readonly PricingSeatRepositoryInterface $pricingRepo,
        private readonly FinancialNotificationRepositoryInterface $finRepo,
        private readonly AuthAuditService $authAudit
    ) {
    }

    public function getLocations(): Collection
    {
        return $this->networkRepo->getAllLocations();
    }

    public function getRoutes(): Collection
    {
        return $this->networkRepo->getAllRoutes();
    }

    public function getVehicles(): Collection
    {
        return $this->networkRepo->getAllVehicles();
    }

    public function getCrew(): Collection
    {
        return $this->networkRepo->getAllCrew();
    }

    public function searchTrips(?int $originId, ?int $destId, ?string $tripDate, ?string $mode): Collection
    {
        return $this->networkRepo->searchTrips($originId, $destId, $tripDate, $mode);
    }

    public function getAllTrips(): Collection
    {
        return $this->networkRepo->getAllTrips();
    }

    public function getTripDetails(int $tripId): ScheduledTrip
    {
        $trip = $this->networkRepo->findTripById($tripId);
        if (! $trip) {
            throw new BusinessRuleException('الرحلة غير موجودة.');
        }

        return $trip;
    }

    public function getSeatMap(int $tripId): Collection
    {
        return $this->pricingRepo->getSeatMapByTrip($tripId);
    }

    public function createScheduledTrip(TripCreateDTO $dto): ScheduledTrip
    {
        $this->authAudit->ensurePermission($dto->actorUserId, 'trips.manage');

        $dep = Carbon::parse($dto->departureDateTime);
        $arr = Carbon::parse($dto->arrivalDateTime);
        if ($arr->lessThanOrEqualTo($dep)) {
            throw new BusinessRuleException('وقت الوصول يجب أن يكون بعد وقت الانطلاق/الإقلاع.');
        }

        $vehicle = $this->networkRepo->getAllVehicles()->firstWhere('VehicleID', $dto->vehicleId);
        if (! $vehicle) {
            throw new BusinessRuleException('المركبة أو الطائرة غير موجودة.');
        }

        return DataAccessSettings::transaction(function () use ($dto, $dep, $arr, $vehicle) {
            $trip = $this->networkRepo->createTrip([
                'CarrierID' => $dto->carrierId,
                'RouteID' => $dto->routeId,
                'VehicleID' => $dto->vehicleId,
                'PrimaryCrewID' => $dto->primaryCrewId,
                'TripOrFlightNo' => $dto->tripOrFlightNo,
                'TripDate' => $dto->tripDate,
                'AttendanceTime' => $dto->attendanceTime,
                'WaitDurationMins' => $dto->waitDurationMins,
                'DepartureDateTime' => $dep,
                'ArrivalDateTime' => $arr,
                'DurationMins' => (int) $dep->diffInMinutes($arr),
                'AvailableSeats' => $vehicle->TotalCapacity,
                'TripStatus' => 'SCHEDULED',
            ]);

            $this->pricingRepo->createFareClass([
                'CarrierID' => $dto->carrierId,
                'TripID' => $trip->TripID,
                'CabinOrBusClass' => $dto->cabinOrBusClass,
                'FareCode' => $dto->fareCode,
                'BasePrice' => $dto->basePrice,
                'TaxesAndFees' => $dto->taxesAndFees,
                'Currency' => $dto->currency,
                'SeasonTag' => $dto->seasonTag,
                'BaggageAllowanceKg' => $dto->baggageAllowanceKg,
                'IsRefundable' => true,
                'IsModifiable' => true,
                'ChangeFee' => $dto->changeFee,
                'CancelPenaltyPct' => $dto->cancelPenaltyPct,
                'AllocatedSeats' => $vehicle->TotalCapacity,
            ]);

            $mode = $vehicle->VehicleMode === 'AIRCRAFT' ? 'AIR' : 'LAND';
            $seatCount = $mode === 'LAND' ? $vehicle->TotalCapacity : min($vehicle->TotalCapacity, 30);
            $this->pricingRepo->generateSeatsForTrip($trip->TripID, $seatCount, $mode);

            $this->authAudit->logAction(
                $dto->actorUserId,
                $dto->actorAgencyId,
                'Scheduled_Trips',
                $trip->TripID,
                'CREATE',
                null,
                ['TripOrFlightNo' => $trip->TripOrFlightNo, 'TripDate' => $dto->tripDate]
            );

            return $trip;
        });
    }

    public function updateTripStatusWithNotification(int $tripId, string $newStatus, string $reason, int $actorUserId, int $actorAgencyId): ScheduledTrip
    {
        $this->authAudit->ensurePermission($actorUserId, 'trips.manage');

        $trip = $this->getTripDetails($tripId);
        $oldStatus = $trip->TripStatus;

        return DataAccessSettings::transaction(function () use ($trip, $oldStatus, $newStatus, $reason, $actorUserId, $actorAgencyId) {
            $updated = $this->networkRepo->updateTripStatus($trip->TripID, $newStatus);

            if (in_array($newStatus, ['DELAYED', 'CANCELLED', 'BOARDING'], true)) {
                $eventType = $newStatus === 'CANCELLED' ? 'CANCEL' : 'DELAY_ALERT';
                $msg = "إشعار هام بخصوص الرحلة {$trip->TripOrFlightNo}: تغيرت حالة الرحلة إلى ({$newStatus}). السبب: {$reason}";

                $segments = \DAL\Models\ReservationSegment::with('reservation.customer')
                    ->where('TripID', $trip->TripID)
                    ->get();

                $notifiedCustomers = [];
                foreach ($segments as $seg) {
                    $res = $seg->reservation;
                    if (! $res || isset($notifiedCustomers[$res->CustomerID])) {
                        continue;
                    }
                    $notifiedCustomers[$res->CustomerID] = true;
                    $this->finRepo->createNotification([
                        'BookingID' => $res->BookingID,
                        'TripID' => $trip->TripID,
                        'CustomerID' => $res->CustomerID,
                        'Channel' => 'WHATSAPP',
                        'EventType' => $eventType,
                        'MessageBody' => $msg,
                        'SentAt' => now(),
                        'DeliveryStatus' => 'SENT',
                    ]);
                }
            }

            $this->authAudit->logAction(
                $actorUserId,
                $actorAgencyId,
                'Scheduled_Trips',
                $trip->TripID,
                'UPDATE',
                ['TripStatus' => $oldStatus],
                ['TripStatus' => $newStatus, 'Reason' => $reason]
            );

            return $updated;
        });
    }
}
