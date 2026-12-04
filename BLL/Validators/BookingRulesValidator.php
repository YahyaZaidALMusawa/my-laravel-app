<?php

namespace BLL\Validators;

use BLL\Exceptions\BusinessRuleException;
use DAL\Models\BranchAgency;
use DAL\Models\FareClass;
use DAL\Models\Passenger;
use DAL\Models\ScheduledTrip;

class BookingRulesValidator
{
    public function validateTripBookable(ScheduledTrip $trip, int $requestedSeats): void
    {
        if (in_array($trip->TripStatus, ['CANCELLED', 'DEPARTED', 'COMPLETED'], true)) {
            throw new BusinessRuleException("لا يمكن الحجز على الرحلة {$trip->TripOrFlightNo} لأن حالتها الحالية: {$trip->TripStatus}.");
        }

        if ($trip->AvailableSeats < $requestedSeats) {
            throw new BusinessRuleException("عدد المقاعد المتاحة ({$trip->AvailableSeats}) أقل من المطلوب ({$requestedSeats}). يمكنك إدراج الطلب في قائمة الانتظار.");
        }
    }

    public function validateFareClass(FareClass $fareClass, int $tripId): void
    {
        if ((int) $fareClass->TripID !== $tripId) {
            throw new BusinessRuleException('فئة السعر المختارة لا تنتمي لهذه الرحلة.');
        }
    }

    public function validatePassengerDocumentsForTicketing(Passenger $passenger, bool $isInternational): void
    {
        if ($isInternational && empty($passenger->PassportNumberEncrypted)) {
            throw new BusinessRuleException("رقم جواز السفر مطلوب لإصدار تذكرة للمسافر: {$passenger->FullName}.");
        }

        if ($passenger->PassportExpiry && $passenger->PassportExpiry->isPast()) {
            throw new BusinessRuleException("جواز سفر المسافر {$passenger->FullName} منتهي الصلاحية.");
        }
    }

    public function validateAgencyCredit(BranchAgency $agency, float $amount): void
    {
        if ($agency->Type === 'AGENCY') {
            $projected = (float) $agency->CurrentBalance + $amount;
            if ((float) $agency->CreditLimit > 0 && $projected > (float) $agency->CreditLimit) {
                throw new BusinessRuleException("تجاوز الوكالة ({$agency->Name}) للسقف الائتماني المسموح ({$agency->CreditLimit}).");
            }
        }
    }
}
