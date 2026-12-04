@extends('layouts.app')

@section('title', "تذكرة {$ticket->TicketNumber}")
@section('header', "إيصال التذكرة الرسمية: {$ticket->TicketNumber}")

@section('content')
@php
    $isAir = $ticket->segment?->trip?->carrier?->TransportMode === 'AIR';
    $trip = $ticket->segment?->trip;
@endphp

<div class="max-w-3xl space-y-6">
    <!-- Printable Ticket Card -->
    <div class="bg-white rounded-2xl border-2 {{ $isAir ? 'border-blue-600' : 'border-teal-600' }} shadow-lg overflow-hidden">
        <div class="{{ $isAir ? 'bg-gradient-to-l from-blue-800 to-blue-600' : 'bg-gradient-to-l from-teal-800 to-teal-600' }} text-white p-5 flex justify-between items-center">
            <div>
                <div class="text-lg font-extrabold">{{ $isAir ? 'تذكرة سفر إلكترونية (ELECTRONIC TICKET)' : 'تذكرة سفر برية (VIP BUS TICKET)' }}</div>
                <div class="text-xs opacity-90">{{ $trip?->carrier?->Name }}</div>
            </div>
            <div class="text-left">
                <div class="text-[11px] opacity-80">المرجع / PNR</div>
                <div class="font-mono text-lg font-black bg-white/20 px-3 py-1 rounded-lg">{{ $ticket->reservation?->BookingRef_PNR }}</div>
            </div>
        </div>

        <div class="p-6 grid grid-cols-2 md:grid-cols-3 gap-4 text-xs">
            <div><span class="text-slate-500 block">اسم المسافر</span><strong class="text-sm">{{ $ticket->passenger?->FullName }}</strong></div>
            <div><span class="text-slate-500 block">رقم التذكرة المستقل</span><strong class="font-mono text-sm text-purple-700">{{ $ticket->TicketNumber }}</strong></div>
            <div><span class="text-slate-500 block">حالة التذكرة</span><strong class="text-emerald-700">{{ $ticket->TicketStatus }}</strong></div>

            <div><span class="text-slate-500 block">رقم الرحلة</span><strong class="font-mono">{{ $trip?->TripOrFlightNo }}</strong></div>
            <div><span class="text-slate-500 block">المسار</span><strong>{{ $trip?->route?->origin?->City }} ← {{ $trip?->route?->destination?->City }}</strong></div>
            <div><span class="text-slate-500 block">الفئة / المقعد</span><strong>{{ $ticket->fareClass?->CabinOrBusClass }} | {{ $ticket->seat?->SeatNumber ?? 'مخصص بالبوابة' }}</strong></div>

            <div><span class="text-slate-500 block">تاريخ الرحلة</span><strong class="font-mono">{{ $trip?->TripDate?->format('Y-m-d') }}</strong></div>
            <div><span class="text-slate-500 block">موعد الحضور</span><strong class="font-mono">{{ $trip?->AttendanceTime ?? '-' }}</strong></div>
            <div><span class="text-slate-500 block">موعد الانطلاق</span><strong class="font-mono">{{ $trip?->DepartureDateTime?->format('H:i') }}</strong></div>
        </div>

        <div class="bg-slate-50 border-t border-dashed border-slate-300 px-6 py-3 flex flex-wrap justify-between text-xs text-slate-700">
            <span>الجواز (فك التشفير المصرح): <strong class="font-mono">{{ $ticket->passenger?->PassportNumberEncrypted }}</strong></span>
            <span>وزن الأمتعة المسموح: <strong>{{ $ticket->BaggageAllowanceKg }} كجم</strong></span>
            <span>السعر الإجمالي: <strong class="font-mono">{{ number_format($ticket->TotalPrice, 2) }} {{ $ticket->Currency }}</strong></span>
        </div>
    </div>

    <div class="no-print flex gap-3">
        <button onclick="window.print()" class="px-5 py-2.5 rounded-lg bg-slate-900 text-white font-bold text-xs">طباعة التذكرة</button>
    </div>

    <!-- Reissue Form -->
    @if(in_array($ticket->TicketStatus, ['ISSUED', 'REISSUED']))
    <div class="no-print bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-extrabold mb-3">إعادة إصدار التذكرة (Reissue / تغيير الموعد)</h3>
        <form method="POST" action="{{ route('tickets.reissue', $ticket->TicketID) }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            @csrf
            <select name="new_trip_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                @foreach($trips as $tr)
                    <option value="{{ $tr->TripID }}">{{ $tr->TripOrFlightNo }} ({{ $tr->TripDate->format('Y-m-d') }})</option>
                @endforeach
            </select>
            <select name="new_fare_class_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                @foreach($trips as $tr)
                    @foreach($tr->fareClasses as $fc)
                        <option value="{{ $fc->FareClassID }}">{{ $tr->TripOrFlightNo }} — {{ $fc->CabinOrBusClass }} ({{ $fc->BasePrice }} {{ $fc->Currency }})</option>
                    @endforeach
                @endforeach
            </select>
            <input type="text" name="reason" required placeholder="سبب إعادة الإصدار" class="rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="md:col-span-3 py-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold">تنفيذ إعادة الإصدار وحساب فرق السعر</button>
        </form>
    </div>
    @endif
</div>
@endsection
