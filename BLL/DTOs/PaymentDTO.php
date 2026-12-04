<?php

namespace BLL\DTOs;

class PaymentDTO
{
    public function __construct(
        public readonly int $invoiceId,
        public readonly ?int $bookingId,
        public readonly float $amount,
        public readonly string $currency,
        public readonly string $paymentMethod,
        public readonly ?string $payerName,
        public readonly ?string $referenceNo,
        public readonly int $receivedByUserId,
        public readonly int $agencyId,
        public readonly bool $autoVerify = false,
    ) {
    }
}
