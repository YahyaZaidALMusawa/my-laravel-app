# النظام الموحد لإدارة النقل البري والجوي ووكالات السفر
**(شركة البركة للنقل البري والدولي + نظام وكلاء الخطوط الجوية اليمنية HITIT / CRANE)**

مشروع متكامل مبني وفق المعمارية ثلاثية الطبقات الصارمة (**3-Tier Architecture: DAL / BLL / Presentation**) باستخدام **PHP Laravel 12 + Blade + Tailwind CSS + SQLite**.

## هيكلية المشروع (3-Tier Architecture)

```text
d:\my-laravel-app\
├── DAL/                              # الطبقة الأولى: طبقة الوصول للبيانات
│   ├── DataAccessSettings.php        # إدارة المعاملات وتفعيل المفاتيح الأجنبية في SQLite
│   ├── Models/                       # 31 نموذج Eloquent تغطي النطاقات السبعة (3NF)
│   └── Repositories/
│       ├── Contracts/                # 7 واجهات مستودعات (Repository Interfaces)
│       └── Eloquent/                 # 7 تطبيقات Eloquent مع الاستعلامات والتجميعات وقفل المقاعد
├── BLL/                              # الطبقة الثانية: طبقة منطق الأعمال (خالية تماماً من HTTP/UI)
│   ├── DTOs/                         # كائنات نقل البيانات
│   ├── Enums/                        # التعدادات الموحدة (TransportMode, BookingStatus, Currency...)
│   ├── Exceptions/                   # استثناءات قواعد العمل والصلاحيات
│   ├── Validators/                   # مدقق قواعد الحجز والائتمان والوثائق
│   └── Services/                     # 7 خدمات أعمال متكاملة (الحجز، التذاكر، الكشف، العفش، المالية، التقارير، التدقيق)
├── Presentation/                     # الطبقة الثالثة: طبقة العرض (تعتمد على BLL فقط)
│   └── Http/
│       ├── Controllers/              # 7 متحكمات حسب المزايا
│       └── Middleware/               # وسيط التحقق من الجلسة
├── app/Providers/AppServiceProvider.php  # ربط حقن التبعيات (DI Composition Root)
├── database/
│   ├── migrations/                   # 8 ملفات ترحيل SQLite (31 جدول + 2 Views)
│   ├── seeders/UnifiedTransportSeeder.php
│   └── database.sqlite
├── resources/views/                  # صفحات Blade + Tailwind CSS عربية كاملة (RTL)
└── routes/web.php                    # مسارات النظام الموحد
```

## أوامر التشغيل والتهيئة

```bash
composer install
composer dump-autoload
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

## بيانات الدخول التجريبية (Demo Accounts)
كلمة المرور لجميع الحسابات: `password123`

- `admin` (المدير العام — كامل الصلاحيات)
- `booking1` (موظف الحجوزات والاستقبال)
- `ticketing1` (أخصائي تذاكر HITIT / CRANE)
- `ops1` (مشرف الحركة والتشغيل وكشوفات المنافذ)
- `acc1` (أمين الصندوق والمحاسب)
- `cargo1` (مسؤول شحن العفش والطرود)
- `agent_ruh` (وكيل سفر خارجي - الرياض)

## الاختبارات الآلية
```bash
php artisan test
```
