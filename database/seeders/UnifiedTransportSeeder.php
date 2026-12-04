<?php

namespace Database\Seeders;

use DAL\Models\AgencySettlement;
use DAL\Models\AuditLog;
use DAL\Models\BookingHistory;
use DAL\Models\BookingPassenger;
use DAL\Models\BranchAgency;
use DAL\Models\CargoLuggage;
use DAL\Models\Carrier;
use DAL\Models\Customer;
use DAL\Models\DriverCrew;
use DAL\Models\Employee;
use DAL\Models\FareClass;
use DAL\Models\Invoice;
use DAL\Models\Location;
use DAL\Models\Notification;
use DAL\Models\Passenger;
use DAL\Models\Payment;
use DAL\Models\Permission;
use DAL\Models\Reservation;
use DAL\Models\ReservationSegment;
use DAL\Models\Role;
use DAL\Models\RolePermission;
use DAL\Models\Route;
use DAL\Models\RouteStop;
use DAL\Models\ScheduledTrip;
use DAL\Models\SeatInventory;
use DAL\Models\Ticket;
use DAL\Models\TripManifest;
use DAL\Models\UserAccount;
use DAL\Models\VehicleFleet;
use DAL\Models\WaitingList;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UnifiedTransportSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Carriers (Al-Baraka Land + Yemenia Air HITIT/CRANE)
        $brk = Carrier::create([
            'CarrierCode' => 'BRK',
            'Name' => 'شركة البركة للنقل البري والدولي',
            'TransportMode' => 'LAND',
            'LicenseNo' => 'YE-LAND-2026-001',
            'ApiIntegrationType' => 'STANDALONE',
        ]);

        $iy = Carrier::create([
            'CarrierCode' => 'IY',
            'Name' => 'الخطوط الجوية اليمنية (HITIT / CRANE)',
            'TransportMode' => 'AIR',
            'LicenseNo' => 'IATA-099-IY',
            'ApiIntegrationType' => 'HITIT_CRANE_API',
        ]);

        // 2. Branches & Agencies
        $sanaaBranch = BranchAgency::create([
            'ParentCarrierID' => $brk->CarrierID,
            'Name' => 'الفرع الرئيسي - صنعاء (شارع الستين)',
            'Type' => 'BRANCH',
            'Country' => 'اليمن',
            'City' => 'صنعاء',
            'CurrencyDefault' => 'YER',
            'CommissionType' => 'PERCENT',
            'CommissionRate' => 0.00,
            'CreditLimit' => 10000000.00,
            'CurrentBalance' => 0.00,
        ]);

        $adenBranch = BranchAgency::create([
            'ParentCarrierID' => $brk->CarrierID,
            'Name' => 'فرع عدن - المنصورة',
            'Type' => 'BRANCH',
            'Country' => 'اليمن',
            'City' => 'عدن',
            'CurrencyDefault' => 'YER',
            'CommissionType' => 'PERCENT',
            'CommissionRate' => 0.00,
            'CreditLimit' => 5000000.00,
            'CurrentBalance' => 0.00,
        ]);

        $riyadhAgency = BranchAgency::create([
            'ParentCarrierID' => null,
            'Name' => 'وكالة السفير للسفريات والسياحة - الرياض',
            'Type' => 'AGENCY',
            'Country' => 'السعودية',
            'City' => 'الرياض',
            'CurrencyDefault' => 'SAR',
            'CommissionType' => 'PERCENT',
            'CommissionRate' => 7.50,
            'CreditLimit' => 150000.00,
            'CurrentBalance' => 12400.00,
        ]);

        $sanaaAirAgency = BranchAgency::create([
            'ParentCarrierID' => $iy->CarrierID,
            'Name' => 'وكالة الأفق لخدمات الطيران (HITIT)',
            'Type' => 'AGENCY',
            'Country' => 'اليمن',
            'City' => 'صنعاء',
            'CurrencyDefault' => 'USD',
            'CommissionType' => 'PERCENT',
            'CommissionRate' => 5.00,
            'CreditLimit' => 50000.00,
            'CurrentBalance' => 3800.00,
        ]);

        // 3. RBAC Roles & Permissions (8 Roles from SRS Q40-44)
        $rolesData = [
            ['RoleName' => 'المدير العام', 'Scope' => 'ADMIN', 'Description' => 'كامل الصلاحيات والاعتمادات والتقارير'],
            ['RoleName' => 'مسؤول النظام', 'Scope' => 'ADMIN', 'Description' => 'إدارة المستخدمين والصلاحيات والإعدادات'],
            ['RoleName' => 'موظف الحجوزات', 'Scope' => 'AGENT', 'Description' => 'إنشاء وتعديل الحجوزات واستقبال العملاء'],
            ['RoleName' => 'موظف إصدار التذاكر', 'Scope' => 'AGENT', 'Description' => 'إصدار التذاكر وإعادة الإصدار والإلغاء'],
            ['RoleName' => 'مشرف الحركة والتشغيل', 'Scope' => 'OPS', 'Description' => 'إدارة الرحلات والأسطول وكشوفات المنافذ'],
            ['RoleName' => 'أمين الصندوق والمحاسب', 'Scope' => 'ACC', 'Description' => 'التحصيل ومطابقة الحوالات والتسويات والاسترداد'],
            ['RoleName' => 'مسؤول الأمتعة والعفش', 'Scope' => 'OPS', 'Description' => 'وزن الشحنات وإصدار بوالص الشحن'],
            ['RoleName' => 'وكيل سفر خارجي', 'Scope' => 'AGENT', 'Description' => 'حجز وإصدار تذاكر ضمن السقف الائتماني'],
        ];

        $roles = [];
        foreach ($rolesData as $r) {
            $roles[$r['RoleName']] = Role::create($r);
        }

        $permsData = [
            ['PermCode' => 'trips.manage', 'Module' => 'Network', 'Description' => 'إضافة وتعديل وحالة الرحلات'],
            ['PermCode' => 'reservations.create', 'Module' => 'Reservations', 'Description' => 'إنشاء وتعديل الحجوزات'],
            ['PermCode' => 'tickets.issue', 'Module' => 'Ticketing', 'Description' => 'إصدار وتعديل وإلغاء التذاكر'],
            ['PermCode' => 'manifests.manage', 'Module' => 'Operations', 'Description' => 'إصدار واعتماد كشوفات الركاب للمنافذ'],
            ['PermCode' => 'cargo.manage', 'Module' => 'Cargo', 'Description' => 'إدارة شحن العفش وبوالص الشحن'],
            ['PermCode' => 'payments.collect', 'Module' => 'Financials', 'Description' => 'استلام المدفوعات وإصدار الفواتير'],
            ['PermCode' => 'payments.verify', 'Module' => 'Financials', 'Description' => 'مطابقة واعتماد الحوالات والتسويات'],
            ['PermCode' => 'refunds.approve', 'Module' => 'Financials', 'Description' => 'اعتماد وتنفيذ الاستردادات'],
            ['PermCode' => 'reports.view', 'Module' => 'Reports', 'Description' => 'استعراض التقارير وسجل التدقيق'],
            ['PermCode' => 'users.manage', 'Module' => 'Security', 'Description' => 'إدارة الموظفين والحسابات والصلاحيات'],
        ];

        $perms = [];
        foreach ($permsData as $p) {
            $perms[$p['PermCode']] = Permission::create($p);
        }

        $rolePermMap = [
            'المدير العام' => array_keys($perms),
            'مسؤول النظام' => array_keys($perms),
            'موظف الحجوزات' => ['reservations.create', 'payments.collect', 'reports.view'],
            'موظف إصدار التذاكر' => ['reservations.create', 'tickets.issue', 'payments.collect'],
            'مشرف الحركة والتشغيل' => ['trips.manage', 'manifests.manage', 'reports.view'],
            'أمين الصندوق والمحاسب' => ['payments.collect', 'payments.verify', 'refunds.approve', 'reports.view'],
            'مسؤول الأمتعة والعفش' => ['cargo.manage', 'payments.collect'],
            'وكيل سفر خارجي' => ['reservations.create', 'tickets.issue'],
        ];

        foreach ($rolePermMap as $roleName => $codes) {
            foreach ($codes as $code) {
                RolePermission::create([
                    'RoleID' => $roles[$roleName]->RoleID,
                    'PermissionID' => $perms[$code]->PermissionID,
                    'GrantedAt' => now(),
                ]);
            }
        }

        // 4. Employees & UserAccounts (password: password123)
        $password = Hash::make('password123');
        $usersSeed = [
            ['agency' => $sanaaBranch->AgencyID, 'role' => 'المدير العام', 'name' => 'أ. عبدالله قائد الأصبحي', 'title' => 'المدير العام', 'phone' => '777100001', 'username' => 'admin'],
            ['agency' => $sanaaBranch->AgencyID, 'role' => 'موظف الحجوزات', 'name' => 'خالد صالح الحميري', 'title' => 'موظف حجوزات واستقبال', 'phone' => '777100002', 'username' => 'booking1'],
            ['agency' => $sanaaAirAgency->AgencyID, 'role' => 'موظف إصدار التذاكر', 'name' => 'سارة محمد العولقي', 'title' => 'أخصائي تذاكر HITIT', 'phone' => '777100003', 'username' => 'ticketing1'],
            ['agency' => $sanaaBranch->AgencyID, 'role' => 'مشرف الحركة والتشغيل', 'name' => 'ماجد يحيى الشامي', 'title' => 'مشرف الحركة والمنافذ', 'phone' => '777100004', 'username' => 'ops1'],
            ['agency' => $sanaaBranch->AgencyID, 'role' => 'أمين الصندوق والمحاسب', 'name' => 'فيصل علي المقطري', 'title' => 'المحاسب الرئيسي', 'phone' => '777100005', 'username' => 'acc1'],
            ['agency' => $sanaaBranch->AgencyID, 'role' => 'مسؤول الأمتعة والعفش', 'name' => 'نبيل حسن الجبري', 'title' => 'مشرف شحن العفش', 'phone' => '777100006', 'username' => 'cargo1'],
            ['agency' => $riyadhAgency->AgencyID, 'role' => 'وكيل سفر خارجي', 'name' => 'فهد عبدالرحمن القحطاني', 'title' => 'وكيل الرياض المعتمد', 'phone' => '0505100007', 'username' => 'agent_ruh'],
        ];

        $userAccounts = [];
        foreach ($usersSeed as $u) {
            $emp = Employee::create([
                'AgencyID' => $u['agency'],
                'FullName' => $u['name'],
                'JobTitle' => $u['title'],
                'Phone' => $u['phone'],
                'Email' => $u['username'] . '@albaraka-iy.local',
                'HireDate' => '2024-01-15',
                'IsActive' => true,
            ]);
            $userAccounts[$u['username']] = UserAccount::create([
                'EmployeeID' => $emp->EmployeeID,
                'RoleID' => $roles[$u['role']]->RoleID,
                'Username' => $u['username'],
                'PasswordHash' => $password,
                'LastLogin' => now(),
                'Status' => 'ACTIVE',
            ]);
        }

        // 5. Locations (Land Bus Stations, Border Crossing & Airports)
        $locs = [
            'BRK-SAH' => Location::create(['Code' => 'BRK-SAH', 'Name' => 'محطة البركة - صنعاء', 'City' => 'صنعاء', 'Country' => 'اليمن', 'LocationType' => 'BUS_STATION']),
            'BRK-TAI' => Location::create(['Code' => 'BRK-TAI', 'Name' => 'مكتب البركة - تعز', 'City' => 'تعز', 'Country' => 'اليمن', 'LocationType' => 'BUS_STATION']),
            'BRK-ADE' => Location::create(['Code' => 'BRK-ADE', 'Name' => 'محطة البركة - عدن', 'City' => 'عدن', 'Country' => 'اليمن', 'LocationType' => 'BUS_STATION']),
            'BRK-WAD' => Location::create(['Code' => 'BRK-WAD', 'Name' => 'منفذ الوديعة البري', 'City' => 'الوديعة', 'Country' => 'الحدود اليمنية السعودية', 'LocationType' => 'BORDER_CROSSING']),
            'BRK-RUH' => Location::create(['Code' => 'BRK-RUH', 'Name' => 'محطة النقل الدولي - الرياض', 'City' => 'الرياض', 'Country' => 'السعودية', 'LocationType' => 'BUS_STATION']),
            'BRK-MKH' => Location::create(['Code' => 'BRK-MKH', 'Name' => 'محطة البركة - مكة المكرمة', 'City' => 'مكة المكرمة', 'Country' => 'السعودية', 'LocationType' => 'BUS_STATION']),
            'BRK-JED' => Location::create(['Code' => 'BRK-JED', 'Name' => 'محطة البركة - جدة', 'City' => 'جدة', 'Country' => 'السعودية', 'LocationType' => 'BUS_STATION']),
            'SAH' => Location::create(['Code' => 'SAH', 'Name' => 'مطار صنعاء الدولي', 'City' => 'صنعاء', 'Country' => 'اليمن', 'LocationType' => 'AIRPORT']),
            'ADE' => Location::create(['Code' => 'ADE', 'Name' => 'مطار عدن الدولي', 'City' => 'عدن', 'Country' => 'اليمن', 'LocationType' => 'AIRPORT']),
            'CAI' => Location::create(['Code' => 'CAI', 'Name' => 'مطار القاهرة الدولي', 'City' => 'القاهرة', 'Country' => 'مصر', 'LocationType' => 'AIRPORT']),
            'RUH' => Location::create(['Code' => 'RUH', 'Name' => 'مطار الملك خالد الدولي', 'City' => 'الرياض', 'Country' => 'السعودية', 'LocationType' => 'AIRPORT']),
            'JED' => Location::create(['Code' => 'JED', 'Name' => 'مطار الملك عبدالعزيز الدولي', 'City' => 'جدة', 'Country' => 'السعودية', 'LocationType' => 'AIRPORT']),
        ];

        // 6. Routes & Stops
        $routeSahMkh = Route::create([
            'OriginLocationID' => $locs['BRK-SAH']->LocationID,
            'DestLocationID' => $locs['BRK-MKH']->LocationID,
            'TransportMode' => 'LAND',
            'DistanceKm' => 1450,
            'IsInternational' => true,
        ]);
        RouteStop::create(['RouteID' => $routeSahMkh->RouteID, 'LocationID' => $locs['BRK-SAH']->LocationID, 'StopOrder' => 1, 'OffsetMins' => 0, 'StopType' => 'BOARDING']);
        RouteStop::create(['RouteID' => $routeSahMkh->RouteID, 'LocationID' => $locs['BRK-WAD']->LocationID, 'StopOrder' => 2, 'OffsetMins' => 540, 'StopType' => 'BORDER']);
        RouteStop::create(['RouteID' => $routeSahMkh->RouteID, 'LocationID' => $locs['BRK-MKH']->LocationID, 'StopOrder' => 3, 'OffsetMins' => 1320, 'StopType' => 'DROPOFF']);

        $routeAdeRuh = Route::create([
            'OriginLocationID' => $locs['BRK-ADE']->LocationID,
            'DestLocationID' => $locs['BRK-RUH']->LocationID,
            'TransportMode' => 'LAND',
            'DistanceKm' => 1650,
            'IsInternational' => true,
        ]);
        RouteStop::create(['RouteID' => $routeAdeRuh->RouteID, 'LocationID' => $locs['BRK-ADE']->LocationID, 'StopOrder' => 1, 'OffsetMins' => 0, 'StopType' => 'BOARDING']);
        RouteStop::create(['RouteID' => $routeAdeRuh->RouteID, 'LocationID' => $locs['BRK-WAD']->LocationID, 'StopOrder' => 2, 'OffsetMins' => 600, 'StopType' => 'BORDER']);
        RouteStop::create(['RouteID' => $routeAdeRuh->RouteID, 'LocationID' => $locs['BRK-RUH']->LocationID, 'StopOrder' => 3, 'OffsetMins' => 1440, 'StopType' => 'DROPOFF']);

        $routeSahCai = Route::create([
            'OriginLocationID' => $locs['SAH']->LocationID,
            'DestLocationID' => $locs['CAI']->LocationID,
            'TransportMode' => 'AIR',
            'DistanceKm' => 2100,
            'IsInternational' => true,
        ]);

        $routeAdeJed = Route::create([
            'OriginLocationID' => $locs['ADE']->LocationID,
            'DestLocationID' => $locs['JED']->LocationID,
            'TransportMode' => 'AIR',
            'DistanceKm' => 1150,
            'IsInternational' => true,
        ]);

        // 7. Vehicles & Crew
        $vipBus = VehicleFleet::create([
            'CarrierID' => $brk->CarrierID,
            'VehicleMode' => 'BUS',
            'FleetNumber' => 'BUS-VIP-01',
            'PlateOrTailNo' => '1-45890-YE',
            'ModelOrClass' => 'VIP',
            'TotalCapacity' => 36,
            'AmenitiesJSON' => ['wifi' => true, 'screens' => true, 'usb_chargers' => true, 'recliner' => true],
            'Status' => 'ACTIVE',
        ]);

        $stdBus = VehicleFleet::create([
            'CarrierID' => $brk->CarrierID,
            'VehicleMode' => 'BUS',
            'FleetNumber' => 'BUS-STD-04',
            'PlateOrTailNo' => '2-77211-YE',
            'ModelOrClass' => 'STANDARD',
            'TotalCapacity' => 45,
            'AmenitiesJSON' => ['wifi' => false, 'ac' => true, 'usb_chargers' => true],
            'Status' => 'ACTIVE',
        ]);

        $a320 = VehicleFleet::create([
            'CarrierID' => $iy->CarrierID,
            'VehicleMode' => 'AIRCRAFT',
            'FleetNumber' => 'IY-A320-01',
            'PlateOrTailNo' => '7O-AFA',
            'ModelOrClass' => 'Airbus A320-200',
            'TotalCapacity' => 150,
            'AmenitiesJSON' => ['business_rows' => 4, 'economy_rows' => 23],
            'Status' => 'ACTIVE',
        ]);

        $driver1 = DriverCrew::create([
            'CarrierID' => $brk->CarrierID,
            'FullName' => 'عبده قاسم الذماري',
            'LicenseNo' => 'DL-INT-8821',
            'CrewRole' => 'DRIVER',
            'Phone' => '777400011',
            'Status' => 'ACTIVE',
        ]);

        $captain1 = DriverCrew::create([
            'CarrierID' => $iy->CarrierID,
            'FullName' => 'الكابتن طارق باوزير',
            'LicenseNo' => 'ATPL-IY-309',
            'CrewRole' => 'CAPTAIN',
            'Phone' => '777400022',
            'Status' => 'ACTIVE',
        ]);

        // 8. Scheduled Trips (Land + Air)
        $tripBrk104 = ScheduledTrip::create([
            'CarrierID' => $brk->CarrierID,
            'RouteID' => $routeSahMkh->RouteID,
            'VehicleID' => $vipBus->VehicleID,
            'PrimaryCrewID' => $driver1->CrewID,
            'TripOrFlightNo' => 'BRK-104',
            'TripDate' => now()->addDays(2)->toDateString(),
            'AttendanceTime' => '16:00:00',
            'WaitDurationMins' => 60,
            'DepartureDateTime' => now()->addDays(2)->setTime(17, 0),
            'ArrivalDateTime' => now()->addDays(3)->setTime(15, 0),
            'DurationMins' => 1320,
            'AvailableSeats' => 34,
            'TripStatus' => 'SCHEDULED',
        ]);

        $tripBrk208 = ScheduledTrip::create([
            'CarrierID' => $brk->CarrierID,
            'RouteID' => $routeAdeRuh->RouteID,
            'VehicleID' => $stdBus->VehicleID,
            'PrimaryCrewID' => $driver1->CrewID,
            'TripOrFlightNo' => 'BRK-208',
            'TripDate' => now()->addDays(3)->toDateString(),
            'AttendanceTime' => '13:00:00',
            'WaitDurationMins' => 60,
            'DepartureDateTime' => now()->addDays(3)->setTime(14, 0),
            'ArrivalDateTime' => now()->addDays(4)->setTime(14, 0),
            'DurationMins' => 1440,
            'AvailableSeats' => 45,
            'TripStatus' => 'SCHEDULED',
        ]);

        $tripIy301 = ScheduledTrip::create([
            'CarrierID' => $iy->CarrierID,
            'RouteID' => $routeSahCai->RouteID,
            'VehicleID' => $a320->VehicleID,
            'PrimaryCrewID' => $captain1->CrewID,
            'TripOrFlightNo' => 'IY 301',
            'TripDate' => now()->addDays(4)->toDateString(),
            'AttendanceTime' => '06:00:00',
            'WaitDurationMins' => 0,
            'DepartureDateTime' => now()->addDays(4)->setTime(9, 0),
            'ArrivalDateTime' => now()->addDays(4)->setTime(12, 30),
            'DurationMins' => 210,
            'AvailableSeats' => 149,
            'TripStatus' => 'SCHEDULED',
        ]);

        $tripIy512 = ScheduledTrip::create([
            'CarrierID' => $iy->CarrierID,
            'RouteID' => $routeAdeJed->RouteID,
            'VehicleID' => $a320->VehicleID,
            'PrimaryCrewID' => $captain1->CrewID,
            'TripOrFlightNo' => 'IY 512',
            'TripDate' => now()->addDays(5)->toDateString(),
            'AttendanceTime' => '11:00:00',
            'WaitDurationMins' => 0,
            'DepartureDateTime' => now()->addDays(5)->setTime(14, 0),
            'ArrivalDateTime' => now()->addDays(5)->setTime(16, 0),
            'DurationMins' => 120,
            'AvailableSeats' => 150,
            'TripStatus' => 'SCHEDULED',
        ]);

        // 9. Fare Classes
        $fcBrkVip = FareClass::create([
            'CarrierID' => $brk->CarrierID,
            'TripID' => $tripBrk104->TripID,
            'CabinOrBusClass' => 'VIP',
            'FareCode' => 'VIP-UMR',
            'BasePrice' => 40000.00,
            'TaxesAndFees' => 2000.00,
            'Currency' => 'YER',
            'SeasonTag' => 'UMRAH',
            'BaggageAllowanceKg' => 30,
            'IsRefundable' => true,
            'IsModifiable' => true,
            'ChangeFee' => 3000.00,
            'CancelPenaltyPct' => 15.00,
            'AllocatedSeats' => 36,
        ]);

        $fcBrkStd = FareClass::create([
            'CarrierID' => $brk->CarrierID,
            'TripID' => $tripBrk208->TripID,
            'CabinOrBusClass' => 'STANDARD',
            'FareCode' => 'STD-REG',
            'BasePrice' => 380.00,
            'TaxesAndFees' => 20.00,
            'Currency' => 'SAR',
            'SeasonTag' => 'REGULAR',
            'BaggageAllowanceKg' => 25,
            'IsRefundable' => true,
            'IsModifiable' => true,
            'ChangeFee' => 40.00,
            'CancelPenaltyPct' => 20.00,
            'AllocatedSeats' => 45,
        ]);

        $fcIyEco = FareClass::create([
            'CarrierID' => $iy->CarrierID,
            'TripID' => $tripIy301->TripID,
            'CabinOrBusClass' => 'ECONOMY',
            'FareCode' => 'Y-FLEX',
            'BasePrice' => 350.00,
            'TaxesAndFees' => 50.00,
            'Currency' => 'USD',
            'SeasonTag' => 'REGULAR',
            'BaggageAllowanceKg' => 30,
            'IsRefundable' => true,
            'IsModifiable' => true,
            'ChangeFee' => 45.00,
            'CancelPenaltyPct' => 25.00,
            'AllocatedSeats' => 130,
        ]);

        FareClass::create([
            'CarrierID' => $iy->CarrierID,
            'TripID' => $tripIy301->TripID,
            'CabinOrBusClass' => 'BUSINESS',
            'FareCode' => 'C-BIZ',
            'BasePrice' => 620.00,
            'TaxesAndFees' => 80.00,
            'Currency' => 'USD',
            'SeasonTag' => 'REGULAR',
            'BaggageAllowanceKg' => 40,
            'IsRefundable' => true,
            'IsModifiable' => true,
            'ChangeFee' => 0.00,
            'CancelPenaltyPct' => 10.00,
            'AllocatedSeats' => 20,
        ]);

        FareClass::create([
            'CarrierID' => $iy->CarrierID,
            'TripID' => $tripIy512->TripID,
            'CabinOrBusClass' => 'ECONOMY',
            'FareCode' => 'M-UMRAH',
            'BasePrice' => 240.00,
            'TaxesAndFees' => 40.00,
            'Currency' => 'USD',
            'SeasonTag' => 'UMRAH',
            'BaggageAllowanceKg' => 30,
            'IsRefundable' => true,
            'IsModifiable' => true,
            'ChangeFee' => 30.00,
            'CancelPenaltyPct' => 15.00,
            'AllocatedSeats' => 150,
        ]);

        // 10. Seat Inventory
        $seatA1 = null;
        $seatA2 = null;
        for ($i = 1; $i <= 36; $i++) {
            $status = ($i <= 2) ? 'BOOKED' : 'AVAILABLE';
            $seat = SeatInventory::create([
                'TripID' => $tripBrk104->TripID,
                'SeatNumber' => 'A' . $i,
                'SeatType' => $i <= 8 ? 'FRONT' : ($i % 2 === 0 ? 'AISLE' : 'WINDOW'),
                'SeatStatus' => $status,
            ]);
            if ($i === 1) {
                $seatA1 = $seat;
            }
            if ($i === 2) {
                $seatA2 = $seat;
            }
        }
        for ($i = 1; $i <= 45; $i++) {
            SeatInventory::create([
                'TripID' => $tripBrk208->TripID,
                'SeatNumber' => 'B' . $i,
                'SeatType' => $i % 2 === 0 ? 'AISLE' : 'WINDOW',
                'SeatStatus' => 'AVAILABLE',
            ]);
        }
        $airSeat1 = null;
        for ($i = 1; $i <= 24; $i++) {
            $seat = SeatInventory::create([
                'TripID' => $tripIy301->TripID,
                'SeatNumber' => 'S' . $i,
                'SeatType' => $i <= 4 ? 'FRONT' : ($i % 2 === 0 ? 'AISLE' : 'WINDOW'),
                'SeatStatus' => $i === 1 ? 'BOOKED' : 'AVAILABLE',
            ]);
            if ($i === 1) {
                $airSeat1 = $seat;
            }
        }
        for ($i = 1; $i <= 24; $i++) {
            SeatInventory::create([
                'TripID' => $tripIy512->TripID,
                'SeatNumber' => 'S' . $i,
                'SeatType' => $i % 2 === 0 ? 'AISLE' : 'WINDOW',
                'SeatStatus' => 'AVAILABLE',
            ]);
        }

        // 11. Customers & Passengers
        $cust1 = Customer::create([
            'FullName' => 'أحمد محمد علي الحداد',
            'PhoneNumber' => '771234567',
            'WhatsAppNumber' => '967771234567',
            'Email' => 'ahmed.haddad@example.com',
            'PassportNumber' => '09876543',
            'DateOfBirth' => '1988-05-12',
        ]);
        $cust2 = Customer::create([
            'FullName' => 'سعيد عبدالله السقاف',
            'PhoneNumber' => '0559988776',
            'WhatsAppNumber' => '966559988776',
            'Email' => 'saeed.saqqaf@example.com',
            'PassportNumber' => '11223344',
            'DateOfBirth' => '1982-11-03',
        ]);

        $pax1 = Passenger::create([
            'FullName' => 'أحمد محمد علي الحداد',
            'PassportNumberEncrypted' => '09876543',
            'PassportExpiry' => '2029-08-01',
            'DateOfBirth' => '1988-05-12',
            'Nationality' => 'اليمن',
            'VisaOrResidencyNo' => 'UMR-449012',
            'PassengerType' => 'ADT',
        ]);
        $pax2 = Passenger::create([
            'FullName' => 'فاطمة أحمد محمد الحداد',
            'PassportNumberEncrypted' => '09876599',
            'PassportExpiry' => '2029-08-01',
            'DateOfBirth' => '2016-03-10',
            'Nationality' => 'اليمن',
            'VisaOrResidencyNo' => 'UMR-449013',
            'PassengerType' => 'CHD',
        ]);

        // 12. Sample Land Reservation (BRK-8841) + Air PNR Reservation (ABC123)
        $resLand = Reservation::create([
            'BookingRef_PNR' => 'BRK-8841',
            'CustomerID' => $cust1->CustomerID,
            'AgencyID' => $sanaaBranch->AgencyID,
            'CreatedByUserID' => $userAccounts['booking1']->UserID,
            'BookingMode' => 'LAND',
            'TripType' => 'ONE_WAY',
            'BookingDate' => now()->subHours(5),
            'TicketingTimeLimit' => now()->addDay(),
            'BookingStatus' => 'TICKETED',
            'TotalAmount' => 84000.00,
            'Currency' => 'YER',
        ]);

        $segLand = ReservationSegment::create([
            'BookingID' => $resLand->BookingID,
            'TripID' => $tripBrk104->TripID,
            'FareClassID' => $fcBrkVip->FareClassID,
            'BoardingLocationID' => $locs['BRK-SAH']->LocationID,
            'DropoffLocationID' => $locs['BRK-MKH']->LocationID,
            'SegmentOrder' => 1,
            'Direction' => 'OUTBOUND',
        ]);

        BookingPassenger::create(['BookingID' => $resLand->BookingID, 'PassengerID' => $pax1->PassengerID, 'PassengerType' => 'ADT']);
        BookingPassenger::create(['BookingID' => $resLand->BookingID, 'PassengerID' => $pax2->PassengerID, 'PassengerType' => 'CHD', 'SpecialRequests' => 'مقعد عائلي أمامي']);

        Ticket::create([
            'TicketNumber' => 'TK-100942',
            'BookingID' => $resLand->BookingID,
            'PassengerID' => $pax1->PassengerID,
            'SegmentID' => $segLand->SegmentID,
            'SeatInvID' => $seatA1->SeatInvID,
            'FareClassID' => $fcBrkVip->FareClassID,
            'IssuedByUserID' => $userAccounts['booking1']->UserID,
            'IssuingAgencyID' => $sanaaBranch->AgencyID,
            'BaseFare' => 40000.00,
            'TaxesAndFees' => 2000.00,
            'TotalPrice' => 42000.00,
            'Currency' => 'YER',
            'BaggageAllowanceKg' => 30,
            'TicketStatus' => 'ISSUED',
            'IssuedAt' => now()->subHours(4),
        ]);

        Ticket::create([
            'TicketNumber' => 'TK-100943',
            'BookingID' => $resLand->BookingID,
            'PassengerID' => $pax2->PassengerID,
            'SegmentID' => $segLand->SegmentID,
            'SeatInvID' => $seatA2->SeatInvID,
            'FareClassID' => $fcBrkVip->FareClassID,
            'IssuedByUserID' => $userAccounts['booking1']->UserID,
            'IssuingAgencyID' => $sanaaBranch->AgencyID,
            'BaseFare' => 40000.00,
            'TaxesAndFees' => 2000.00,
            'TotalPrice' => 42000.00,
            'Currency' => 'YER',
            'BaggageAllowanceKg' => 30,
            'TicketStatus' => 'ISSUED',
            'IssuedAt' => now()->subHours(4),
        ]);

        // Air Reservation (PNR: ABC123)
        $resAir = Reservation::create([
            'BookingRef_PNR' => 'ABC123',
            'CustomerID' => $cust2->CustomerID,
            'AgencyID' => $sanaaAirAgency->AgencyID,
            'CreatedByUserID' => $userAccounts['ticketing1']->UserID,
            'BookingMode' => 'AIR',
            'TripType' => 'ONE_WAY',
            'BookingDate' => now()->subHours(3),
            'TicketingTimeLimit' => now()->addHours(12),
            'BookingStatus' => 'TICKETED',
            'TotalAmount' => 400.00,
            'Currency' => 'USD',
        ]);

        $segAir = ReservationSegment::create([
            'BookingID' => $resAir->BookingID,
            'TripID' => $tripIy301->TripID,
            'FareClassID' => $fcIyEco->FareClassID,
            'BoardingLocationID' => $locs['SAH']->LocationID,
            'DropoffLocationID' => $locs['CAI']->LocationID,
            'SegmentOrder' => 1,
            'Direction' => 'OUTBOUND',
        ]);

        BookingPassenger::create(['BookingID' => $resAir->BookingID, 'PassengerID' => $pax1->PassengerID, 'PassengerType' => 'ADT']);

        Ticket::create([
            'TicketNumber' => '099-2401188421',
            'BookingID' => $resAir->BookingID,
            'PassengerID' => $pax1->PassengerID,
            'SegmentID' => $segAir->SegmentID,
            'SeatInvID' => $airSeat1->SeatInvID,
            'FareClassID' => $fcIyEco->FareClassID,
            'IssuedByUserID' => $userAccounts['ticketing1']->UserID,
            'IssuingAgencyID' => $sanaaAirAgency->AgencyID,
            'BaseFare' => 350.00,
            'TaxesAndFees' => 50.00,
            'TotalPrice' => 400.00,
            'Currency' => 'USD',
            'BaggageAllowanceKg' => 30,
            'TicketStatus' => 'ISSUED',
            'IssuedAt' => now()->subHours(2),
        ]);

        // 13. Invoices & Payments (Multi-payment + Payer separation)
        $invLand = Invoice::create([
            'InvoiceNo' => 'INV-2026-0001',
            'BookingID' => $resLand->BookingID,
            'CustomerID' => $cust1->CustomerID,
            'AgencyID' => $sanaaBranch->AgencyID,
            'IssuedByUserID' => $userAccounts['acc1']->UserID,
            'IssueDate' => now()->subHours(4),
            'SubTotal' => 80000.00,
            'TaxesTotal' => 4000.00,
            'DiscountAmount' => 0.00,
            'NetTotal' => 84000.00,
            'PaidAmount' => 84000.00,
            'RemainingAmount' => 0.00,
            'Currency' => 'YER',
            'InvoiceType' => 'RECEIPT',
            'Status' => 'PAID',
        ]);

        Payment::create([
            'BookingID' => $resLand->BookingID,
            'InvoiceID' => $invLand->InvoiceID,
            'PayerName' => 'محمد علي الحداد (مقيم بالسعودية)',
            'ReceivedByUserID' => $userAccounts['booking1']->UserID,
            'VerifiedByUserID' => $userAccounts['acc1']->UserID,
            'PaymentDate' => now()->subHours(4),
            'Amount' => 50000.00,
            'Currency' => 'YER',
            'PaymentMethod' => 'EXCHANGE_TRANSFER',
            'ReferenceNo' => 'KRM-992011',
            'VerificationStatus' => 'VERIFIED',
        ]);

        Payment::create([
            'BookingID' => $resLand->BookingID,
            'InvoiceID' => $invLand->InvoiceID,
            'PayerName' => 'أحمد محمد علي الحداد',
            'ReceivedByUserID' => $userAccounts['acc1']->UserID,
            'VerifiedByUserID' => $userAccounts['acc1']->UserID,
            'PaymentDate' => now()->subHours(3),
            'Amount' => 34000.00,
            'Currency' => 'YER',
            'PaymentMethod' => 'CASH',
            'ReferenceNo' => 'CASH-102',
            'VerificationStatus' => 'VERIFIED',
        ]);

        $invAir = Invoice::create([
            'InvoiceNo' => 'INV-2026-0002',
            'BookingID' => $resAir->BookingID,
            'CustomerID' => $cust2->CustomerID,
            'AgencyID' => $sanaaAirAgency->AgencyID,
            'IssuedByUserID' => $userAccounts['ticketing1']->UserID,
            'IssueDate' => now()->subHours(2),
            'SubTotal' => 350.00,
            'TaxesTotal' => 50.00,
            'DiscountAmount' => 0.00,
            'NetTotal' => 400.00,
            'PaidAmount' => 400.00,
            'RemainingAmount' => 0.00,
            'Currency' => 'USD',
            'InvoiceType' => 'TAX_INVOICE',
            'Status' => 'PAID',
        ]);

        Payment::create([
            'BookingID' => $resAir->BookingID,
            'InvoiceID' => $invAir->InvoiceID,
            'PayerName' => 'سعيد عبدالله السقاف',
            'ReceivedByUserID' => $userAccounts['ticketing1']->UserID,
            'VerifiedByUserID' => $userAccounts['acc1']->UserID,
            'PaymentDate' => now()->subHours(2),
            'Amount' => 400.00,
            'Currency' => 'USD',
            'PaymentMethod' => 'AGENT_CREDIT',
            'ReferenceNo' => 'CR-IY-881',
            'VerificationStatus' => 'VERIFIED',
        ]);

        // 14. Manifest, Cargo, Settlement, Waitlist, History, Notifications, AuditLog
        TripManifest::create([
            'TripID' => $tripBrk104->TripID,
            'GeneratedByUserID' => $userAccounts['ops1']->UserID,
            'ManifestNo' => 'MNF-BRK-104-01',
            'BorderCrossingName' => 'منفذ الوديعة البري',
            'GeneratedAt' => now()->subHour(),
            'TotalPassengers' => 2,
            'TotalBaggageKg' => 60.00,
            'ManifestStatus' => 'DRAFT',
        ]);

        $cargo1 = CargoLuggage::create([
            'WaybillNo' => 'WB-BRK-5001',
            'TripID' => $tripBrk104->TripID,
            'BookingID' => $resLand->BookingID,
            'SenderCustomerID' => $cust1->CustomerID,
            'ReceiverName' => 'عبدالرحمن الحداد',
            'ReceiverPhone' => '0551234999',
            'OriginLocationID' => $locs['BRK-SAH']->LocationID,
            'DestLocationID' => $locs['BRK-MKH']->LocationID,
            'HandledByUserID' => $userAccounts['cargo1']->UserID,
            'WeightKg' => 24.50,
            'PiecesCount' => 2,
            'CargoFee' => 12000.00,
            'Currency' => 'YER',
            'CargoStatus' => 'LOADED',
        ]);

        Invoice::create([
            'InvoiceNo' => 'INV-CRG-2026-0001',
            'CargoID' => $cargo1->CargoID,
            'CustomerID' => $cust1->CustomerID,
            'AgencyID' => $sanaaBranch->AgencyID,
            'IssuedByUserID' => $userAccounts['cargo1']->UserID,
            'IssueDate' => now()->subHour(),
            'SubTotal' => 12000.00,
            'TaxesTotal' => 0.00,
            'DiscountAmount' => 0.00,
            'NetTotal' => 12000.00,
            'PaidAmount' => 12000.00,
            'RemainingAmount' => 0.00,
            'Currency' => 'YER',
            'InvoiceType' => 'CARGO_BILL',
            'Status' => 'PAID',
        ]);

        AgencySettlement::create([
            'AgencyID' => $sanaaAirAgency->AgencyID,
            'CarrierID' => $iy->CarrierID,
            'ApprovedByUserID' => $userAccounts['acc1']->UserID,
            'PeriodStart' => now()->startOfMonth()->toDateString(),
            'PeriodEnd' => now()->endOfMonth()->toDateString(),
            'GrossSales' => 400.00,
            'CarrierPayable' => 380.00,
            'AgencyCommission' => 20.00,
            'RefundsDeducted' => 0.00,
            'NetSettlementAmount' => 380.00,
            'Currency' => 'USD',
            'SettlementStatus' => 'OPEN',
        ]);

        WaitingList::create([
            'TripID' => $tripBrk104->TripID,
            'CustomerID' => $cust2->CustomerID,
            'AgencyID' => $riyadhAgency->AgencyID,
            'RequestedSeats' => 2,
            'PriorityRank' => 1,
            'Status' => 'WAITING',
            'CreatedAt' => now()->subMinutes(40),
        ]);

        BookingHistory::create([
            'BookingID' => $resLand->BookingID,
            'ChangedByUserID' => $userAccounts['booking1']->UserID,
            'ChangeType' => 'CREATE',
            'NewSnapshotJSON' => ['BookingRef_PNR' => 'BRK-8841', 'Status' => 'TICKETED'],
            'ChangedAt' => now()->subHours(5),
            'Reason' => 'إنشاء حجز بري VIP مع إصدار التذاكر',
        ]);

        Notification::create([
            'BookingID' => $resLand->BookingID,
            'TripID' => $tripBrk104->TripID,
            'CustomerID' => $cust1->CustomerID,
            'Channel' => 'WHATSAPP',
            'EventType' => 'E_TICKET',
            'MessageBody' => 'عزيزي أحمد الحداد، تم تأكيد حجزك رقم BRK-8841 على رحلة البركة BRK-104. موعد الحضور 04:00 عصراً.',
            'SentAt' => now()->subHours(4),
            'DeliveryStatus' => 'SENT',
        ]);

        AuditLog::create([
            'UserID' => $userAccounts['booking1']->UserID,
            'AgencyID' => $sanaaBranch->AgencyID,
            'EntityName' => 'Reservations',
            'RecordID' => $resLand->BookingID,
            'Action' => 'ISSUE',
            'NewJSON' => ['BookingRef_PNR' => 'BRK-8841', 'Tickets' => ['TK-100942', 'TK-100943']],
            'Timestamp' => now()->subHours(4),
        ]);
    }
}
