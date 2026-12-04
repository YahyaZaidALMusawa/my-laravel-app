<?php

namespace BLL\Services;

use DAL\Repositories\Contracts\FinancialNotificationRepositoryInterface;
use DAL\Repositories\Contracts\NetworkFleetRepositoryInterface;
use DAL\Repositories\Contracts\ReservationRepositoryInterface;
use Illuminate\Support\Collection;

class ReportingAnalyticsService
{
    public function __construct(
        private readonly FinancialNotificationRepositoryInterface $finRepo,
        private readonly NetworkFleetRepositoryInterface $netRepo,
        private readonly ReservationRepositoryInterface $resRepo
    ) {
    }

    public function getDashboardSummary(): array
    {
        $occupancy = $this->netRepo->getOccupancySummary();
        $currencyFinancials = $this->finRepo->getFinancialSummaryByCurrency();
        $bookingCounts = $this->finRepo->getBookingStatusCounts();
        $agencySales = $this->finRepo->getAgencySalesSummaryView();
        $topRoutes = $this->finRepo->getTopRoutesReport();
        $employeePerf = $this->finRepo->getEmployeePerformanceReport();

        $totalBookings = $bookingCounts->sum('Total');
        $noShows = $bookingCounts->firstWhere('BookingStatus', 'NO_SHOW')->Total ?? 0;
        $cancelled = $bookingCounts->firstWhere('BookingStatus', 'CANCELLED')->Total ?? 0;

        return [
            'occupancy_summary' => $occupancy,
            'avg_occupancy_pct' => $occupancy->count() > 0 ? round($occupancy->avg('OccupancyPct'), 1) : 0,
            'currency_financials' => $currencyFinancials,
            'booking_counts' => $bookingCounts,
            'total_bookings' => $totalBookings,
            'no_show_rate' => $totalBookings > 0 ? round(($noShows * 100) / $totalBookings, 1) : 0,
            'cancel_rate' => $totalBookings > 0 ? round(($cancelled * 100) / $totalBookings, 1) : 0,
            'agency_sales' => $agencySales,
            'top_routes' => $topRoutes,
            'employee_performance' => $employeePerf,
            'waiting_list_count' => $this->resRepo->getWaitingListByTrip()->where('Status', 'WAITING')->count(),
        ];
    }

    public function getNotifications(int $limit = 100): Collection
    {
        return $this->finRepo->getAllNotifications($limit);
    }
}
