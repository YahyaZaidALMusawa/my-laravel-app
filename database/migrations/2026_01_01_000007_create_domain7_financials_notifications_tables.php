<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id('InvoiceID');
            $table->string('InvoiceNo', 30)->unique();
            $table->foreignId('BookingID')->nullable()->constrained('reservations', 'BookingID')->nullOnDelete();
            $table->foreignId('CargoID')->nullable()->constrained('cargo_luggage', 'CargoID')->nullOnDelete();
            $table->foreignId('CustomerID')->constrained('customers', 'CustomerID');
            $table->foreignId('AgencyID')->constrained('branches_agencies', 'AgencyID');
            $table->foreignId('IssuedByUserID')->constrained('user_accounts', 'UserID');
            $table->dateTime('IssueDate');
            $table->decimal('SubTotal', 12, 2);
            $table->decimal('TaxesTotal', 12, 2)->default(0);
            $table->decimal('DiscountAmount', 12, 2)->default(0);
            $table->decimal('NetTotal', 12, 2);
            $table->decimal('PaidAmount', 12, 2)->default(0);
            $table->decimal('RemainingAmount', 12, 2)->default(0);
            $table->string('Currency', 10)->default('YER');
            $table->string('InvoiceType', 25)->default('RECEIPT'); // RECEIPT | TAX_INVOICE | CARGO_BILL
            $table->string('Status', 20)->default('UNPAID'); // UNPAID | PARTIAL | PAID | CANCELLED
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id('PaymentID');
            $table->foreignId('BookingID')->nullable()->constrained('reservations', 'BookingID')->nullOnDelete();
            $table->foreignId('InvoiceID')->constrained('invoices', 'InvoiceID')->cascadeOnDelete();
            $table->string('PayerName', 150)->nullable();
            $table->foreignId('ReceivedByUserID')->constrained('user_accounts', 'UserID');
            $table->foreignId('VerifiedByUserID')->nullable()->constrained('user_accounts', 'UserID')->nullOnDelete();
            $table->dateTime('PaymentDate');
            $table->decimal('Amount', 12, 2);
            $table->string('Currency', 10)->default('YER');
            $table->string('PaymentMethod', 30); // CASH | EXCHANGE_TRANSFER | BANK_TRANSFER | MADA | CARD | AGENT_CREDIT
            $table->string('ReferenceNo', 80)->nullable();
            $table->string('VerificationStatus', 20)->default('PENDING'); // PENDING | VERIFIED | REJECTED
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id('RefundID');
            $table->foreignId('TicketID')->constrained('tickets', 'TicketID');
            $table->foreignId('BookingID')->constrained('reservations', 'BookingID');
            $table->foreignId('PaymentID')->nullable()->constrained('payments', 'PaymentID')->nullOnDelete();
            $table->foreignId('ApprovedByUserID')->constrained('user_accounts', 'UserID');
            $table->foreignId('ProcessedByUserID')->constrained('user_accounts', 'UserID');
            $table->string('RefundType', 20); // VOID | REFUND
            $table->decimal('OriginalAmount', 12, 2);
            $table->decimal('PenaltyDeducted', 12, 2)->default(0);
            $table->decimal('RefundedAmount', 12, 2);
            $table->string('Currency', 10)->default('YER');
            $table->string('RefundMethod', 30);
            $table->dateTime('RefundDate');
            $table->string('VoucherNo', 30)->unique();
            $table->text('Reason')->nullable();
            $table->timestamps();
        });

        Schema::create('agency_settlements', function (Blueprint $table) {
            $table->id('SettlementID');
            $table->foreignId('AgencyID')->constrained('branches_agencies', 'AgencyID');
            $table->foreignId('CarrierID')->constrained('carriers', 'CarrierID');
            $table->foreignId('ApprovedByUserID')->nullable()->constrained('user_accounts', 'UserID')->nullOnDelete();
            $table->date('PeriodStart');
            $table->date('PeriodEnd');
            $table->decimal('GrossSales', 12, 2);
            $table->decimal('CarrierPayable', 12, 2);
            $table->decimal('AgencyCommission', 12, 2);
            $table->decimal('RefundsDeducted', 12, 2)->default(0);
            $table->decimal('NetSettlementAmount', 12, 2);
            $table->string('Currency', 10)->default('YER');
            $table->string('SettlementStatus', 20)->default('OPEN'); // OPEN | APPROVED | SETTLED
            $table->dateTime('SettledAt')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('NotificationID');
            $table->foreignId('BookingID')->nullable()->constrained('reservations', 'BookingID')->nullOnDelete();
            $table->foreignId('TripID')->nullable()->constrained('scheduled_trips', 'TripID')->nullOnDelete();
            $table->foreignId('CustomerID')->constrained('customers', 'CustomerID')->cascadeOnDelete();
            $table->string('Channel', 20); // WHATSAPP | SMS | EMAIL | APP
            $table->string('EventType', 40); // BOOKING_CONFIRMED | E_TICKET | ATTENDANCE_REMINDER | DELAY_ALERT | CANCEL
            $table->text('MessageBody');
            $table->dateTime('SentAt')->nullable();
            $table->string('DeliveryStatus', 20)->default('PENDING'); // PENDING | SENT | FAILED
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('agency_settlements');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};
