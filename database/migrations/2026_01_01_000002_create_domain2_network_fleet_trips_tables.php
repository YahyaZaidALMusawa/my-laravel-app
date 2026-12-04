<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id('LocationID');
            $table->string('Code', 15)->unique();
            $table->string('Name', 120);
            $table->string('City', 80);
            $table->string('Country', 80);
            $table->string('LocationType', 30); // AIRPORT | BUS_STATION | BORDER_CROSSING | STOP
            $table->timestamps();
        });

        Schema::create('routes', function (Blueprint $table) {
            $table->id('RouteID');
            $table->foreignId('OriginLocationID')->constrained('locations', 'LocationID');
            $table->foreignId('DestLocationID')->constrained('locations', 'LocationID');
            $table->string('TransportMode', 20); // LAND | AIR
            $table->integer('DistanceKm')->nullable();
            $table->boolean('IsInternational')->default(true);
            $table->timestamps();
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->id('StopID');
            $table->foreignId('RouteID')->constrained('routes', 'RouteID')->cascadeOnDelete();
            $table->foreignId('LocationID')->constrained('locations', 'LocationID');
            $table->integer('StopOrder');
            $table->integer('OffsetMins')->default(0);
            $table->string('StopType', 30); // BOARDING | TRANSIT | BORDER | DROPOFF
            $table->timestamps();
        });

        Schema::create('vehicles_fleet', function (Blueprint $table) {
            $table->id('VehicleID');
            $table->foreignId('CarrierID')->constrained('carriers', 'CarrierID');
            $table->string('VehicleMode', 20); // BUS | AIRCRAFT
            $table->string('FleetNumber', 40);
            $table->string('PlateOrTailNo', 40)->unique();
            $table->string('ModelOrClass', 50); // VIP | STANDARD | A320 | A330
            $table->integer('TotalCapacity');
            $table->json('AmenitiesJSON')->nullable();
            $table->string('Status', 30)->default('ACTIVE'); // ACTIVE | MAINTENANCE | RETIRED
            $table->timestamps();
        });

        Schema::create('drivers_crew', function (Blueprint $table) {
            $table->id('CrewID');
            $table->foreignId('CarrierID')->constrained('carriers', 'CarrierID');
            $table->string('FullName', 150);
            $table->string('LicenseNo', 60);
            $table->string('CrewRole', 30); // DRIVER | CO_DRIVER | CAPTAIN
            $table->string('Phone', 30);
            $table->string('Status', 30)->default('ACTIVE'); // ACTIVE | ON_LEAVE | INACTIVE
            $table->timestamps();
        });

        Schema::create('scheduled_trips', function (Blueprint $table) {
            $table->id('TripID');
            $table->foreignId('CarrierID')->constrained('carriers', 'CarrierID');
            $table->foreignId('RouteID')->constrained('routes', 'RouteID');
            $table->foreignId('VehicleID')->constrained('vehicles_fleet', 'VehicleID');
            $table->foreignId('PrimaryCrewID')->nullable()->constrained('drivers_crew', 'CrewID')->nullOnDelete();
            $table->string('TripOrFlightNo', 25);
            $table->date('TripDate');
            $table->time('AttendanceTime')->nullable();
            $table->integer('WaitDurationMins')->default(0);
            $table->dateTime('DepartureDateTime');
            $table->dateTime('ArrivalDateTime');
            $table->integer('DurationMins');
            $table->integer('AvailableSeats');
            $table->string('TripStatus', 30)->default('SCHEDULED'); // SCHEDULED | DELAYED | BOARDING | DEPARTED | COMPLETED | CANCELLED
            $table->timestamps();
            $table->index(['TripDate', 'TripStatus']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_trips');
        Schema::dropIfExists('drivers_crew');
        Schema::dropIfExists('vehicles_fleet');
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('routes');
        Schema::dropIfExists('locations');
    }
};
