<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id('TicketID');
            $table->string('TicketNumber', 30)->unique();
            $table->foreignId('BookingID')->constrained('reservations', 'BookingID');
            $table->foreignId('PassengerID')->constrained('passengers', 'PassengerID');
            $table->foreignId('SegmentID')->constrained('reservation_segments', 'SegmentID');
            $table->foreignId('SeatInvID')->nullable()->constrained('seat_inventory', 'SeatInvID')->nullOnDelete();
            $table->foreignId('FareClassID')->constrained('fare_classes', 'FareClassID');
            $table->foreignId('IssuedByUserID')->constrained('user_accounts', 'UserID');
            $table->foreignId('IssuingAgencyID')->constrained('branches_agencies', 'AgencyID');
            $table->foreignId('ParentTicketID')->nullable()->constrained('tickets', 'TicketID')->nullOnDelete();
            $table->decimal('BaseFare', 12, 2);
            $table->decimal('TaxesAndFees', 12, 2)->default(0);
            $table->decimal('TotalPrice', 12, 2);
            $table->string('Currency', 10)->default('YER');
            $table->integer('BaggageAllowanceKg')->default(30);
            $table->string('TicketStatus', 25)->default('ISSUED'); // ISSUED | REISSUED | CHECKED_IN | USED | VOID | CANCELLED | REFUNDED
            $table->dateTime('IssuedAt');
            $table->timestamps();
        });

        Schema::create('trip_manifests', function (Blueprint $table) {
            $table->id('ManifestID');
            $table->foreignId('TripID')->constrained('scheduled_trips', 'TripID');
            $table->foreignId('GeneratedByUserID')->constrained('user_accounts', 'UserID');
            $table->string('ManifestNo', 30)->unique();
            $table->string('BorderCrossingName', 120)->nullable();
            $table->dateTime('GeneratedAt');
            $table->integer('TotalPassengers')->default(0);
            $table->decimal('TotalBaggageKg', 10, 2)->default(0);
            $table->string('ManifestStatus', 25)->default('DRAFT'); // DRAFT | FINALIZED | SUBMITTED
            $table->timestamps();
        });

        Schema::create('cargo_luggage', function (Blueprint $table) {
            $table->id('CargoID');
            $table->string('WaybillNo', 30)->unique();
            $table->foreignId('TripID')->constrained('scheduled_trips', 'TripID');
            $table->foreignId('BookingID')->nullable()->constrained('reservations', 'BookingID')->nullOnDelete();
            $table->foreignId('SenderCustomerID')->constrained('customers', 'CustomerID');
            $table->string('ReceiverName', 150);
            $table->string('ReceiverPhone', 30);
            $table->foreignId('OriginLocationID')->constrained('locations', 'LocationID');
            $table->foreignId('DestLocationID')->constrained('locations', 'LocationID');
            $table->foreignId('HandledByUserID')->constrained('user_accounts', 'UserID');
            $table->decimal('WeightKg', 8, 2);
            $table->integer('PiecesCount')->default(1);
            $table->decimal('CargoFee', 12, 2);
            $table->string('Currency', 10)->default('YER');
            $table->string('CargoStatus', 25)->default('RECEIVED'); // RECEIVED | LOADED | IN_TRANSIT | DELIVERED
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargo_luggage');
        Schema::dropIfExists('trip_manifests');
        Schema::dropIfExists('tickets');
    }
};
