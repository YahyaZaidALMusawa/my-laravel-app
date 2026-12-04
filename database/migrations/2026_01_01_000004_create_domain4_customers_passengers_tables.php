<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id('CustomerID');
            $table->string('FullName', 150);
            $table->string('PhoneNumber', 25)->unique();
            $table->string('WhatsAppNumber', 25)->nullable();
            $table->string('Email', 150)->nullable();
            $table->string('PassportNumber', 40)->nullable();
            $table->date('DateOfBirth')->nullable();
            $table->timestamps();
        });

        Schema::create('passengers', function (Blueprint $table) {
            $table->id('PassengerID');
            $table->string('FullName', 150);
            $table->text('PassportNumberEncrypted');
            $table->date('PassportExpiry')->nullable();
            $table->date('DateOfBirth')->nullable();
            $table->string('Nationality', 60)->nullable();
            $table->string('VisaOrResidencyNo', 60)->nullable();
            $table->string('PassengerType', 10)->default('ADT'); // ADT | CHD | INF
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passengers');
        Schema::dropIfExists('customers');
    }
};
