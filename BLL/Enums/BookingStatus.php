<?php

namespace BLL\Enums;

enum BookingStatus: string
{
    case PENDING = 'PENDING';
    case ON_HOLD = 'ON_HOLD';
    case CONFIRMED = 'CONFIRMED';
    case TICKETED = 'TICKETED';
    case CHECKED_IN = 'CHECKED_IN';
    case BOARDED = 'BOARDED';
    case NO_SHOW = 'NO_SHOW';
    case CANCELLED = 'CANCELLED';

    public function labelAr(): string
    {
        return match ($this) {
            self::PENDING => 'قيد الانتظار',
            self::ON_HOLD => 'حجز مبدئي (مهلة TTL)',
            self::CONFIRMED => 'مؤكد',
            self::TICKETED => 'مُصدرة التذكرة',
            self::CHECKED_IN => 'تم تسجيل الحضور',
            self::BOARDED => 'صعد المركبة/الطائرة',
            self::NO_SHOW => 'تخلف عن الحضور',
            self::CANCELLED => 'ملغى',
        };
    }
}
