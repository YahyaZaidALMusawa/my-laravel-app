<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'النظام الموحد للنقل البري والجوي | البركة + اليمنية HITIT')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="no-print w-72 bg-slate-900 text-slate-100 flex-shrink-0 flex flex-col border-l border-slate-800">
        <div class="p-5 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-teal-400 flex items-center justify-center font-black text-white text-lg">
                    ب+ي
                </div>
                <div>
                    <div class="font-bold text-sm text-white">النظام الموحد للنقل</div>
                    <div class="text-xs text-slate-400">البركة البري + اليمنية HITIT</div>
                </div>
            </div>
        </div>

        <nav class="flex-1 p-3 space-y-1 overflow-y-auto text-sm">
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>لوحة التحكم والتقارير</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-slate-500 uppercase">العمليات والحجز</div>
            <a href="{{ route('trips.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('trips.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>الرحلات وخريطة المقاعد</span>
            </a>
            <a href="{{ route('reservations.create') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('reservations.create') ? 'bg-teal-600 text-white font-semibold' : 'text-emerald-300 hover:bg-slate-800' }}">
                <span>+ حجز موحد جديد (10 خطوات)</span>
            </a>
            <a href="{{ route('reservations.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('reservations.index', 'reservations.show') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>إدارة الحجوزات والانتظار</span>
            </a>
            <a href="{{ route('customers.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>العملاء والمسافرون</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-slate-500 uppercase">التذاكر والمنافذ والشحن</div>
            <a href="{{ route('tickets.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('tickets.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>التذاكر (البرية والإلكترونية)</span>
            </a>
            <a href="{{ route('manifests.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('manifests.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>كشوفات المنافذ البرية (Manifest)</span>
            </a>
            <a href="{{ route('cargo.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('cargo.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>شحن العفش والطرود</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-slate-500 uppercase">المالية والتسويات</div>
            <a href="{{ route('financials.invoices') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('financials.invoices') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>الفواتير وسندات القبض</span>
            </a>
            <a href="{{ route('financials.payments') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('financials.payments') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>المدفوعات ومطابقة الحوالات</span>
            </a>
            <a href="{{ route('financials.refunds') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('financials.refunds') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>الاستردادات (Void / Refund)</span>
            </a>
            <a href="{{ route('financials.settlements') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('financials.settlements') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>تسويات الوكلاء والعمولات</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-slate-500 uppercase">الإدارة والحوكمة</div>
            <a href="{{ route('admin.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.index') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>الفروع والموظفون وRBAC</span>
            </a>
            <a href="{{ route('admin.audit') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.audit') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                <span>سجل التدقيق (Audit Logs)</span>
            </a>
        </nav>

        @if(isset($currentUser))
        <div class="p-4 border-t border-slate-800 bg-slate-950/60">
            <div class="text-xs font-bold text-white">{{ $currentUser->employee?->FullName }}</div>
            <div class="text-[11px] text-blue-300">{{ $currentUser->role?->RoleName }}</div>
            <div class="text-[11px] text-slate-400 truncate">{{ $currentUser->employee?->agency?->Name }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2.5">
                @csrf
                <button type="submit" class="w-full py-1.5 px-3 rounded-lg bg-rose-600/20 hover:bg-rose-600 text-rose-200 hover:text-white text-xs font-semibold transition">
                    تسجيل الخروج
                </button>
            </form>
        </div>
        @endif
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="no-print bg-white border-b border-slate-200 px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">@yield('header', 'لوحة العمليات')</h1>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 border border-teal-200 font-semibold">البركة للنقل البري</span>
                <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-semibold">اليمنية HITIT / CRANE</span>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-mono">SQLite 3-Tier</span>
            </div>
        </header>

        <main class="flex-1 p-6">
            @if(session('success'))
                <div class="no-print mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="no-print mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-semibold">
                    {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="no-print mb-5 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                    <div class="font-bold mb-1">يرجى مراجعة الأخطاء التالية:</div>
                    <ul class="list-disc pr-5 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
