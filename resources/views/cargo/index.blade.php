@extends('layouts.app')

@section('title', 'شحن العفش والطرود')
@section('header', 'إدارة شحن العفش والطرود وبوالص الشحن (Cargo & Luggage)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-extrabold mb-3">إصدار بوليصة شحن جديدة</h2>
        <form method="POST" action="{{ route('cargo.store') }}" class="space-y-2.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold mb-1">الرحلة الناقلة</label>
                <select name="trip_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach($trips as $t)
                        <option value="{{ $t->TripID }}">{{ $t->TripOrFlightNo }} ({{ $t->route->origin->City }} ← {{ $t->route->destination->City }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold mb-1">اسم المرسل</label>
                    <input type="text" name="sender_name" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-bold mb-1">هاتف المرسل</label>
                    <input type="text" name="sender_phone" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono" dir="ltr">
                </div>
                <div>
                    <label class="block font-bold mb-1">اسم المستلم</label>
                    <input type="text" name="receiver_name" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-bold mb-1">هاتف المستلم</label>
                    <input type="text" name="receiver_phone" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono" dir="ltr">
                </div>
                <div>
                    <label class="block font-bold mb-1">محطة الإرسال</label>
                    <select name="origin_location_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        @foreach($locations as $loc)
                            <option value="{{ $loc->LocationID }}">{{ $loc->City }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">محطة الاستلام</label>
                    <select name="dest_location_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        @foreach($locations as $loc)
                            <option value="{{ $loc->LocationID }}">{{ $loc->City }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">الوزن (كجم)</label>
                    <input type="number" step="0.5" name="weight_kg" value="15" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-bold mb-1">عدد القطع</label>
                    <input type="number" name="pieces_count" value="1" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-bold mb-1">رسوم الشحن</label>
                    <input type="number" step="0.01" name="cargo_fee" value="10000" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-bold mb-1">العملة</label>
                    <select name="currency" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <option value="YER">YER</option>
                        <option value="SAR">SAR</option>
                        <option value="USD">USD</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold">إصدار بوليصة الشحن والفاتورة</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="p-3 text-right">بوليصة الشحن</th>
                    <th class="p-3 text-right">الرحلة</th>
                    <th class="p-3 text-right">المرسل ← المستلم</th>
                    <th class="p-3 text-center">الوزن / القطع</th>
                    <th class="p-3 text-center">الرسوم</th>
                    <th class="p-3 text-center">الحالة</th>
                    <th class="p-3 text-center">تحديث التتبع</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($cargoItems as $c)
                <tr class="hover:bg-slate-50">
                    <td class="p-3 font-mono font-bold text-teal-700">{{ $c->WaybillNo }}</td>
                    <td class="p-3 font-mono">{{ $c->trip?->TripOrFlightNo }}</td>
                    <td class="p-3">{{ $c->sender?->FullName }} ← {{ $c->ReceiverName }} ({{ $c->ReceiverPhone }})</td>
                    <td class="p-3 text-center font-mono">{{ $c->WeightKg }} كجم / {{ $c->PiecesCount }}</td>
                    <td class="p-3 text-center font-mono font-bold">{{ number_format($c->CargoFee, 2) }} {{ $c->Currency }}</td>
                    <td class="p-3 text-center font-bold">{{ $c->CargoStatus }}</td>
                    <td class="p-3 text-center">
                        <form method="POST" action="{{ route('cargo.status', $c->CargoID) }}" class="flex gap-1 justify-center">
                            @csrf
                            <select name="cargo_status" class="rounded border border-slate-300 px-1.5 py-1 text-[11px]">
                                @foreach(['RECEIVED','LOADED','IN_TRANSIT','DELIVERED'] as $st)
                                    <option value="{{ $st }}" @selected($c->CargoStatus === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-2 py-1 rounded bg-slate-800 text-white text-[11px]">حفظ</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
