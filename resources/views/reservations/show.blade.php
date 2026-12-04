@extends('layouts.app')

@section('title', "تفاصيل الحجز {$reservation->BookingRef_PNR}")
@section('header', "ملف الحجز الموحد: {$reservation->BookingRef_PNR}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-5">
        <!-- Summary Card -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex flex-wrap justify-between items-center gap-3 border-b pb-3 mb-4">
                <div>
                    <span class="font-mono text-xl font-black text-blue-700">{{ $reservation->BookingRef_PNR }}</span>
                    <span class="mr-2 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100">{{ $reservation->BookingMode }} / {{ $reservation->TripType }}</span>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-blue-100 text-blue-900">{{ $reservation->BookingStatus }}</span>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                <div><span class="text-slate-500 block">العميل</span><strong>{{ $reservation->customer?->FullName }}</strong></div>
                <div><span class="text-slate-500 block">هاتف العميل</span><strong class="font-mono">{{ $reservation->customer?->PhoneNumber }}</strong></div>
                <div><span class="text-slate-500 block">الفرع / الوكيل</span><strong>{{ $reservation->agency?->Name }}</strong></div>
                <div><span class="text-slate-500 block">الإجمالي</span><strong class="font-mono">{{ number_format($reservation->TotalAmount, 2) }} {{ $reservation->Currency }}</strong></div>
            </div>

            <div class="mt-4 pt-4 border-t">
                <div class="text-xs font-bold text-slate-600 mb-2">مقاطع الرحلة:</div>
                @foreach($reservation->segments as $seg)
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs flex justify-between">
                        <span><strong>{{ $seg->trip->TripOrFlightNo }}</strong> ({{ $seg->Direction }}) — {{ $seg->boardingLocation->Name }} ← {{ $seg->dropoffLocation->Name }}</span>
                        <span class="font-mono">{{ $seg->trip->DepartureDateTime->format('Y-m-d H:i') }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Passengers & Issued Tickets -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex justify-between items-center mb-3">
                <h2 class="text-sm font-extrabold">المسافرون والتذاكر المستقلة</h2>
                @if($reservation->tickets->whereIn('TicketStatus', ['ISSUED', 'REISSUED'])->count() === 0 && $reservation->BookingStatus !== 'CANCELLED')
                    <form method="POST" action="{{ route('reservations.issueTickets', $reservation->BookingID) }}">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                            إصدار التذاكر الآن
                        </button>
                    </form>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b text-slate-600">
                            <th class="p-2.5 text-right">المسافر</th>
                            <th class="p-2.5 text-center">الفئة</th>
                            <th class="p-2.5 text-center">التأشيرة / الإقامة</th>
                            <th class="p-2.5 text-center">رقم التذكرة</th>
                            <th class="p-2.5 text-center">المقعد</th>
                            <th class="p-2.5 text-center">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($reservation->passengers as $pax)
                        @php $t = $reservation->tickets->firstWhere('PassengerID', $pax->PassengerID); @endphp
                        <tr>
                            <td class="p-2.5 font-bold">{{ $pax->FullName }}</td>
                            <td class="p-2.5 text-center font-mono">{{ $pax->PassengerType }}</td>
                            <td class="p-2.5 text-center font-mono">{{ $pax->VisaOrResidencyNo ?? '-' }}</td>
                            <td class="p-2.5 text-center font-mono font-bold">
                                @if($t)
                                    <a href="{{ route('tickets.show', $t->TicketID) }}" class="text-blue-600 hover:underline">{{ $t->TicketNumber }}</a>
                                @else
                                    <span class="text-slate-400">لم تصدر بعد</span>
                                @endif
                            </td>
                            <td class="p-2.5 text-center font-mono">{{ $t?->seat?->SeatNumber ?? '-' }}</td>
                            <td class="p-2.5 text-center font-bold">{{ $t?->TicketStatus ?? 'PENDING' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Booking History -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-extrabold mb-3">سجل التعديلات والحالات (Booking History)</h2>
            <div class="space-y-2 text-xs">
                @foreach($reservation->history as $h)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between items-start">
                    <div>
                        <span class="font-bold text-blue-700">{{ $h->ChangeType }}</span>
                        <span class="text-slate-600 mr-2">{{ $h->Reason }}</span>
                        <div class="text-[11px] text-slate-500 mt-0.5">بواسطة: {{ $h->changedBy?->employee?->FullName }}</div>
                    </div>
                    <span class="font-mono text-[11px] text-slate-500">{{ $h->ChangedAt->format('Y-m-d H:i') }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Side Actions: Status + Invoices -->
    <div class="space-y-5">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-extrabold mb-3">تغيير حالة الحجز</h3>
            <form method="POST" action="{{ route('reservations.status', $reservation->BookingID) }}" class="space-y-3 text-xs">
                @csrf
                <select name="booking_status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="CONFIRMED">CONFIRMED (تأكيد الحجز)</option>
                    <option value="CHECKED_IN">CHECKED_IN (تحضير الركاب)</option>
                    <option value="BOARDED">BOARDED (صعود المركبة)</option>
                    <option value="NO_SHOW">NO_SHOW (تخلف عن الحضور)</option>
                    <option value="CANCELLED">CANCELLED (إلغاء وتحرير المقاعد)</option>
                </select>
                <input type="text" name="reason" required placeholder="سبب التغيير" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="w-full py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold">تنفيذ التحديث</button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-extrabold mb-3">الفواتير والمدفوعات</h3>
            @foreach($reservation->invoices as $inv)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs space-y-1 mb-2">
                    <div class="flex justify-between font-bold">
                        <span class="font-mono">{{ $inv->InvoiceNo }}</span>
                        <span>{{ $inv->Status }}</span>
                    </div>
                    <div>الإجمالي: <strong>{{ number_format($inv->NetTotal, 2) }} {{ $inv->Currency }}</strong></div>
                    <div>المدفوع: <strong class="text-emerald-600">{{ number_format($inv->PaidAmount, 2) }}</strong> | المتبقي: <strong class="text-rose-600">{{ number_format($inv->RemainingAmount, 2) }}</strong></div>
                </div>
            @endforeach
            <a href="{{ route('financials.payments') }}" class="block text-center mt-2 py-2 rounded-lg bg-emerald-600 text-white font-bold text-xs">تسجيل دفعة جديدة</a>
        </div>
    </div>
</div>
@endsection
