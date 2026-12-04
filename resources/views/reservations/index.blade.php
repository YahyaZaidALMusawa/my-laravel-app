@extends('layouts.app')

@section('title', 'إدارة الحجوزات الموحدة')
@section('header', 'إدارة الحجوزات الموحدة وقائمة الانتظار (Land + Air PNR)')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-5">
    <form method="GET" action="{{ route('reservations.index') }}" class="flex flex-wrap gap-2 text-xs">
        <input type="text" name="search" value="{{ $search }}" placeholder="بحث برقم PNR أو اسم/هاتف العميل..." class="rounded-lg border border-slate-300 px-3 py-2 w-60">
        <select name="mode" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">كل الوسائل</option>
            <option value="LAND" @selected($mode === 'LAND')>بري (البركة)</option>
            <option value="AIR" @selected($mode === 'AIR')>جوي (اليمنية)</option>
        </select>
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">كل الحالات</option>
            @foreach(['PENDING','ON_HOLD','CONFIRMED','TICKETED','CHECKED_IN','BOARDED','NO_SHOW','CANCELLED'] as $st)
                <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white font-bold">تصفية</button>
    </form>

    <div class="flex gap-2 text-xs">
        <form method="POST" action="{{ route('reservations.releaseExpired') }}">
            @csrf
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold">
                تحرير الحجوزات منتهية المهلة (TTL)
            </button>
        </form>
        <a href="{{ route('reservations.create') }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">+ حجز موحد جديد</a>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto mb-6">
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-slate-900 text-white">
                <th class="p-3 text-right">المرجع / PNR</th>
                <th class="p-3 text-right">العميل</th>
                <th class="p-3 text-right">الفرع / الوكيل</th>
                <th class="p-3 text-center">الوضع</th>
                <th class="p-3 text-right">الرحلة والمقاطع</th>
                <th class="p-3 text-center">الركاب</th>
                <th class="p-3 text-center">الإجمالي</th>
                <th class="p-3 text-center">الحالة</th>
                <th class="p-3 text-center">إدارة</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($reservations as $res)
            <tr class="hover:bg-slate-50">
                <td class="p-3 font-mono font-black text-blue-700">{{ $res->BookingRef_PNR }}</td>
                <td class="p-3">
                    <div class="font-bold">{{ $res->customer?->FullName }}</div>
                    <div class="text-[11px] font-mono text-slate-500">{{ $res->customer?->PhoneNumber }}</div>
                </td>
                <td class="p-3">{{ $res->agency?->Name }}</td>
                <td class="p-3 text-center">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $res->BookingMode === 'AIR' ? 'bg-blue-100 text-blue-800' : 'bg-teal-100 text-teal-800' }}">
                        {{ $res->BookingMode }}
                    </span>
                </td>
                <td class="p-3">
                    @foreach($res->segments as $seg)
                        <div>{{ $seg->trip->TripOrFlightNo }}: {{ $seg->trip->route->origin->City }} ← {{ $seg->trip->route->destination->City }}</div>
                    @endforeach
                </td>
                <td class="p-3 text-center font-bold">{{ $res->passengers->count() }}</td>
                <td class="p-3 text-center font-mono font-bold">{{ number_format($res->TotalAmount, 2) }} {{ $res->Currency }}</td>
                <td class="p-3 text-center">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800">{{ $res->BookingStatus }}</span>
                </td>
                <td class="p-3 text-center">
                    <a href="{{ route('reservations.show', $res->BookingID) }}" class="px-3 py-1 rounded bg-slate-800 text-white font-semibold hover:bg-slate-700">التفاصيل</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<!-- Waiting List -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-extrabold mb-3">قائمة الانتظار للرحلات الممتلئة (Waiting List)</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="bg-amber-50 text-amber-900 border-b border-amber-200">
                    <th class="p-2.5 text-center">الأولوية</th>
                    <th class="p-2.5 text-right">الرحلة</th>
                    <th class="p-2.5 text-right">العميل</th>
                    <th class="p-2.5 text-center">الهاتف</th>
                    <th class="p-2.5 text-center">المقاعد المطلوبة</th>
                    <th class="p-2.5 text-center">الحالة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($waitingList as $wl)
                <tr>
                    <td class="p-2.5 text-center font-bold">#{{ $wl->PriorityRank }}</td>
                    <td class="p-2.5 font-mono">{{ $wl->trip?->TripOrFlightNo }} ({{ $wl->trip?->route?->origin?->City }} ← {{ $wl->trip?->route?->destination?->City }})</td>
                    <td class="p-2.5 font-bold">{{ $wl->customer?->FullName }}</td>
                    <td class="p-2.5 text-center font-mono">{{ $wl->customer?->PhoneNumber }}</td>
                    <td class="p-2.5 text-center font-bold">{{ $wl->RequestedSeats }}</td>
                    <td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">{{ $wl->Status }}</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
