<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table) {
            $table->id('CarrierID');
            $table->string('CarrierCode', 15)->unique();
            $table->string('Name', 150);
            $table->string('TransportMode', 20); // LAND | AIR
            $table->string('LicenseNo', 60)->nullable();
            $table->string('ApiIntegrationType', 40)->default('STANDALONE'); // STANDALONE | HITIT_CRANE_API
            $table->timestamps();
        });

        Schema::create('branches_agencies', function (Blueprint $table) {
            $table->id('AgencyID');
            $table->foreignId('ParentCarrierID')->nullable()->constrained('carriers', 'CarrierID')->nullOnDelete();
            $table->string('Name', 150);
            $table->string('Type', 20); // BRANCH | AGENCY
            $table->string('Country', 80);
            $table->string('City', 80);
            $table->string('CurrencyDefault', 10)->default('YER'); // YER | SAR | USD
            $table->string('CommissionType', 20)->default('PERCENT'); // PERCENT | FIXED
            $table->decimal('CommissionRate', 8, 2)->default(0);
            $table->decimal('CreditLimit', 12, 2)->default(0);
            $table->decimal('CurrentBalance', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id('EmployeeID');
            $table->foreignId('AgencyID')->constrained('branches_agencies', 'AgencyID')->cascadeOnDelete();
            $table->string('FullName', 150);
            $table->string('JobTitle', 100);
            $table->string('Phone', 30);
            $table->string('Email', 150)->nullable();
            $table->date('HireDate')->nullable();
            $table->boolean('IsActive')->default(true);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id('RoleID');
            $table->string('RoleName', 80)->unique();
            $table->string('Scope', 20); // ADMIN | AGENT | OPS | ACC
            $table->string('Description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id('PermissionID');
            $table->string('PermCode', 80)->unique();
            $table->string('Module', 60);
            $table->string('Description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('RoleID')->constrained('roles', 'RoleID')->cascadeOnDelete();
            $table->foreignId('PermissionID')->constrained('permissions', 'PermissionID')->cascadeOnDelete();
            $table->dateTime('GrantedAt');
            $table->primary(['RoleID', 'PermissionID']);
        });

        Schema::create('user_accounts', function (Blueprint $table) {
            $table->id('UserID');
            $table->foreignId('EmployeeID')->unique()->constrained('employees', 'EmployeeID')->cascadeOnDelete();
            $table->foreignId('RoleID')->constrained('roles', 'RoleID');
            $table->string('Username', 60)->unique();
            $table->string('PasswordHash', 255);
            $table->dateTime('LastLogin')->nullable();
            $table->string('Status', 20)->default('ACTIVE'); // ACTIVE | LOCKED
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id('LogID');
            $table->foreignId('UserID')->nullable()->constrained('user_accounts', 'UserID')->nullOnDelete();
            $table->foreignId('AgencyID')->nullable()->constrained('branches_agencies', 'AgencyID')->nullOnDelete();
            $table->string('EntityName', 80);
            $table->unsignedBigInteger('RecordID');
            $table->string('Action', 30); // CREATE | UPDATE | CANCEL | ISSUE | VERIFY | DELETE
            $table->json('OldJSON')->nullable();
            $table->json('NewJSON')->nullable();
            $table->dateTime('Timestamp');
            $table->index(['EntityName', 'RecordID']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('user_accounts');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('branches_agencies');
        Schema::dropIfExists('carriers');
    }
};
