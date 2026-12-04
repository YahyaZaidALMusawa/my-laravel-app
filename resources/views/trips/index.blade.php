@extends('layouts.app')

@section('title', 'الرحلات المجدولة | النظام الموحد')
@section('header', 'إدارة الرحلات المجدولة (البركة البري + طيران اليمنية HITIT)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-5 shadow-sm">
    <form method="GET" action="{{ route('trips.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end text-xs">
        <div>
            <label class="block font-bold text-slate-700 mb-1">من محطة / مطار</label>
            <select name="origin_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">الكل</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->LocationID }}" @selected($originId == $loc->LocationID)>{{ $loc->City }} — {{ $loc->Name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">إلى محطة / مطار</label>
            <select name="dest_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">الكل</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->LocationID }}" @selected($destId == $loc->LocationID)>{{ $loc->City }} — {{ $loc->Name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">تاريخ الرحلة</label>
            <input type="date" name="trip_date" value="{{ $tripDate }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">الوسيلة</label>
            <select name="mode" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">بري + جوي</option>
                <option value="LAND" @selected($mode === 'LAND')>نقل بري (البركة)</option>
                <option value="AIR" @selected($mode === 'AIR')>طيران (اليمنية)</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 py-2 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">بحث</button>
            <a href="{{ route('trips.create') }}" class="py-2 px-3 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold">+ رحلة</a>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-slate-900 text-white">
                <th class="p-3 text-right">رقم الرحلة</th>
                <th class="p-3 text-right">الناقل</th>
                <th class="p-3 text-right">خط السير</th>
                <th class="p-3 text-right">الحافلة / الطائرة</th>
                <th class="p-3 text-center">الحضور / الانطلاق</th>
                <th class="p-3 text-center">المقاعد المتاحة</th>
                <th class="p-3 text-center">الأسعار والفئات</th>
                <th class="p-3 text-center">الحالة</th>
                <th class="p-3 text-center">إجراءات</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($trips as $trip)
            <tr class="hover:bg-slate-50">
                <td class="p-3 font-mono font-bold text-slate-900">{{ $trip->TripOrFlightNo }}</td>
                <td class="p-3">
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $trip->carrier->TransportMode === 'AIR' ? 'bg-blue-100 text-blue-800' : 'bg-teal-100 text-teal-800' }}">
                        {{ $trip->carrier->Name }}
                    </span>
                </td>
                <td class="p-3 font-semibold">{{ $trip->route->origin->City }} ← {{ $trip->route->destination->City }}</td>
                <td class="p-3">{{ $trip->vehicle->ModelOrClass }} <span class="text-slate-400 font-mono">({{ $trip->vehicle->FleetNumber }})</span></td>
                <td class="p-3 text-center font-mono">
                    <div>{{ $trip->TripDate->format('Y-m-d') }}</div>
                    <div class="text-slate-500">حضور: {{ $trip->AttendanceTime ?? '-' }} | انطلاق: {{ $trip->DepartureDateTime->format('H:i') }}</div>
                </td>
                <td class="p-3 text-center font-bold {{ $trip->AvailableSeats > 5 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $trip->AvailableSeats }} / {{ $trip->vehicle->TotalCapacity }}
                </td>
                <td class="p-3 text-center">
                    @foreach($trip->fareClasses as $fc)
                        <div class="font-mono text-[11px]">{{ $fc->CabinOrBusClass }}: <strong>{{ number_format($fc->BasePrice + $fc->TaxesAndFees, 0) }} {{ $fc->Currency }}</strong></div>
                    @endforeach
                </td>
                <td class="p-3 text-center">
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-800">{{ $trip->TripStatus }}</span>
                </td>
                <td class="p-3 text-center space-x-1 space-x-reverse">
                    <a href="{{ route('trips.show', $trip->TripID) }}" class="inline-block px-2.5 py-1 rounded bg-slate-800 text-white font-semibold hover:bg-slate-700">خريطة المقاعد</a>
                    <a href="{{ route('reservations.create', ['trip_id' => $trip->TripID]) }}" class="inline-block px-2.5 py-1 rounded bg-blue-600 text-white font-semibold hover:bg-blue-700">حجز</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
