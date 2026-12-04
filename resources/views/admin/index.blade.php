@extends('layouts.app')

@section('title', 'الإدارة والصلاحيات')
@section('header', 'الفروع والوكالات والموظفون ومصفوفة الصلاحيات (RBAC)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Add Employee + UserAccount -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold mb-3">إضافة موظف وحساب دخول جديد</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-2.5 text-xs">
            @csrf
            <select name="AgencyID" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($agencies as $ag)
                    <option value="{{ $ag->AgencyID }}">{{ $ag->Name }}</option>
                @endforeach
            </select>
            <select name="RoleID" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($roles as $r)
                    <option value="{{ $r->RoleID }}">{{ $r->RoleName }} ({{ $r->Scope }})</option>
                @endforeach
            </select>
            <input type="text" name="FullName" required placeholder="اسم الموظف الكامل" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="JobTitle" required placeholder="المسمى الوظيفي" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="Phone" required placeholder="الهاتف" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono" dir="ltr">
            <input type="text" name="Username" required placeholder="اسم الدخول (Username)" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono" dir="ltr">
            <input type="password" name="Password" required placeholder="كلمة المرور (6 أحرف+)" class="w-full rounded-lg border border-slate-300 px-3 py-2" dir="ltr">
            <button type="submit" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold">إنشاء الحساب</button>
        </form>
    </div>

    <!-- Branches & Agencies -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
        <h2 class="text-sm font-extrabold mb-3">الفروع ووكالات السفر المعتمدة</h2>
        <table class="w-full text-xs">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="p-2.5 text-right">الاسم</th>
                    <th class="p-2.5 text-center">النوع</th>
                    <th class="p-2.5 text-center">المدينة</th>
                    <th class="p-2.5 text-center">العمولة</th>
                    <th class="p-2.5 text-center">الرصيد / السقف الائتماني</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($agencies as $ag)
                <tr>
                    <td class="p-2.5 font-bold">{{ $ag->Name }}</td>
                    <td class="p-2.5 text-center font-mono">{{ $ag->Type }}</td>
                    <td class="p-2.5 text-center">{{ $ag->City }} ({{ $ag->Country }})</td>
                    <td class="p-2.5 text-center font-mono">{{ $ag->CommissionRate }}%</td>
                    <td class="p-2.5 text-center font-mono">{{ number_format($ag->CurrentBalance, 0) }} / {{ number_format($ag->CreditLimit, 0) }} {{ $ag->CurrencyDefault }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Users & Roles -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
    <h2 class="text-sm font-extrabold mb-3">حسابات المستخدمين والأدوار الوظيفية</h2>
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-slate-50 border-b text-slate-600">
                <th class="p-2.5 text-right">اسم الدخول</th>
                <th class="p-2.5 text-right">الموظف</th>
                <th class="p-2.5 text-right">الفرع / الوكالة</th>
                <th class="p-2.5 text-center">الدور الوظيفي</th>
                <th class="p-2.5 text-center">الحالة</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($users as $u)
            <tr>
                <td class="p-2.5 font-mono font-bold text-indigo-700">{{ $u->Username }}</td>
                <td class="p-2.5 font-bold">{{ $u->employee?->FullName }}</td>
                <td class="p-2.5">{{ $u->employee?->agency?->Name }}</td>
                <td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-800 font-bold">{{ $u->role?->RoleName }}</span></td>
                <td class="p-2.5 text-center font-bold">{{ $u->Status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
