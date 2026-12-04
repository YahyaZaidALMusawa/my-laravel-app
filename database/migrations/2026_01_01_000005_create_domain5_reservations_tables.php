<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id('BookingID');
            $table->string('BookingRef_PNR', 20)->unique();
            $table->foreignId('CustomerID')->constrained('customers', 'CustomerID');
            $table->foreignId('AgencyID')->constrained('branches_agencies', 'AgencyID');
            $table->foreignId('CreatedByUserID')->constrained('user_accounts', 'UserID');
            $table->string('BookingMode', 20); // LAND | AIR | MULTIMODAL
            $table->string('TripType', 25)->default('ONE_WAY'); // ONE_WAY | ROUND_TRIP | MULTI_CITY | OPEN_RETURN
            $table->dateTime('BookingDate');
            $table->dateTime('TicketingTimeLimit')->nullable();
            $table->string('BookingStatus', 25)->default('PENDING'); // PENDING | ON_HOLD | CONFIRMED | TICKETED | CHECKED_IN | BOARDED | NO_SHOW | CANCELLED
            $table->decimal('TotalAmount', 12, 2)->default(0);
            $table->string('Currency', 10)->default('YER');
            $table->timestamps();
            $table->index(['BookingStatus', 'BookingDate']);
        });

        Schema::create('reservation_segments', function (Blueprint $table) {
            $table->id('SegmentID');
            $table->foreignId('BookingID')->constrained('reservations', 'BookingID')->cascadeOnDelete();
            $table->foreignId('TripID')->constrained('scheduled_trips', 'TripID');
            $table->foreignId('FareClassID')->constrained('fare_classes', 'FareClassID');
            $table->foreignId('BoardingLocationID')->constrained('locations', 'LocationID');
            $table->foreignId('DropoffLocationID')->constrained('locations', 'LocationID');
            $table->integer('SegmentOrder')->default(1);
            $table->string('Direction', 20)->default('OUTBOUND'); // OUTBOUND | RETURN | TRANSIT
            $table->timestamps();
        });

        Schema::create('booking_passengers', function (Blueprint $table) {
            $table->id('BookingPassengerID');
            $table->foreignId('BookingID')->constrained('reservations', 'BookingID')->cascadeOnDelete();
            $table->foreignId('PassengerID')->constrained('passengers', 'PassengerID');
            $table->string('PassengerType', 10)->default('ADT'); // ADT | CHD | INF
            $table->text('SpecialRequests')->nullable();
            $table->timestamps();
        });

        Schema::create('waiting_list', function (Blueprint $table) {
            $table->id('WaitlistID');
            $table->foreignId('TripID')->constrained('scheduled_trips', 'TripID')->cascadeOnDelete();
            $table->foreignId('CustomerID')->constrained('customers', 'CustomerID');
            $table->foreignId('AgencyID')->constrained('branches_agencies', 'AgencyID');
            $table->integer('RequestedSeats')->default(1);
            $table->integer('PriorityRank')->default(1);
            $table->string('Status', 20)->default('WAITING'); // WAITING | NOTIFIED | CONVERTED | EXPIRED
            $table->dateTime('CreatedAt');
        });

        Schema::create('booking_history', function (Blueprint $table) {
            $table->id('HistoryID');
            $table->foreignId('BookingID')->constrained('reservations', 'BookingID')->cascadeOnDelete();
            $table->foreignId('ChangedByUserID')->constrained('user_accounts', 'UserID');
            $table->string('ChangeType', 30); // CREATE | MODIFY | RESCHEDULE | CANCEL | REISSUE
            $table->json('OldSnapshotJSON')->nullable();
            $table->json('NewSnapshotJSON')->nullable();
            $table->decimal('FareDiff', 12, 2)->default(0);
            $table->decimal('ChangeFee', 12, 2)->default(0);
            $table->dateTime('ChangedAt');
            $table->text('Reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_history');
        Schema::dropIfExists('waiting_list');
        Schema::dropIfExists('booking_passengers');
        Schema::dropIfExists('reservation_segments');
        Schema::dropIfExists('reservations');
    }
};
