<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("DROP VIEW IF EXISTS vw_trip_occupancy_summary");
        DB::statement("
            CREATE VIEW vw_trip_occupancy_summary AS
            SELECT
                st.TripID,
                st.TripOrFlightNo,
                st.TripDate,
                st.TripStatus,
                c.CarrierCode,
                c.Name AS CarrierName,
                c.TransportMode,
                orig.City AS OriginCity,
                dest.City AS DestCity,
                vf.ModelOrClass,
                vf.TotalCapacity,
                st.AvailableSeats,
                (vf.TotalCapacity - st.AvailableSeats) AS BookedSeats,
                CASE WHEN vf.TotalCapacity > 0
                     THEN ROUND(((vf.TotalCapacity - st.AvailableSeats) * 100.0) / vf.TotalCapacity, 2)
                     ELSE 0 END AS OccupancyPct
            FROM scheduled_trips st
            JOIN carriers c ON c.CarrierID = st.CarrierID
            JOIN routes r ON r.RouteID = st.RouteID
            JOIN locations orig ON orig.LocationID = r.OriginLocationID
            JOIN locations dest ON dest.LocationID = r.DestLocationID
            JOIN vehicles_fleet vf ON vf.VehicleID = st.VehicleID
        ");

        DB::statement("DROP VIEW IF EXISTS vw_agency_sales_summary");
        DB::statement("
            CREATE VIEW vw_agency_sales_summary AS
            SELECT
                ba.AgencyID,
                ba.Name AS AgencyName,
                ba.Type AS AgencyType,
                ba.City,
                ba.Country,
                inv.Currency,
                COUNT(DISTINCT inv.InvoiceID) AS TotalInvoices,
                COALESCE(SUM(inv.NetTotal), 0) AS GrossBilled,
                COALESCE(SUM(inv.PaidAmount), 0) AS TotalCollected,
                COALESCE(SUM(inv.RemainingAmount), 0) AS TotalReceivable
            FROM branches_agencies ba
            LEFT JOIN invoices inv ON inv.AgencyID = ba.AgencyID AND inv.Status != 'CANCELLED'
            GROUP BY ba.AgencyID, ba.Name, ba.Type, ba.City, ba.Country, inv.Currency
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS vw_agency_sales_summary");
        DB::statement("DROP VIEW IF EXISTS vw_trip_occupancy_summary");
    }
};
