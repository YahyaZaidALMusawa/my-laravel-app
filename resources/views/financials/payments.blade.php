@extends('layouts.app')

@section('title', 'المدفوعات ومطابقة الحوالات')
@section('header', 'المدفوعات المتعددة ومطابقة الحوالات البنكية والصرافة')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-extrabold mb-3">تحصيل دفعة جديدة (يدعم الدفعات الجزئية)</h2>
        <form method="POST" action="{{ route('financials.payments.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold mb-1">الفاتورة المستحقة</label>
                <select name="invoice_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @forelse($unpaidInvoices as $inv)
                        <option value="{{ $inv->InvoiceID }}">{{ $inv->InvoiceNo }} — {{ $inv->customer?->FullName }} (متبقي: {{ $inv->RemainingAmount }} {{ $inv->Currency }})</option>
                    @empty
                        <option value="">لا توجد فواتير مفتوحة حالياً</option>
                    @endforelse
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold mb-1">المبلغ</label>
                    <input type="number" step="0.01" name="amount" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold mb-1">العملة</label>
                    <select name="currency" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="YER">YER</option>
                        <option value="SAR">SAR</option>
                        <option value="USD">USD</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">وسيلة الدفع</label>
                <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="CASH">نقدي (CASH)</option>
                    <option value="EXCHANGE_TRANSFER">حوالة صرافة</option>
                    <option value="BANK_TRANSFER">تحويل بنكي</option>
                    <option value="MADA">شبكة مدى</option>
                    <option value="CARD">بطاقة</option>
                    <option value="AGENT_CREDIT">رصيد وكيل</option>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">اسم الدافع (إن كان طرفاً ثالثاً)</label>
                <input type="text" name="payer_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold mb-1">رقم الحوالة / المرجع</label>
                <input type="text" name="reference_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">تسجيل الدفعة</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="p-3 text-right">الفاتورة</th>
                    <th class="p-3 text-right">الدافع</th>
                    <th class="p-3 text-center">المبلغ</th>
                    <th class="p-3 text-center">الوسيلة / المرجع</th>
                    <th class="p-3 text-center">حالة التحقق</th>
                    <th class="p-3 text-center">اعتماد المحاسب</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($payments as $p)
                <tr>
                    <td class="p-3 font-mono font-bold">{{ $p->invoice?->InvoiceNo }}</td>
                    <td class="p-3">{{ $p->PayerName }}</td>
                    <td class="p-3 text-center font-mono font-bold">{{ number_format($p->Amount, 2) }} {{ $p->Currency }}</td>
                    <td class="p-3 text-center font-mono">{{ $p->PaymentMethod }} / {{ $p->ReferenceNo ?? '-' }}</td>
                    <td class="p-3 text-center font-bold">{{ $p->VerificationStatus }}</td>
                    <td class="p-3 text-center">
                        @if($p->VerificationStatus === 'PENDING')
                        <div class="flex gap-1 justify-center">
                            <form method="POST" action="{{ route('financials.payments.verify', $p->PaymentID) }}">
                                @csrf
                                <input type="hidden" name="decision" value="VERIFIED">
                                <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white font-bold">اعتماد</button>
                            </form>
                            <form method="POST" action="{{ route('financials.payments.verify', $p->PaymentID) }}">
                                @csrf
                                <input type="hidden" name="decision" value="REJECTED">
                                <button type="submit" class="px-2 py-1 rounded bg-rose-600 text-white font-bold">رفض</button>
                            </form>
                        </div>
                        @else
                            <span class="text-slate-400">مكتمل ({{ $p->verifiedBy?->employee?->FullName }})</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
