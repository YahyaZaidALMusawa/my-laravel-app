@extends('layouts.app')

@section('title', 'الاستردادات المالية')
@section('header', 'عمليات الإلغاء والاسترداد المالي (Void / Refund & Vouchers)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-extrabold mb-3">تنفيذ استرداد / Void لتذكرة</h2>
        <form method="POST" action="{{ route('financials.refunds.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold mb-1">اختر التذكرة</label>
                <select name="ticket_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach($refundableTickets as $t)
                        <option value="{{ $t->TicketID }}">{{ $t->TicketNumber }} — {{ $t->passenger?->FullName }} ({{ $t->TotalPrice }} {{ $t->Currency }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">نوع العملية</label>
                <select name="refund_type" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="REFUND">REFUND (استرداد مع خصم غرامة الفئة)</option>
                    <option value="VOID">VOID (إلغاء فوري بدون غرامة)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">طريقة الإرجاع (بنفس عملة السداد)</label>
                <select name="refund_method" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="CASH">نقدي (CASH)</option>
                    <option value="BANK_TRANSFER">تحويل بنكي</option>
                    <option value="AGENT_CREDIT">إرجاع لرصيد الوكيل</option>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">السبب</label>
                <input type="text" name="reason" required placeholder="طلب العميل إلغاء السفر" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold">اعتماد وإصدار سند الصرف</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="p-3 text-right">سند الصرف</th>
                    <th class="p-3 text-right">التذكرة / المسافر</th>
                    <th class="p-3 text-center">النوع</th>
                    <th class="p-3 text-center">الأصل</th>
                    <th class="p-3 text-center">الغرامة</th>
                    <th class="p-3 text-center">المسترد</th>
                    <th class="p-3 text-center">التاريخ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($refunds as $r)
                <tr>
                    <td class="p-3 font-mono font-bold text-rose-700">{{ $r->VoucherNo }}</td>
                    <td class="p-3">{{ $r->ticket?->TicketNumber }} — {{ $r->ticket?->passenger?->FullName }}</td>
                    <td class="p-3 text-center font-bold">{{ $r->RefundType }}</td>
                    <td class="p-3 text-center font-mono">{{ number_format($r->OriginalAmount, 2) }}</td>
                    <td class="p-3 text-center font-mono text-amber-700">{{ number_format($r->PenaltyDeducted, 2) }}</td>
                    <td class="p-3 text-center font-mono font-bold text-emerald-700">{{ number_format($r->RefundedAmount, 2) }} {{ $r->Currency }}</td>
                    <td class="p-3 text-center font-mono">{{ $r->RefundDate->format('Y-m-d') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
