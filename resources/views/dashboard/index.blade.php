@extends('layouts.app')

@section('title', 'لوحة التحكم والتقارير | النظام الموحد')
@section('header', 'لوحة التحكم التنفيذية والتقارير الذكية (BI Dashboard)')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-semibold">إجمالي الحجوزات الموحدة</div>
        <div class="text-2xl font-black text-slate-900 mt-1">{{ $summary['total_bookings'] }}</div>
        <div class="text-xs text-blue-600 mt-1">بري + طيران HITIT</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-semibold">متوسط نسبة إشغال المقاعد</div>
        <div class="text-2xl font-black text-teal-600 mt-1">{{ $summary['avg_occupancy_pct'] }}%</div>
        <div class="text-xs text-slate-500 mt-1">عبر الرحلات النشطة</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-semibold">معدل الإلغاء / التخلف (No-Show)</div>
        <div class="text-2xl font-black text-rose-600 mt-1">{{ $summary['cancel_rate'] }}% / {{ $summary['no_show_rate'] }}%</div>
        <div class="text-xs text-slate-500 mt-1">مؤشر الالتزام والانتظار</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-semibold">طلبات قائمة الانتظار</div>
        <div class="text-2xl font-black text-amber-600 mt-1">{{ $summary['waiting_list_count'] }}</div>
        <div class="text-xs text-slate-500 mt-1">بانتظار توفر مقاعد</div>
    </div>
</div>

<!-- Currency Financials -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-800 mb-3">الملخص المالي حسب العملة</h2>
        <div class="space-y-3">
            @forelse($summary['currency_financials'] as $cf)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="flex justify-between items-center mb-1">
                        <span class="font-bold text-slate-900 font-mono">{{ $cf->Currency }}</span>
                        <span class="text-xs text-slate-500">{{ $cf->InvoiceCount }} فاتورة</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div><span class="text-slate-500 block">إجمالي الفوترة</span><strong>{{ number_format($cf->TotalBilled, 2) }}</strong></div>
                        <div><span class="text-slate-500 block">المحصل</span><strong class="text-emerald-600">{{ number_format($cf->TotalPaid, 2) }}</strong></div>
                        <div><span class="text-slate-500 block">المتبقي</span><strong class="text-rose-600">{{ number_format($cf->TotalRemaining, 2) }}</strong></div>
                    </div>
                </div>
            @empty
                <div class="text-xs text-slate-400">لا توجد بيانات مالية بعد.</div>
            @endforelse
        </div>
    </div>

    <!-- Top Routes -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-800 mb-3">أكثر الخطوط والوجهات طلباً</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="py-2 text-right">المسار</th>
                        <th class="py-2 text-center">النوع</th>
                        <th class="py-2 text-center">الحجوزات</th>
                        <th class="py-2 text-center">التذاكر</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($summary['top_routes'] as $route)
                    <tr>
                        <td class="py-2 font-semibold">{{ $route->OriginCity }} ← {{ $route->DestCity }}</td>
                        <td class="py-2 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $route->TransportMode === 'AIR' ? 'bg-blue-100 text-blue-700' : 'bg-teal-100 text-teal-700' }}">
                                {{ $route->TransportMode === 'AIR' ? 'طيران' : 'بري' }}
                            </span>
                        </td>
                        <td class="py-2 text-center font-bold">{{ $route->TotalBookings }}</td>
                        <td class="py-2 text-center font-bold text-blue-600">{{ $route->TotalTickets }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Employee Performance -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-800 mb-3">أداء الموظفين والوكلاء</h2>
        <div class="space-y-2 text-xs">
            @foreach($summary['employee_performance'] as $emp)
                <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <div>
                        <div class="font-bold text-slate-800">{{ $emp->FullName }}</div>
                        <div class="text-[11px] text-slate-500">{{ $emp->AgencyName }}</div>
                    </div>
                    <div class="text-left">
                        <div class="font-bold text-blue-700">{{ $emp->BookingsCreated }} حجز</div>
                        <div class="text-[11px] text-emerald-700">{{ $emp->TicketsIssued }} تذكرة</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Trip Occupancy & Notifications -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex justify-between items-center mb-3">
            <h2 class="text-sm font-extrabold text-slate-800">نسبة إشغال الرحلات المجدولة (SQLite View)</h2>
            <a href="{{ route('trips.index') }}" class="text-xs text-blue-600 font-bold hover:underline">عرض جميع الرحلات ←</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
                        <th class="p-2.5 text-right">الرحلة</th>
                        <th class="p-2.5 text-right">الناقل</th>
                        <th class="p-2.5 text-right">المسار</th>
                        <th class="p-2.5 text-center">التاريخ</th>
                        <th class="p-2.5 text-center">المتاح / السعة</th>
                        <th class="p-2.5 text-center">الإشغال</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($summary['occupancy_summary'] as $occ)
                    <tr>
                        <td class="p-2.5 font-mono font-bold text-slate-900">
                            <a href="{{ route('trips.show', $occ->TripID) }}" class="text-blue-600 hover:underline">{{ $occ->TripOrFlightNo }}</a>
                        </td>
                        <td class="p-2.5">{{ $occ->CarrierName }}</td>
                        <td class="p-2.5">{{ $occ->OriginCity }} ← {{ $occ->DestCity }}</td>
                        <td class="p-2.5 text-center font-mono">{{ $occ->TripDate }}</td>
                        <td class="p-2.5 text-center">{{ $occ->AvailableSeats }} / {{ $occ->TotalCapacity }}</td>
                        <td class="p-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 font-bold">{{ $occ->OccupancyPct }}%</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-800 mb-3">أحدث الإشعارات الآلية (WhatsApp / SMS)</h2>
        <div class="space-y-2.5 text-xs">
            @forelse($notifications as $notif)
                <div class="p-3 rounded-lg bg-emerald-50/70 border border-emerald-200">
                    <div class="flex justify-between font-bold text-emerald-900 mb-1">
                        <span>{{ $notif->customer?->FullName }}</span>
                        <span class="font-mono text-[10px]">{{ $notif->Channel }}</span>
                    </div>
                    <p class="text-slate-700 leading-relaxed">{{ $notif->MessageBody }}</p>
                </div>
            @empty
                <div class="text-xs text-slate-400">لا توجد إشعارات مرسلة.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
