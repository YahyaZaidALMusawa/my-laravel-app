<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | النظام الموحد للنقل البري والجوي</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-4xl grid md:grid-cols-2 bg-white rounded-2xl shadow-2xl overflow-hidden">
        <!-- Brand Column -->
        <div class="bg-gradient-to-br from-slate-900 via-blue-950 to-teal-900 text-white p-8 flex flex-col justify-between">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-xs font-bold mb-4">
                    Enterprise 3-Tier Laravel + SQLite
                </span>
                <h1 class="text-2xl font-extrabold leading-snug mb-3">
                    النظام الموحد لإدارة النقل البري والجوي ووكالات السفر
                </h1>
                <p class="text-slate-300 text-sm leading-relaxed">
                    منصة موحدة تدمج عمليات <strong>شركة البركة للنقل البري والدولي</strong> ونظام وكلاء <strong>الخطوط الجوية اليمنية HITIT / CRANE</strong> مع إدارة المقاعد، التذاكر، كشوفات المنافذ، العفش، والتسويات المالية.
                </p>
            </div>
            <div class="mt-8 pt-5 border-t border-white/10 text-xs text-slate-300 space-y-1">
                <div>كلمة المرور الافتراضية لجميع الحسابات التجريبية: <code class="bg-white/10 px-1.5 py-0.5 rounded font-mono text-white">password123</code></div>
            </div>
        </div>

        <!-- Login Form -->
        <div class="p-8">
            <h2 class="text-xl font-bold text-slate-900 mb-1">تسجيل الدخول</h2>
            <p class="text-xs text-slate-500 mb-5">اختر حساباً تجريبياً أو أدخل بيانات الموظف للدخول</p>

            @if(session('error'))
                <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('success'))
                <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">اسم المستخدم (Username)</label>
                    <input type="text" id="username" name="username" value="{{ old('username', 'admin') }}" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" dir="ltr">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">كلمة المرور</label>
                    <input type="password" id="password" name="password" value="password123" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" dir="ltr">
                </div>
                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition shadow">
                    دخول إلى النظام
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-200">
                <div class="text-xs font-bold text-slate-600 mb-2">تبديل سريع للأدوار الوظيفية (RBAC Demo):</div>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    @foreach([
                        'admin' => 'المدير العام',
                        'booking1' => 'موظف الحجوزات',
                        'ticketing1' => 'تذاكر HITIT',
                        'ops1' => 'مشرف الحركة والمنافذ',
                        'acc1' => 'المحاسب والصندوق',
                        'cargo1' => 'مسؤول العفش',
                        'agent_ruh' => 'وكيل الرياض',
                    ] as $u => $lbl)
                        <button type="button" onclick="document.getElementById('username').value='{{ $u }}'; document.getElementById('password').value='password123';"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-right font-semibold text-slate-700">
                            {{ $lbl }} <span class="font-mono text-[10px] text-slate-400">({{ $u }})</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</body>
</html>
