@extends('layouts.app')

@section('title', "تفاصيل الرحلة {$trip->TripOrFlightNo}")
@section('header', "الرحلة {$trip->TripOrFlightNo} — خريطة المقاعد ومحطات التوقف")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Trip Info & Emergency Status -->
    <div class="space-y-5">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-sm space-y-2.5">
            <div class="flex justify-between items-center border-b pb-3">
                <span class="font-mono text-lg font-black text-slate-900">{{ $trip->TripOrFlightNo }}</span>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">{{ $trip->TripStatus }}</span>
            </div>
            <div><strong>الناقل:</strong> {{ $trip->carrier->Name }}</div>
            <div><strong>المسار:</strong> {{ $trip->route->origin->Name }} ← {{ $trip->route->destination->Name }}</div>
            <div><strong>الحافلة / الطائرة:</strong> {{ $trip->vehicle->ModelOrClass }} ({{ $trip->vehicle->PlateOrTailNo }})</div>
            <div><strong>السائق / الكابتن:</strong> {{ $trip->primaryCrew?->FullName ?? 'غير محدد' }}</div>
            <div><strong>موعد الحضور:</strong> {{ $trip->AttendanceTime ?? '-' }} (انتظار {{ $trip->WaitDurationMins }} دقيقة)</div>
            <div><strong>الانطلاق:</strong> {{ $trip->DepartureDateTime->format('Y-m-d H:i') }}</div>
            <div><strong>المقاعد المتاحة:</strong> <span class="font-bold text-emerald-600">{{ $trip->AvailableSeats }}</span></div>
            <div class="pt-3 flex gap-2">
                <a href="{{ route('reservations.create', ['trip_id' => $trip->TripID]) }}" class="flex-1 text-center py-2 rounded-lg bg-blue-600 text-white font-bold text-xs hover:bg-blue-700">إنشاء حجز على هذه الرحلة</a>
            </div>
        </div>

        <!-- Route Stops -->
        @if($trip->route->stops->count() > 0)
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-extrabold mb-3">نقاط التوقف والعبور (Route Stops)</h3>
            <div class="space-y-2 text-xs">
                @foreach($trip->route->stops as $stop)
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-200">
                    <div>
                        <span class="font-bold">{{ $stop->StopOrder }}. {{ $stop->location->Name }}</span>
                        <span class="text-slate-400 mr-1">({{ $stop->StopType }})</span>
                    </div>
                    <span class="font-mono text-slate-600">+{{ $stop->OffsetMins }}m</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Emergency Status Update -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-extrabold mb-3">تحديث حالة الرحلة (إشعار الركاب تلقائياً)</h3>
            <form method="POST" action="{{ route('trips.status', $trip->TripID) }}" class="space-y-3 text-xs">
                @csrf
                <select name="trip_status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach(['SCHEDULED','DELAYED','BOARDING','DEPARTED','COMPLETED','CANCELLED'] as $st)
                        <option value="{{ $st }}" @selected($trip->TripStatus === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <input type="text" name="reason" required placeholder="سبب التحديث (يُرسل للركاب بالواتساب)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="w-full py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold">تحديث الحالة وإشعار الركاب</button>
            </form>
        </div>
    </div>

    <!-- Interactive Visual Seat Map -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap justify-between items-center mb-4 pb-3 border-b">
            <h2 class="text-sm font-extrabold">خريطة المقاعد اللحظية (Seat Inventory)</h2>
            <div class="flex gap-3 text-xs">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-400"></span> متاح</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-100 border border-amber-400"></span> مقفل مؤقتاً</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-100 border border-rose-400"></span> محجوز</span>
            </div>
        </div>

        <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 gap-2.5">
            @foreach($seats as $seat)
                @php
                    $cls = match($seat->SeatStatus) {
                        'AVAILABLE' => 'bg-emerald-50 border-emerald-300 text-emerald-800',
                        'HELD' => 'bg-amber-50 border-amber-300 text-amber-800',
                        'BOOKED' => 'bg-rose-100 border-rose-300 text-rose-800',
                        default => 'bg-slate-200 border-slate-300 text-slate-600',
                    };
                @endphp
                <div class="p-2.5 rounded-lg border text-center {{ $cls }}">
                    <div class="font-mono font-black text-sm">{{ $seat->SeatNumber }}</div>
                    <div class="text-[10px]">{{ $seat->SeatType }}</div>
                    <div class="text-[10px] font-bold">{{ $seat->SeatStatus }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
