@extends('layouts.app')

@section('title', 'التذاكر المصدرة')
@section('header', 'إدارة التذاكر البرية والإلكترونية المستقلة (TK / E-Ticket)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-5 shadow-sm">
    <form method="GET" action="{{ route('tickets.index') }}" class="flex flex-wrap gap-2 text-xs">
        <input type="text" name="search" value="{{ $search }}" placeholder="بحث برقم التذكرة أو PNR أو اسم المسافر..." class="flex-1 min-w-52 rounded-lg border border-slate-300 px-3 py-2">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">كل الحالات</option>
            @foreach(['ISSUED','REISSUED','CHECKED_IN','USED','VOID','CANCELLED','REFUNDED'] as $st)
                <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white font-bold">بحث</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-slate-900 text-white">
                <th class="p-3 text-right">رقم التذكرة</th>
                <th class="p-3 text-right">مرجع الحجز</th>
                <th class="p-3 text-right">المسافر</th>
                <th class="p-3 text-right">الرحلة والمسار</th>
                <th class="p-3 text-center">المقعد</th>
                <th class="p-3 text-center">الإجمالي</th>
                <th class="p-3 text-center">الحالة</th>
                <th class="p-3 text-center">عرض / طباعة</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($tickets as $t)
            <tr class="hover:bg-slate-50">
                <td class="p-3 font-mono font-black text-purple-700">{{ $t->TicketNumber }}</td>
                <td class="p-3 font-mono font-bold">{{ $t->reservation?->BookingRef_PNR }}</td>
                <td class="p-3 font-bold">{{ $t->passenger?->FullName }}</td>
                <td class="p-3">{{ $t->segment?->trip?->TripOrFlightNo }} — {{ $t->segment?->trip?->route?->origin?->City }} ← {{ $t->segment?->trip?->route?->destination?->City }}</td>
                <td class="p-3 text-center font-mono">{{ $t->seat?->SeatNumber ?? '-' }}</td>
                <td class="p-3 text-center font-mono font-bold">{{ number_format($t->TotalPrice, 2) }} {{ $t->Currency }}</td>
                <td class="p-3 text-center font-bold">{{ $t->TicketStatus }}</td>
                <td class="p-3 text-center">
                    <a href="{{ route('tickets.show', $t->TicketID) }}" class="px-3 py-1 rounded bg-purple-600 text-white font-semibold hover:bg-purple-700">عرض التذكرة</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
