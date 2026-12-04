@extends('layouts.app')

@section('title', "كشف ركاب {$manifest->ManifestNo}")
@section('header', "كشف ركاب المنفذ البري الرسمي: {$manifest->ManifestNo}")

@section('content')
<div class="bg-white rounded-xl border border-slate-300 p-6 shadow-sm space-y-5">
    <div class="flex flex-wrap justify-between items-start border-b pb-4">
        <div>
            <h2 class="text-lg font-black text-slate-900">كشف الركاب الرسمي للمنفذ البري (Border Manifest)</h2>
            <p class="text-xs text-slate-600">{{ $manifest->trip?->carrier?->Name }} — المنفذ: <strong>{{ $manifest->BorderCrossingName }}</strong></p>
        </div>
        <div class="text-left text-xs font-mono">
            <div class="font-bold text-base">{{ $manifest->ManifestNo }}</div>
            <div>{{ $manifest->GeneratedAt->format('Y-m-d H:i') }}</div>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs bg-slate-50 p-3 rounded-lg border">
        <div><span class="text-slate-500 block">رقم الرحلة</span><strong class="font-mono">{{ $manifest->trip?->TripOrFlightNo }}</strong></div>
        <div><span class="text-slate-500 block">المركبة / اللوحة</span><strong>{{ $manifest->trip?->vehicle?->PlateOrTailNo }}</strong></div>
        <div><span class="text-slate-500 block">السائق / الكابتن</span><strong>{{ $manifest->trip?->primaryCrew?->FullName }}</strong></div>
        <div><span class="text-slate-500 block">إجمالي الركاب / الأمتعة</span><strong>{{ $manifest->TotalPassengers }} راكب | {{ $manifest->TotalBaggageKg }} كجم</strong></div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs border border-slate-300">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="p-2.5 border">#</th>
                    <th class="p-2.5 border text-right">الاسم الكامل (مطابق للجواز)</th>
                    <th class="p-2.5 border text-center">رقم الجواز</th>
                    <th class="p-2.5 border text-center">الجنسية</th>
                    <th class="p-2.5 border text-center">التأشيرة / الإقامة</th>
                    <th class="p-2.5 border text-center">المقعد</th>
                    <th class="p-2.5 border text-center">رقم التذكرة</th>
                    <th class="p-2.5 border text-center">الأمتعة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($passengers as $idx => $t)
                <tr>
                    <td class="p-2.5 border text-center">{{ $idx + 1 }}</td>
                    <td class="p-2.5 border font-bold">{{ $t->passenger?->FullName }}</td>
                    <td class="p-2.5 border text-center font-mono">{{ $t->passenger?->PassportNumberEncrypted }}</td>
                    <td class="p-2.5 border text-center">{{ $t->passenger?->Nationality }}</td>
                    <td class="p-2.5 border text-center font-mono">{{ $t->passenger?->VisaOrResidencyNo ?? '-' }}</td>
                    <td class="p-2.5 border text-center font-mono font-bold">{{ $t->seat?->SeatNumber ?? '-' }}</td>
                    <td class="p-2.5 border text-center font-mono">{{ $t->TicketNumber }}</td>
                    <td class="p-2.5 border text-center">{{ $t->BaggageAllowanceKg }} كجم</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="no-print flex justify-end">
        <button onclick="window.print()" class="px-5 py-2 rounded-lg bg-slate-900 text-white font-bold text-xs">طباعة الكشف الرسمي</button>
    </div>
</div>
@endsection
