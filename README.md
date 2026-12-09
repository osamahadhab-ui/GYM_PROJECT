# 🏋️ جم السلام — نظام إدارة نادي رياضي

نظام ويب متكامل لإدارة نادٍ رياضي باللغة العربية: المشترك يرى **جدوله التدريبي الأسبوعي ونظامه الغذائي** حسب هدفه، ويتابع **تطور وزنه برسم بياني**، ويطلب من **المتجر**، ويتواصل مع المدرب عبر **تذاكر الدعم**. والمدرب يدير كل ذلك من **لوحة تحكم** واحدة.

مبني بـ PHP و MySQL بدون أي framework، ويعمل مباشرة على XAMPP.

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL / MariaDB](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?logo=chartdotjs&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

<details open>
<summary><b>🇬🇧 English summary</b></summary>

**Gym Al-Salam** is an Arabic (RTL) web application for running a gym, built with plain PHP and MySQL and no framework.

- **Members** get a weekly training schedule and meal plan that match their goal (fitness, bulking or shredding), with embedded YouTube exercise videos. They can track weight, body fat and waistline on a Chart.js progress chart, use a BMI and calorie calculator (Mifflin-St Jeor), order from the store with cash on delivery, rate the coach and open support tickets.
- **The coach (admin)** manages members and renewals, workouts, nutrition plans, products, orders and support tickets from one dashboard. The dashboard flags subscriptions that expire within a week. The coach can also download a full SQL backup.

**Technical highlights**

- Every query uses prepared statements, every POST is protected by a CSRF token, and all output is escaped against XSS.
- Passwords are stored with `password_hash()`. The session ID is regenerated at login, and the coach must change the initial password before using the dashboard.
- Store orders run inside a transaction with row locking (`SELECT … FOR UPDATE`), so the same stock can never be sold twice. Stock is returned automatically when an order is cancelled.
- Order status follows an explicit state machine: pending → confirmed → delivered, or → cancelled.
- Internal folders (`includes/`, `database/`) and dotfiles are blocked from the web, and errors are logged instead of being shown to visitors.
- A normalised schema with foreign keys, `CHECK` constraints and indexes. Orders keep a snapshot of the product and customer name, so history survives deletions.

**Quick start:** import `database/schema.sql` (and optionally `database/seed.sql`) into MySQL, then open `http://localhost/GYM_PROJECT/`. The initial coach login is `admin` / `admin123`, and you must change it at first login.

</details>

---

## 📸 صور من النظام

| الصفحة الرئيسية | الجدول التدريبي الأسبوعي |
|---|---|
| ![Landing](docs/screenshots/01-landing.png) | ![Training](docs/screenshots/02-training.png) |

| تطور المستوى + رسم الوزن + حاسبة BMI | المتجر |
|---|---|
| ![Progress](docs/screenshots/03-progress.png) | ![Store](docs/screenshots/05-store.png) |

| لوحة المدرب والتقييمات | لوحة تحكم المدرب |
|---|---|
| ![Coach](docs/screenshots/06-coach.png) | ![Dashboard](docs/screenshots/07-admin-dashboard.png) |

| إدارة الطلبات | إدارة الجدول الأسبوعي |
|---|---|
| ![Orders](docs/screenshots/08-admin-orders.png) | ![Workouts](docs/screenshots/09-admin-workouts.png) |

---

## ✨ المزايا

### للمشترك
- **تسجيل حساب** واختيار الهدف: لياقة / تضخيم / تنشيف، مع اشتراك لمدة 30 يوماً يبدأ من يوم التسجيل.
- **جدول أسبوعي حقيقي**: تمارين كل يوم حسب نوع الاشتراك، وتحديد تلقائي لليوم الحالي، مع **فيديوهات يوتيوب مضمّنة** داخل الصفحة.
- **النظام الغذائي** المناسب للهدف (وجبات يومية + وجبات خاصة بيوم معيّن).
- **تطور المستوى**: حفظ الوزن ونسبة الدهون ومحيط الخصر، و**رسم بياني لتطور الوزن (Chart.js)**، وسجل كامل للقياسات.
- **حاسبة BMI والسعرات** (معادلة Mifflin-St Jeor) تحسب السعرات المناسبة للهدف والبروتين المقترح.
- **المتجر**: طلب منتجات مع الدفع عند الاستلام، ومتابعة حالة الطلبات.
- **تقييم المدرب** (1–5 نجوم + تعليق).
- **الدعم الفني**: إرسال تذاكر وقراءة رد المدرب.
- تنبيه عند اقتراب انتهاء الاشتراك.

### للمدرب (Admin)
- **لوحة تحكم** بإحصائيات حقيقية، و**تنبيه بالمشتركين الذين ينتهي اشتراكهم خلال أسبوع** مع زر تجديد سريع.
- **إدارة المشتركين**: إضافة، تعديل، تجديد، حذف، بحث وفلترة (حسب الهدف / منتهي / ينتهي قريباً).
- **إدارة الجدول الأسبوعي** لكل نوع اشتراك، مع روابط فيديو يوتيوب.
- **إدارة خطط التغذية**.
- **إدارة المنتجات** والمخزون.
- **إدارة الطلبات**: قيد الانتظار ← مؤكد ← تم التوصيل (أو ملغي). **المخزون يُخصم تلقائياً** عند الطلب ويُعاد عند الإلغاء.
- **الرد على تذاكر الدعم**.
- **الإعدادات**: تغيير كلمة المرور، تعديل الملف التعريفي للمدرب، إيقاف التسجيل، وضع صيانة للمتجر، اختيار العملة.
- **نسخة احتياطية** كاملة لقاعدة البيانات بصيغة SQL.

---

## 🛠️ التقنيات

| الجزء | التقنية |
|---|---|
| الخادم | PHP 8.1+ (mysqli + prepared statements) |
| قاعدة البيانات | MySQL / MariaDB بترميز `utf8mb4` |
| الواجهة | HTML + CSS (RTL) + JavaScript |
| الرسوم البيانية | [Chart.js](https://www.chartjs.org/) |
| بيئة التشغيل | XAMPP |

---

## 🚀 طريقة التشغيل

1. ثبّت [XAMPP](https://www.apachefriends.org/) (PHP 8.1 أو أحدث) وشغّل **Apache** و **MySQL** من لوحة التحكم.
2. انسخ مجلد المشروع إلى:
   ```
   C:\xampp\htdocs\GYM_PROJECT
   ```
3. افتح phpMyAdmin على `http://localhost/phpmyadmin` ثم:
   - **Import** ← اختر `database/schema.sql` (ينشئ قاعدة البيانات `gym_db` وكل الجداول).
   - (اختياري) **Import** ← `database/seed.sql` لإضافة جداول تمارين ووجبات ومنتجات تجريبية.

   أو من سطر الأوامر:
   ```bash
   C:\xampp\mysql\bin\mysql -u root < database/schema.sql
   C:\xampp\mysql\bin\mysql -u root < database/seed.sql
   ```
4. افتح المتصفح على: `http://localhost/GYM_PROJECT/`

> ⚠️ استيراد `schema.sql` يحذف الجداول الموجودة ويعيد إنشاءها. خذ نسخة احتياطية أولاً إذا كانت لديك بيانات.

### حساب المدرب

| اسم المستخدم | كلمة المرور الأولية |
|---|---|
| `admin` | `admin123` |

كلمة المرور الأولية مخزّنة في قاعدة البيانات **مشفّرة فقط**، والنظام **يجبرك على تغييرها** عند أول دخول قبل استخدام لوحة التحكم.

### إعدادات الاتصال

القيم الافتراضية في `database/config.php` تناسب XAMPP (`root` بدون كلمة مرور). يمكن تغييرها بمتغيرات البيئة:
`GYM_DB_HOST`, `GYM_DB_PORT`, `GYM_DB_USER`, `GYM_DB_PASS`, `GYM_DB_NAME`.

---

## 📁 هيكل المشروع

```
GYM_PROJECT/
├── index.php                 الصفحة الترحيبية
├── database/
│   ├── config.php            الاتصال + الجلسة + فحص CSRF (يُستدعى في كل صفحة)
│   ├── schema.sql            كل الجداول (المكان الوحيد لتعريف قاعدة البيانات)
│   └── seed.sql              بيانات تجريبية اختيارية
├── includes/
│   ├── functions.php         الدوال المشتركة والثوابت (الأهداف، الأيام، الحالات…)
│   ├── header.php            رأس الصفحة <head>
│   ├── sidebar.php           القائمة الجانبية (للمشترك والمدرب)
│   └── footer.php            نهاية الصفحة
├── user/                     صفحات المشترك
│   ├── Login.php  Register.php  Logout.php
│   ├── Home.php  Training.php  Level.php  Store.php
│   ├── Coach.php  Support.php  Settings.php
│   └── style/main.css
├── admin/                    لوحة تحكم المدرب
│   ├── Dashboard.php  SubscriberM.php  Workouts.php  NPM.php
│   ├── StoreManagement.php  Orders.php  Tickets.php
│   ├── ASettings.php  Backup.php  AdminLogout.php
│   └── style/admin.css
└── docs/screenshots/         صور README
```

---

## 🗄️ قاعدة البيانات

| الجدول | الوصف |
|---|---|
| `subscribers` | المشتركون + نوع الاشتراك + تاريخ البداية والنهاية |
| `Admin` | حساب المدرب (كلمة مرور مشفّرة) + ملفه التعريفي |
| `system_settings` | إعدادات التسجيل والمتجر والعملة |
| `WorkoutPlans` | التمارين لكل نوع اشتراك ولكل يوم من الأسبوع |
| `nutrition_plans` | الوجبات لكل نوع اشتراك (لكل الأيام أو ليوم محدد) |
| `Progress` | قياسات المشترك (الوزن، الدهون، الخصر) |
| `Products` | منتجات المتجر والمخزون |
| `Sales` | الطلبات وحالتها |
| `reviews` | تقييمات المدرب (تقييم واحد لكل مشترك) |
| `support_tickets` | تذاكر الدعم وردود المدرب |

الأهداف موحّدة في كل الجداول والصفحات بثلاث قيم فقط: `fitness` (لياقة)، `bulking` (تضخيم)، `shredding` (تنشيف).

---

## 🔒 الأمان

- كل الاستعلامات بـ **Prepared Statements** (حماية من SQL Injection).
- كلمات المرور مشفّرة بـ `password_hash()`، ولا توجد أي كلمة مرور مكتوبة في الكود.
- `session_regenerate_id(true)` بعد تسجيل الدخول (حماية من Session Fixation).
- كل نموذج POST محمي بـ **CSRF token**، والحذف يتم بـ POST فقط (لا يوجد حذف عبر رابط GET).
- كل المخرجات تمر عبر `htmlspecialchars()` (حماية من XSS).
- طلبات المتجر تُنفّذ داخل **Transaction** مع قفل الصف (`FOR UPDATE`) حتى لا يُباع نفس المخزون مرتين.
- المجلدات الداخلية (`includes/` و `database/`) والملفات المخفية محجوبة عن المتصفح بملفات `.htaccess`.
- الأخطاء تُسجَّل في سجل الخادم ولا تُعرض للزائر؛ يرى رسالة عامة فقط.

---

## 💾 النسخ الاحتياطي والاسترجاع

من **الإعدادات ← تحميل نسخة احتياطية** يُحمَّل ملف `.sql` يحتوي كل الجداول (البنية والبيانات).
للاسترجاع: phpMyAdmin ← `gym_db` ← **Import** ← الملف. الملف يعطّل فحص المفاتيح الأجنبية أثناء الاسترجاع (`SET FOREIGN_KEY_CHECKS = 0`) ثم يعيد تفعيله.

---

## 📄 الترخيص

المشروع منشور بترخيص [MIT](LICENSE).
