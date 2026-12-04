@extends('layouts.app')

@section('title', 'إنشاء حجز موحد جديد')
@section('header', 'معالج الحجز الموحد (10 خطوات — بري البركة + طيران اليمنية)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Main 10-Step Wizard -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('reservations.store') }}" class="space-y-6 text-xs" id="bookingForm">
            @csrf

            <!-- Step 1: Trip Selection -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900">1. اختيار الرحلة وفئة السعر ونقاط الصعود/النزول</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">الرحلة المجدولة</label>
                        <select name="trip_id" id="tripSelect" onchange="window.location='{{ route('reservations.create') }}?trip_id=' + this.value"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            @foreach($trips as $t)
                                <option value="{{ $t->TripID }}" @selected($selectedTrip && $selectedTrip->TripID == $t->TripID)>
                                    [{{ $t->carrier->TransportMode }}] {{ $t->TripOrFlightNo }} | {{ $t->route->origin->City }} ← {{ $t->route->destination->City }} ({{ $t->TripDate->format('Y-m-d') }}) — متاح: {{ $t->AvailableSeats }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">فئة السعر (Fare Class)</label>
                        <select name="fare_class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            @if($selectedTrip)
                                @foreach($selectedTrip->fareClasses as $fc)
                                    <option value="{{ $fc->FareClassID }}">
                                        {{ $fc->CabinOrBusClass }} ({{ $fc->FareCode }}) — {{ number_format($fc->BasePrice + $fc->TaxesAndFees, 2) }} {{ $fc->Currency }} [أمتعة: {{ $fc->BaggageAllowanceKg }} كجم]
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">نقطة الصعود</label>
                        <select name="boarding_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->LocationID }}" @selected($selectedTrip && $selectedTrip->route->OriginLocationID == $loc->LocationID)>{{ $loc->City }} — {{ $loc->Name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">نقطة النزول</label>
                        <select name="dropoff_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->LocationID }}" @selected($selectedTrip && $selectedTrip->route->DestLocationID == $loc->LocationID)>{{ $loc->City }} — {{ $loc->Name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">نوع الرحلة</label>
                        <select name="trip_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            <option value="ONE_WAY">ذهاب فقط (ONE_WAY)</option>
                            <option value="ROUND_TRIP">ذهاب وعودة (ROUND_TRIP)</option>
                            <option value="OPEN_RETURN">عودة مفتوحة (OPEN_RETURN)</option>
                            <option value="MULTI_CITY">متعدد الوجهات (MULTI_CITY)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">الفرع / الوكالة المنشئة</label>
                        <select name="agency_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            @foreach($agencies as $ag)
                                <option value="{{ $ag->AgencyID }}" @selected(session('auth_agency_id') == $ag->AgencyID)>{{ $ag->Name }} ({{ $ag->CurrencyDefault }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Step 2: Customer Lookup -->
            <div class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200 space-y-3">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <h2 class="text-sm font-extrabold text-emerald-900">2. بيانات العميل (البحث التلقائي برقم الهاتف)</h2>
                    <button type="button" onclick="lookupCustomer()" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">
                        استرجاع ملف العميل بالهاتف
                    </button>
                </div>
                <div id="lookupMsg" class="hidden text-xs font-bold text-emerald-800"></div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">رقم هاتف العميل *</label>
                        <input type="text" id="customerPhone" name="customer_phone" required placeholder="771234567" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono" dir="ltr">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">اسم العميل الكامل *</label>
                        <input type="text" id="customerName" name="customer_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">رقم الواتساب للإشعارات</label>
                        <input type="text" id="customerWhatsapp" name="customer_whatsapp" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono" dir="ltr">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">البريد الإلكتروني</label>
                        <input type="email" id="customerEmail" name="customer_email" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono" dir="ltr">
                    </div>
                </div>
            </div>

            <!-- Step 3: Passengers & Seat Selection -->
            <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-200 space-y-3">
                <div class="flex justify-between items-center">
                    <h2 class="text-sm font-extrabold text-blue-900">3. بيانات المسافرين الفعليين والمقاعد (عائلي/جماعي)</h2>
                    <button type="button" onclick="addPassengerRow()" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white font-bold">+ إضافة مسافر</button>
                </div>

                <div id="passengersWrap" class="space-y-3">
                    <div class="pax-row p-3 rounded-lg bg-white border border-blue-200 grid grid-cols-1 md:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block font-bold mb-1">اسم المسافر (مطابق للجواز) *</label>
                            <input type="text" name="passengers[0][full_name]" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">رقم الجواز (يُشفر تلقائياً) *</label>
                            <input type="text" name="passengers[0][passport_no]" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono" dir="ltr">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">المقعد من الخريطة</label>
                            <select name="passengers[0][seat_inv_id]" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                <option value="">تخصيص تلقائي</option>
                                @foreach($seats->where('SeatStatus', 'AVAILABLE') as $s)
                                    <option value="{{ $s->SeatInvID }}">{{ $s->SeatNumber }} ({{ $s->SeatType }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">تاريخ انتهاء الجواز</label>
                            <input type="date" name="passengers[0][passport_expiry]" value="{{ now()->addYears(3)->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">التأشيرة / الإقامة</label>
                            <input type="text" name="passengers[0][visa_no]" placeholder="UMR-..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">الفئة</label>
                            <select name="passengers[0][passenger_type]" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                <option value="ADT">بالغ (ADT)</option>
                                <option value="CHD">طفل (CHD)</option>
                                <option value="INF">رضيع (INF)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 4: Payment & Issuance -->
            <div class="p-4 rounded-xl bg-purple-50/50 border border-purple-200 space-y-3">
                <h2 class="text-sm font-extrabold text-purple-900">4. التحصيل المالي وإصدار التذاكر (اختياري أو حجز مبدئي ON HOLD)</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">مبلغ الدفعة المقدمة / الكاملة (0 = حجز مبدئي TTL)</label>
                        <input type="number" step="0.01" name="initial_payment_amount" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">وسيلة الدفع</label>
                        <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            <option value="CASH">نقدي (CASH)</option>
                            <option value="EXCHANGE_TRANSFER">حوالة صرافة</option>
                            <option value="BANK_TRANSFER">تحويل بنكي</option>
                            <option value="MADA">شبكة مدى</option>
                            <option value="AGENT_CREDIT">رصيد وكيل آجل</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">اسم الدافع (إن كان مختلفاً عن العميل)</label>
                        <input type="text" name="payer_name" placeholder="مثال: قريب مقيم بالسعودية" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">رقم المرجع / الحوالة</label>
                        <input type="text" name="payment_reference" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 font-bold text-purple-900 pt-1 cursor-pointer">
                    <input type="checkbox" name="issue_immediately" value="1" class="rounded border-slate-300">
                    إصدار التذاكر الرسمية فوراً لكل مسافر (Issue Tickets Immediately)
                </label>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm shadow">
                تأكيد وإنشاء الحجز الموحد
            </button>
        </form>
    </div>

    <!-- Side Panel: Seat Preview & Waitlist -->
    <div class="space-y-5">
        @if($selectedTrip)
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-extrabold mb-3">خريطة المقاعد المتاحة للرحلة {{ $selectedTrip->TripOrFlightNo }}</h3>
            <div class="grid grid-cols-4 gap-1.5 text-[11px]">
                @foreach($seats->take(36) as $seat)
                    <div class="p-1.5 rounded border text-center font-mono {{ $seat->SeatStatus === 'AVAILABLE' ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-rose-100 border-rose-300 text-rose-800' }}">
                        {{ $seat->SeatNumber }}
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="bg-white rounded-xl border border-amber-200 p-5 shadow-sm">
            <h3 class="text-sm font-extrabold text-amber-900 mb-2">إضافة إلى قائمة الانتظار (عند امتلاء الرحلة)</h3>
            <form method="POST" action="{{ route('reservations.waitlist') }}" class="space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="trip_id" value="{{ $selectedTrip?->TripID }}">
                <input type="text" name="customer_name" required placeholder="اسم العميل" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="customer_phone" required placeholder="رقم الهاتف" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono" dir="ltr">
                <input type="number" name="requested_seats" value="1" min="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="w-full py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold">إدراج في الانتظار</button>
            </form>
        </div>
    </div>
</div>

<script>
let paxIndex = 1;
function addPassengerRow() {
    const wrap = document.getElementById('passengersWrap');
    const first = wrap.querySelector('.pax-row');
    const clone = first.cloneNode(true);
    clone.querySelectorAll('input, select').forEach(el => {
        if (el.name) {
            el.name = el.name.replace(/\[\d+\]/, '[' + paxIndex + ']');
        }
        if (el.tagName === 'INPUT' && el.type !== 'date') el.value = '';
    });
    wrap.appendChild(clone);
    paxIndex++;
}

async function lookupCustomer() {
    const phone = document.getElementById('customerPhone').value.trim();
    if (!phone) return;
    const res = await fetch('{{ route("customers.lookup") }}?phone=' + encodeURIComponent(phone));
    const data = await res.json();
    const msg = document.getElementById('lookupMsg');
    msg.classList.remove('hidden');
    if (data.found) {
        document.getElementById('customerName').value = data.customer.FullName || '';
        document.getElementById('customerWhatsapp').value = data.customer.WhatsAppNumber || '';
        document.getElementById('customerEmail').value = data.customer.Email || '';
        msg.textContent = 'تم العثور على العميل واسترجاع بياناته (عدد حجوزاته السابقة: ' + data.customer.ReservationsCount + ').';
    } else {
        msg.textContent = 'عميل جديد: يرجى إكمال الاسم ليتم إنشاء ملفه تلقائياً.';
    }
}
</script>
@endsection
