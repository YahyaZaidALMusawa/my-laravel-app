<?php

namespace BLL\Enums;

enum PaymentMethod: string
{
    case CASH = 'CASH';
    case EXCHANGE_TRANSFER = 'EXCHANGE_TRANSFER';
    case BANK_TRANSFER = 'BANK_TRANSFER';
    case MADA = 'MADA';
    case CARD = 'CARD';
    case AGENT_CREDIT = 'AGENT_CREDIT';

    public function labelAr(): string
    {
        return match ($this) {
            self::CASH => 'نقدي (كاش)',
            self::EXCHANGE_TRANSFER => 'حوالة صرافة',
            self::BANK_TRANSFER => 'تحويل بنكي',
            self::MADA => 'شبكة مدى',
            self::CARD => 'بطاقة إلكترونية',
            self::AGENT_CREDIT => 'رصيد وكيل آجل',
        };
    }
}
