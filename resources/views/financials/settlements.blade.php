@extends('layouts.app')

@section('title', 'تسويات الوكلاء والناقلين')
@section('header', 'تسويات الوكلاء وفصل عمولة الوكيل عن مستحقات الناقل')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-extrabold mb-3">إنشاء تسوية دورية جديدة</h2>
        <form method="POST" action="{{ route('financials.settlements.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold mb-1">الفرع / الوكالة</label>
                <select name="agency_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach($agencies as $ag)
                        <option value="{{ $ag->AgencyID }}">{{ $ag->Name }} (عمولة: {{ $ag->CommissionRate }}%)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">الشركة الناقلة</label>
                <select name="carrier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach($carriers as $c)
                        <option value="{{ $c->CarrierID }}">{{ $c->Name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold mb-1">من تاريخ</label>
                    <input type="date" name="period_start" value="{{ now()->startOfMonth()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold mb-1">إلى تاريخ</label>
                    <input type="date" name="period_end" value="{{ now()->endOfMonth()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">احتساب التسوية</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="p-3 text-right">الوكيل</th>
                    <th class="p-3 text-right">الناقل</th>
                    <th class="p-3 text-center">إجمالي المبيعات</th>
                    <th class="p-3 text-center">عمولة الوكيل</th>
                    <th class="p-3 text-center">مستحقات الناقل</th>
                    <th class="p-3 text-center">الصافي</th>
                    <th class="p-3 text-center">الحالة</th>
                    <th class="p-3 text-center">إجراء</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($settlements as $s)
                <tr>
                    <td class="p-3 font-bold">{{ $s->agency?->Name }}</td>
                    <td class="p-3">{{ $s->carrier?->Name }}</td>
                    <td class="p-3 text-center font-mono">{{ number_format($s->GrossSales, 2) }} {{ $s->Currency }}</td>
                    <td class="p-3 text-center font-mono text-emerald-700 font-bold">{{ number_format($s->AgencyCommission, 2) }}</td>
                    <td class="p-3 text-center font-mono text-blue-700 font-bold">{{ number_format($s->CarrierPayable, 2) }}</td>
                    <td class="p-3 text-center font-mono font-black">{{ number_format($s->NetSettlementAmount, 2) }}</td>
                    <td class="p-3 text-center font-bold">{{ $s->SettlementStatus }}</td>
                    <td class="p-3 text-center">
                        @if($s->SettlementStatus !== 'SETTLED')
                            <form method="POST" action="{{ route('financials.settlements.approve', $s->SettlementID) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-bold">اعتماد السداد</button>
                            </form>
                        @else
                            <span class="text-slate-400">مُغلقة</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
