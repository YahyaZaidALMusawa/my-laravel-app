@extends('layouts.app')

@section('title', 'جدولة رحلة جديدة')
@section('header', 'إضافة رحلة مجدولة جديدة وتوليد خريطة المقاعد')

@section('content')
<div class="max-w-3xl bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
    <form method="POST" action="{{ route('trips.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        @csrf
        <div>
            <label class="block font-bold mb-1">الشركة الناقلة</label>
            <select name="carrier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($carriers as $c)
                    <option value="{{ $c->CarrierID }}">{{ $c->Name }} ({{ $c->TransportMode }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold mb-1">خط السير</label>
            <select name="route_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($routes as $r)
                    <option value="{{ $r->RouteID }}">{{ $r->origin->City }} ← {{ $r->destination->City }} ({{ $r->TransportMode }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold mb-1">الحافلة / الطائرة</label>
            <select name="vehicle_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($vehicles as $v)
                    <option value="{{ $v->VehicleID }}">{{ $v->FleetNumber }} — {{ $v->ModelOrClass }} (سعة: {{ $v->TotalCapacity }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold mb-1">السائق / الكابتن</label>
            <select name="primary_crew_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($crew as $cr)
                    <option value="{{ $cr->CrewID }}">{{ $cr->FullName }} ({{ $cr->CrewRole }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold mb-1">رقم الرحلة (مثل BRK-109 أو IY 305)</label>
            <input type="text" name="trip_or_flight_no" required placeholder="BRK-109" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
        </div>
        <div>
            <label class="block font-bold mb-1">تاريخ الرحلة</label>
            <input type="date" name="trip_date" value="{{ now()->addDays(3)->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">موعد الحضور (للحافلات)</label>
            <input type="time" name="attendance_time" value="15:00" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">مدة الانتظار (بالدقائق)</label>
            <input type="number" name="wait_duration_mins" value="60" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">وقت الانطلاق / الإقلاع</label>
            <input type="datetime-local" name="departure_datetime" value="{{ now()->addDays(3)->format('Y-m-d\T16:00') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">وقت الوصول المتوقع</label>
            <input type="datetime-local" name="arrival_datetime" value="{{ now()->addDays(4)->format('Y-m-d\T14:00') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>

        <div class="md:col-span-2 border-t pt-3 mt-1 font-extrabold text-sm text-slate-800">فئة السعر الافتراضية</div>
        <div>
            <label class="block font-bold mb-1">الدرجة / الفئة</label>
            <select name="cabin_or_bus_class" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="VIP">VIP (حافلة خاصة)</option>
                <option value="STANDARD">STANDARD (حافلة عادية)</option>
                <option value="ECONOMY">ECONOMY (طيران اقتصادية)</option>
                <option value="BUSINESS">BUSINESS (طيران رجال أعمال)</option>
            </select>
        </div>
        <div>
            <label class="block font-bold mb-1">رمز السعر (Fare Code)</label>
            <input type="text" name="fare_code" value="VIP-STD" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
        </div>
        <div>
            <label class="block font-bold mb-1">السعر الأساسي</label>
            <input type="number" step="0.01" name="base_price" value="40000" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">الضرائب والرسوم</label>
            <input type="number" step="0.01" name="taxes_and_fees" value="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">العملة</label>
            <select name="currency" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="YER">YER (ريال يمني)</option>
                <option value="SAR">SAR (ريال سعودي)</option>
                <option value="USD">USD (دولار)</option>
            </select>
        </div>
        <div>
            <label class="block font-bold mb-1">الموسم</label>
            <select name="season_tag" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="REGULAR">عادي (REGULAR)</option>
                <option value="UMRAH">عمرة (UMRAH)</option>
                <option value="HAJJ">حج (HAJJ)</option>
                <option value="EID">أعياد (EID)</option>
            </select>
        </div>
        <div>
            <label class="block font-bold mb-1">وزن الأمتعة المسموح (كجم)</label>
            <input type="number" name="baggage_allowance_kg" value="30" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">نسبة غرامة الإلغاء (%)</label>
            <input type="number" step="0.01" name="cancel_penalty_pct" value="15" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>

        <div class="md:col-span-2 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm">حفظ وجدولة الرحلة</button>
        </div>
    </form>
</div>
@endsection
