# SDTOUN Completion Patch v0.3

حزمة Overlay فوق `SDTOUN_Integrated_v0.2`. **لم تُختبر داخل Laravel/PostgreSQL فعلي** (لا PHP في بيئة الإعداد). نفّذ الاختبارات على staging أولاً.

## المحتويات
- `app/Console/Commands/PublishPlayers.php`: أمر `sdtoun:players:publish` لنشر اللاعبين أو إلغاء نشرهم (يحل مشكلة اللوحة الفارغة).
- `routes/api.php`: نفس المسارات مع `throttle:60,1`. استبدل ملفك أو أضف الـ middleware يدوياً.
- `tests/Feature/ApiV1Test.php`: 7 اختبارات (إخفاء غير المنشور، المجاميع، 404، حد pageSize، عدم كشف الحقول الداخلية، سلوك الأمر).
- `public/sdtoun-dashboard.html`: اللوحة الحية للهاتف.

## الخطوات
1. انسخ الملفات إلى جذر المشروع (`cp -rn`، وراجع `routes/api.php` يدوياً).
2. عرّف صلاحية الاستيراد في `AppServiceProvider::boot()`:
   ```php
   use Illuminate\Support\Facades\Gate;
   Gate::define('import-warera-data', fn ($user) => (bool) $user->is_admin);
   ```
   استبدل الشرط بما يناسب نظام المستخدمين.
3. اختبارات: اضبط قاعدة اختبار PostgreSQL منفصلة في `phpunit.xml` أو `.env.testing` (الـ migration الرابعة خاصة بـ PostgreSQL ولا تعمل على SQLite). ثم:
   ```bash
   php artisan test
   ```
4. النشر (بعد التأكد من الإذن وشروط WarEra):
   ```bash
   php artisan sdtoun:players:publish --all              # معاينة العدد فقط
   php artisan sdtoun:players:publish --all --confirm    # تنفيذ
   php artisan sdtoun:players:publish --id=ID1 --id=ID2 --confirm
   php artisan sdtoun:players:publish --country="X" --confirm
   php artisan sdtoun:players:publish --all --unpublish --confirm   # سحب النشر
   ```
5. افتح `https://نطاقك/sdtoun-dashboard.html` من الهاتف.

## متبقٍ قبل الإنتاج
- لا توجد مصادقة على `/api/v1/*`؛ الـ throttle ليس بديلاً عنها. قرّر هل البيانات عامة فعلاً.
- لا توجد واجهة لمراجعة التعارضات أو اعتماد النشر؛ الأمر أعلاه حل مؤقت من سطر الأوامر.
- حسم المنطقة الزمنية لـ `source_updated_at`.
