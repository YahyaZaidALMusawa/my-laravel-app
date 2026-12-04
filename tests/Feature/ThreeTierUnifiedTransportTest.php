<?php

namespace Tests\Feature;

use BLL\DTOs\CreateReservationDTO;
use BLL\Services\FinancialSettlementService;
use BLL\Services\ReservationWorkflowService;
use BLL\Services\TicketingManifestCargoService;
use DAL\Models\ScheduledTrip;
use DAL\Models\SeatInventory;
use DAL\Models\UserAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class ThreeTierUnifiedTransportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\UnifiedTransportSeeder::class);
    }

    public function test_three_tier_strict_layer_isolation(): void
    {
        $presentationDir = base_path('Presentation');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($presentationDir));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $content = file_get_contents($file->getPathname());
                $this->assertStringNotContainsString('use DAL\\', $content, "Presentation file {$file->getFilename()} must not import DAL.");
            }
        }

        $bllDir = base_path('BLL');
        $bllIter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($bllDir));
        foreach ($bllIter as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $content = file_get_contents($file->getPathname());
                $this->assertStringNotContainsString('use Presentation\\', $content, "BLL file {$file->getFilename()} must not import Presentation.");
                $this->assertStringNotContainsString('Illuminate\\Http\\', $content, "BLL file {$file->getFilename()} must not import HTTP classes.");
            }
        }
    }

    public function test_login_and_main_pages_render_with_seeded_data(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('النظام الموحد');

        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');

        $this->get('/')->assertStatus(200)->assertSee('لوحة التحكم');
        $this->get('/trips')->assertStatus(200)->assertSee('BRK-104')->assertSee('IY 301');
        $this->get('/reservations')->assertStatus(200)->assertSee('BRK-8841')->assertSee('ABC123');
        $this->get('/reservations/create')->assertStatus(200)->assertSee('معالج الحجز الموحد');
        $this->get('/customers')->assertStatus(200)->assertSee('أحمد محمد علي الحداد');
        $this->get('/tickets')->assertStatus(200)->assertSee('TK-100942')->assertSee('099-2401188421');
        $this->get('/manifests')->assertStatus(200)->assertSee('MNF-BRK-104-01');
        $this->get('/cargo')->assertStatus(200)->assertSee('WB-BRK-5001');
        $this->get('/financials/invoices')->assertStatus(200)->assertSee('INV-2026-0001');
        $this->get('/financials/payments')->assertStatus(200)->assertSee('KRM-992011');
        $this->get('/financials/refunds')->assertStatus(200);
        $this->get('/financials/settlements')->assertStatus(200);
        $this->get('/admin')->assertStatus(200)->assertSee('المدير العام');
        $this->get('/admin/audit')->assertStatus(200);
    }

    public function test_unified_reservation_ticketing_manifest_and_refund_workflow(): void
    {
        $admin = UserAccount::where('Username', 'admin')->firstOrFail();
        $trip = ScheduledTrip::with('fareClasses', 'route')->where('TripOrFlightNo', 'BRK-104')->firstOrFail();
        $fare = $trip->fareClasses->firstOrFail();
        $seat = SeatInventory::where('TripID', $trip->TripID)->where('SeatStatus', 'AVAILABLE')->firstOrFail();

        /** @var ReservationWorkflowService $resService */
        $resService = app(ReservationWorkflowService::class);
        $dto = new CreateReservationDTO(
            customerName: 'ياسر عبدالله القباطي',
            customerPhone: '777888999',
            customerWhatsapp: '967777888999',
            customerEmail: 'yasser@example.com',
            tripId: $trip->TripID,
            fareClassId: $fare->FareClassID,
            returnTripId: null,
            returnFareClassId: null,
            boardingLocationId: $trip->route->OriginLocationID,
            dropoffLocationId: $trip->route->DestLocationID,
            tripType: 'ONE_WAY',
            agencyId: $admin->employee->AgencyID,
            createdByUserId: $admin->UserID,
            passengers: [
                [
                    'full_name' => 'ياسر عبدالله القباطي',
                    'passport_no' => 'P99887766',
                    'passport_expiry' => now()->addYears(3)->toDateString(),
                    'nationality' => 'اليمن',
                    'visa_no' => 'UMR-7711',
                    'passenger_type' => 'ADT',
                    'seat_inv_id' => $seat->SeatInvID,
                ],
            ],
            issueImmediately: true,
            initialPaymentAmount: 42000.00,
            paymentMethod: 'CASH',
            payerName: 'ياسر عبدالله القباطي',
        );

        $reservation = $resService->createUnifiedReservation($dto);

        $this->assertEquals('TICKETED', $reservation->BookingStatus);
        $this->assertCount(1, $reservation->tickets);

        $ticket = $reservation->tickets->first();
        $this->assertEquals('BOOKED', $seat->fresh()->SeatStatus);

        /** @var TicketingManifestCargoService $tmcService */
        $tmcService = app(TicketingManifestCargoService::class);
        $manifest = $tmcService->generateTripManifest($trip->TripID, 'منفذ الوديعة البري', $admin->UserID, $admin->employee->AgencyID);
        $this->assertGreaterThanOrEqual(3, $manifest->TotalPassengers);

        /** @var FinancialSettlementService $finService */
        $finService = app(FinancialSettlementService::class);
        $refund = $finService->processTicketRefund($ticket->TicketID, 'REFUND', 'CASH', 'إلغاء تجربة', $admin->UserID, $admin->employee->AgencyID);

        $this->assertEquals('REFUNDED', $ticket->fresh()->TicketStatus);
        $this->assertEquals('AVAILABLE', $seat->fresh()->SeatStatus);
        $this->assertGreaterThan(0, (float) $refund->RefundedAmount);
    }
}
