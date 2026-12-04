@extends('layouts.app')

@section('title', 'كشوفات المنافذ البرية')
@section('header', 'إدارة كشوفات ركاب الرحلات للمنافذ البرية (Trip Manifests)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-extrabold mb-3">إصدار كشف ركاب جديد بضغطة زر</h2>
        <form method="POST" action="{{ route('manifests.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold mb-1">اختر الرحلة</label>
                <select name="trip_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach($trips as $t)
                        <option value="{{ $t->TripID }}">{{ $t->TripOrFlightNo }} — {{ $t->route->origin->City }} ← {{ $t->route->destination->City }} ({{ $t->TripDate->format('Y-m-d') }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">اسم المنفذ البري / المطار</label>
                <input type="text" name="border_crossing_name" value="منفذ الوديعة البري" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold">توليد كشف الركاب الرسمي</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="p-3 text-right">رقم الكشف</th>
                    <th class="p-3 text-right">الرحلة</th>
                    <th class="p-3 text-right">المنفذ البري</th>
                    <th class="p-3 text-center">الركاب</th>
                    <th class="p-3 text-center">الأمتعة (كجم)</th>
                    <th class="p-3 text-center">الحالة</th>
                    <th class="p-3 text-center">طباعة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($manifests as $m)
                <tr class="hover:bg-slate-50">
                    <td class="p-3 font-mono font-bold text-purple-700">{{ $m->ManifestNo }}</td>
                    <td class="p-3 font-mono">{{ $m->trip?->TripOrFlightNo }}</td>
                    <td class="p-3">{{ $m->BorderCrossingName }}</td>
                    <td class="p-3 text-center font-bold">{{ $m->TotalPassengers }}</td>
                    <td class="p-3 text-center font-mono">{{ $m->TotalBaggageKg }}</td>
                    <td class="p-3 text-center font-bold">{{ $m->ManifestStatus }}</td>
                    <td class="p-3 text-center">
                        <a href="{{ route('manifests.show', $m->ManifestID) }}" class="px-3 py-1 rounded bg-slate-900 text-white font-semibold">عرض وطباعة</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
