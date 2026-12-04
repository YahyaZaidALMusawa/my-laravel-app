@extends('layouts.app')

@section('title', "ملف العميل: {$customer->FullName}")
@section('header', "السجل التاريخي للعميل: {$customer->FullName}")

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-5 shadow-sm grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
    <div><span class="text-slate-500 block">الاسم الكامل</span><strong class="text-sm">{{ $customer->FullName }}</strong></div>
    <div><span class="text-slate-500 block">الهاتف</span><strong class="font-mono text-sm">{{ $customer->PhoneNumber }}</strong></div>
    <div><span class="text-slate-500 block">الواتساب</span><strong class="font-mono text-sm">{{ $customer->WhatsAppNumber ?? '-' }}</strong></div>
    <div><span class="text-slate-500 block">البريد الإلكتروني</span><strong class="font-mono">{{ $customer->Email ?? '-' }}</strong></div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
    <div class="p-4 border-b font-extrabold text-sm">سجل حجوزات العميل (تحتفظ البيانات بسجل كامل دون حذف)</div>
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-slate-50 border-b text-slate-600">
                <th class="p-3 text-right">المرجع / PNR</th>
                <th class="p-3 text-center">الوضع</th>
                <th class="p-3 text-right">المسار</th>
                <th class="p-3 text-center">التاريخ</th>
                <th class="p-3 text-center">الإجمالي</th>
                <th class="p-3 text-center">الحالة</th>
                <th class="p-3 text-center">عرض</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($customer->reservations as $res)
            <tr>
                <td class="p-3 font-mono font-bold text-blue-700">{{ $res->BookingRef_PNR }}</td>
                <td class="p-3 text-center">{{ $res->BookingMode }}</td>
                <td class="p-3">
                    @foreach($res->segments as $seg)
                        <div>{{ $seg->trip->route->origin->City }} ← {{ $seg->trip->route->destination->City }} ({{ $seg->trip->TripOrFlightNo }})</div>
                    @endforeach
                </td>
                <td class="p-3 text-center font-mono">{{ $res->BookingDate->format('Y-m-d') }}</td>
                <td class="p-3 text-center font-bold">{{ number_format($res->TotalAmount, 2) }} {{ $res->Currency }}</td>
                <td class="p-3 text-center font-bold">{{ $res->BookingStatus }}</td>
                <td class="p-3 text-center">
                    <a href="{{ route('reservations.show', $res->BookingID) }}" class="px-2.5 py-1 rounded bg-blue-600 text-white font-semibold">فتح</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
