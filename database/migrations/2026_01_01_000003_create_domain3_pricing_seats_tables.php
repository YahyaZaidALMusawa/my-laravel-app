<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fare_classes', function (Blueprint $table) {
            $table->id('FareClassID');
            $table->foreignId('CarrierID')->constrained('carriers', 'CarrierID');
            $table->foreignId('TripID')->constrained('scheduled_trips', 'TripID')->cascadeOnDelete();
            $table->string('CabinOrBusClass', 30); // VIP | STANDARD | ECONOMY | BUSINESS
            $table->string('FareCode', 20);
            $table->decimal('BasePrice', 12, 2);
            $table->decimal('TaxesAndFees', 12, 2)->default(0);
            $table->string('Currency', 10)->default('YER'); // YER | SAR | USD
            $table->string('SeasonTag', 20)->default('REGULAR'); // HAJJ | UMRAH | EID | REGULAR
            $table->integer('BaggageAllowanceKg')->default(30);
            $table->boolean('IsRefundable')->default(true);
            $table->boolean('IsModifiable')->default(true);
            $table->decimal('ChangeFee', 12, 2)->default(0);
            $table->decimal('CancelPenaltyPct', 5, 2)->default(0);
            $table->integer('AllocatedSeats')->default(0);
            $table->timestamps();
        });

        Schema::create('seat_inventory', function (Blueprint $table) {
            $table->id('SeatInvID');
            $table->foreignId('TripID')->constrained('scheduled_trips', 'TripID')->cascadeOnDelete();
            $table->string('SeatNumber', 10);
            $table->string('SeatType', 20)->default('WINDOW'); // WINDOW | AISLE | FRONT | FAMILY
            $table->string('SeatStatus', 20)->default('AVAILABLE'); // AVAILABLE | HELD | BOOKED | BLOCKED
            $table->dateTime('LockedUntil')->nullable();
            $table->foreignId('LockedByUserID')->nullable()->constrained('user_accounts', 'UserID')->nullOnDelete();
            $table->timestamps();
            $table->unique(['TripID', 'SeatNumber']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_inventory');
        Schema::dropIfExists('fare_classes');
    }
};
