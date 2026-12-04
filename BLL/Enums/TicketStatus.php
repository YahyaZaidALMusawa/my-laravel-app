<?php

namespace BLL\Enums;

enum TicketStatus: string
{
    case ISSUED = 'ISSUED';
    case REISSUED = 'REISSUED';
    case CHECKED_IN = 'CHECKED_IN';
    case USED = 'USED';
    case VOID = 'VOID';
    case CANCELLED = 'CANCELLED';
    case REFUNDED = 'REFUNDED';

    public function labelAr(): string
    {
        return match ($this) {
            self::ISSUED => 'صادرة',
            self::REISSUED => 'معاد إصدارها',
            self::CHECKED_IN => 'مسجل حضور',
            self::USED => 'مستخدمة',
            self::VOID => 'ملغاة بنفس اليوم (Void)',
            self::CANCELLED => 'ملغاة',
            self::REFUNDED => 'مستردة مالياً',
        };
    }
}
