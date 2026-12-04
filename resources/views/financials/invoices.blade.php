@extends('layouts.app')

@section('title', 'الفواتير وسندات القبض')
@section('header', 'الفواتير الرسمية وسندات القبض (Invoices)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-slate-900 text-white">
                <th class="p-3 text-right">رقم الفاتورة</th>
                <th class="p-3 text-center">النوع</th>
                <th class="p-3 text-right">المرجع / العميل</th>
                <th class="p-3 text-right">الفرع / الوكالة</th>
                <th class="p-3 text-center">الصافي</th>
                <th class="p-3 text-center">المدفوع</th>
                <th class="p-3 text-center">المتبقي</th>
                <th class="p-3 text-center">الحالة</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($invoices as $inv)
            <tr class="hover:bg-slate-50">
                <td class="p-3 font-mono font-bold text-slate-900">{{ $inv->InvoiceNo }}</td>
                <td class="p-3 text-center font-mono">{{ $inv->InvoiceType }}</td>
                <td class="p-3">
                    <div class="font-bold">{{ $inv->customer?->FullName }}</div>
                    <div class="text-[11px] font-mono text-blue-600">{{ $inv->reservation?->BookingRef_PNR ?? $inv->cargo?->WaybillNo }}</div>
                </td>
                <td class="p-3">{{ $inv->agency?->Name }}</td>
                <td class="p-3 text-center font-mono font-bold">{{ number_format($inv->NetTotal, 2) }} {{ $inv->Currency }}</td>
                <td class="p-3 text-center font-mono text-emerald-700 font-bold">{{ number_format($inv->PaidAmount, 2) }}</td>
                <td class="p-3 text-center font-mono text-rose-700 font-bold">{{ number_format($inv->RemainingAmount, 2) }}</td>
                <td class="p-3 text-center font-bold">{{ $inv->Status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
