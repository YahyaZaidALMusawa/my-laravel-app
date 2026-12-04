@extends('layouts.app')

@section('title', 'إدارة العملاء')
@section('header', 'ملفات العملاء والبحث السريع برقم الهاتف')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add / Update Customer -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-extrabold mb-3">تسجيل / تحديث ملف عميل</h2>
        <form method="POST" action="{{ route('customers.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold mb-1">الاسم الكامل</label>
                <input type="text" name="FullName" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold mb-1">رقم الهاتف (مفتاح البحث الفريد)</label>
                <input type="text" name="PhoneNumber" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono" dir="ltr">
            </div>
            <div>
                <label class="block font-bold mb-1">رقم الواتساب</label>
                <input type="text" name="WhatsAppNumber" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono" dir="ltr">
            </div>
            <div>
                <label class="block font-bold mb-1">البريد الإلكتروني</label>
                <input type="email" name="Email" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono" dir="ltr">
            </div>
            <div>
                <label class="block font-bold mb-1">رقم الجواز (اختياري للعميل)</label>
                <input type="text" name="PassportNumber" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono" dir="ltr">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">حفظ العميل</button>
        </form>
    </div>

    <!-- Search & Table -->
    <div class="lg:col-span-2 space-y-4">
        <form method="GET" action="{{ route('customers.index') }}" class="flex gap-2 bg-white p-3 rounded-xl border border-slate-200 shadow-sm text-xs">
            <input type="text" name="q" value="{{ $query }}" placeholder="ابحث بالاسم أو رقم الهاتف أو الجواز..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white font-bold">بحث</button>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white">
                        <th class="p-3 text-right">رقم العميل</th>
                        <th class="p-3 text-right">الاسم الكامل</th>
                        <th class="p-3 text-center">الهاتف</th>
                        <th class="p-3 text-center">الواتساب</th>
                        <th class="p-3 text-center">الحجوزات</th>
                        <th class="p-3 text-center">التفاصيل</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($customers as $cust)
                    <tr class="hover:bg-slate-50">
                        <td class="p-3 font-mono">#{{ $cust->CustomerID }}</td>
                        <td class="p-3 font-bold">{{ $cust->FullName }}</td>
                        <td class="p-3 text-center font-mono">{{ $cust->PhoneNumber }}</td>
                        <td class="p-3 text-center font-mono">{{ $cust->WhatsAppNumber ?? '-' }}</td>
                        <td class="p-3 text-center font-bold text-blue-600">{{ $cust->reservations_count }}</td>
                        <td class="p-3 text-center">
                            <a href="{{ route('customers.show', $cust->CustomerID) }}" class="px-2.5 py-1 rounded bg-slate-800 text-white font-semibold">السجل</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
