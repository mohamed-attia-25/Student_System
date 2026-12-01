# دليل مشروع Student System

هذا الدليل يصف ملفات التطبيق ومكوّناته كما هي في مساحة العمل وقت إعداد الدليل. هو مرجع تسليم لمطور جديد، وليس وصفًا لملفات Laravel الموجودة داخل `vendor` أو حزم JavaScript داخل `node_modules`.

## 1. نظرة عامة

- **النوع:** تطبيق Laravel لإدارة بيانات الطلاب والمدرسين والأقسام والمواد، مع تسجيل دخول وصلاحيات مبنية على الدور.
- **الإصدارات المعلنة:** PHP `^8.3`، Laravel `^13.17`، وواجهة مبنية بـ Vite وTailwind CSS وAlpine.js. راجع `composer.json` و`package.json`.
- **قاعدة البيانات المحلية:** SQLite في `database/database.sqlite` افتراضيًا.
- **الأدوار المستخدمة:** `admin`، `teacher`، `student`، `parent`. الدور الافتراضي للمستخدم الجديد هو `student`.
- **نقطة الدخول:** `public/index.php`، ثم `bootstrap/app.php`، ثم تعريف المسارات في `routes/web.php` و`routes/auth.php`.
- **أصول الواجهة:** `resources/css/app.css` و`resources/js/app.js`، وتُبنى إلى `public/build`.

## 2. تشغيل المشروع وأوامر مفيدة

```powershell
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan serve
```

أثناء التطوير يمكن تشغيل `npm run dev` في نافذة منفصلة، ولإنشاء الأصول استخدم `npm run build`. لعرض المسارات استخدم `php artisan route:list`، ولحالة الـ migrations استخدم `php artisan migrate:status`، والاختبارات باستخدام `php artisan test`.

تُضبط البيئة محليًا في `.env`؛ لا تنسخ هذا الملف أو مفاتيحه/قيمه إلى مستندات عامة أو مستودع. أسماء الإعدادات العامة موجودة في `.env.example`.

## 3. قاعدة البيانات والجداول

يوجد **6 ملفات migrations**. تنشئ هذه الملفات 12 جدولًا للتطبيق والبنية التحتية؛ ويضيف Laravel أيضًا جدول `migrations` لتسجيل ما تم تشغيله.

| الجدول | الأعمدة المعرّفة في migrations | الغرض |
|---|---|---|
| `users` | `id`, `name`, `first_name`, `second_name`, `third_name`, `fourth_name`, `birth_date`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `is_active`, `created_at`, `updated_at` | الحسابات والهوية والدور وحالة التفعيل. `email` فريد، و`role` افتراضيه `student`، و`is_active` افتراضيه `true`. |
| `password_reset_tokens` | `email`, `token`, `created_at` | رموز استعادة كلمة المرور؛ `email` هو المفتاح الأساسي. |
| `sessions` | `id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity` | جلسات المستخدمين؛ `user_id` اختياري ومفهرس. |
| `cache` | `key`, `value`, `expiration` | التخزين المؤقت على قاعدة البيانات. |
| `cache_locks` | `key`, `owner`, `expiration` | أقفال التخزين المؤقت. |
| `jobs` | `id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` | طابور المهام. |
| `job_batches` | `id`, `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at` | بيانات دفعات المهام. |
| `failed_jobs` | `id`, `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` | المهام التي فشل تنفيذها. |
| `subjects` | `id`, `name`, `code`, `description`, `created_by_id`, `created_by_name`, `created_by_email`, `created_by_role`, `updated_by_id`, `updated_by_name`, `updated_by_email`, `updated_by_role`, `created_at`, `updated_at` | المواد الدراسية، وبيانات منشئ/آخر معدّل المادة محفوظة كحقول تدقيق. `code` فريد. |
| `departments` | `id`, `name`, `created_at`, `updated_at` | الأقسام؛ `name` فريد. |
| `specializations` | `id`, `department_id`, `name`, `created_at`, `updated_at` | تخصصات كل قسم؛ قيد فريد مركب على (`department_id`, `name`). حذف القسم يحذف تخصصاته. |
| `teachers` | `id`, `user_id`, `teacher_code`, `phone`, `gender`, `department_id`, `specialization_id`, `qualification`, `hire_date`, `status`, `address`, `emergency_contact`, `notes`, `created_at`, `updated_at` | بيانات العمل للمدرس المرتبطة بحساب مستخدم. `user_id` و`teacher_code` فريدان؛ حذف المستخدم يحذف سجل المدرس، وحذف القسم/التخصص يضع العلاقة المقابلة إلى `null`. |

### علاقات الموديلات

- `User` لديه `Teacher` واحد عبر `teachers.user_id`.
- `Department` لديه عدة `Specialization` وعدة `Teacher`.
- `Specialization` يتبع `Department`.
- `Teacher` يتبع `User` و`Department` و`Specialization`.
- لا توجد migrations أو موديلات حاليًا لجدولي `students` أو `parents`؛ صفحاتهم ومسارات CRUD موجودة جزئيًا فقط.

### ملفات migrations بالترتيب

1. `database/migrations/0001_01_01_000000_create_users_table.php`: ينشئ `users` و`password_reset_tokens` و`sessions`.
2. `database/migrations/0001_01_01_000001_create_cache_table.php`: ينشئ `cache` و`cache_locks`.
3. `database/migrations/0001_01_01_000002_create_jobs_table.php`: ينشئ `jobs` و`job_batches` و`failed_jobs`.
4. `database/migrations/2026_10_23_005124_add_role_and_is_active_to_users_table.php`: يضيف `role` و`is_active` إلى `users`. دالة `down()` الحالية لا تحذف العمودين، لذلك التراجع عن هذه migration غير مكتمل.
5. `database/migrations/2026_10_23_220145_create_subjects_table.php`: ينشئ `subjects`.
6. `database/migrations/2026_11_02_003830_create_teachers_table.php`: ينشئ `departments` ثم `specializations` ثم `teachers`. لا توجد ملفات مستقلة لإنشاء جدولي الأقسام والتخصصات؛ تعريفهما موجود داخل ملف المدرسين.

حالة قاعدة البيانات المحلية عند إعداد هذا الدليل أظهرت أن الـ migrations الست كلها منفذة. `database/database.sqlite` ملف بيانات محلي وليس مصدر تعريف المخطط.

## 4. ملفات التطبيق والمنطق (PHP)

### Controllers

| الملف | الوظيفة / الدوال | المتغيرات المحلية أو المعاملات الظاهرة |
|---|---|---|
| `app/Http/Controllers/Controller.php` | Controller أساسي لبقية المتحكمات. | لا توجد متغيرات خاصة ظاهرة. |
| `app/Http/Controllers/DashboardController.php` | `adminDashboard`, `teacherDashboard`, `studentDashboard`, `parentDashboard`: يعرض لوحات الأدوار؛ لوحة المدير تحمّل المستخدمين والمدرسين والمواد. | `$admins`, `$subjects`, `$teachers` |
| `app/Http/Controllers/AdminController.php` | `index`, `show`, `create`, `store`, `edit`, `update`, `destroy`, `ensureAdmin`: إدارة حسابات المديرين والتحقق من الدور. | `$admin`, `$admins`, `$q`, `$request`, `$search`, `$user`, `$valid` |
| `app/Http/Controllers/TeacherController.php` | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`: إدارة ملف المدرس والحساب المرتبط، التصفية والبحث وحالة الدخول. | `$back`, `$d`, `$departments`, `$isIndex`, `$prev`, `$q`, `$query`, `$request`, `$s`, `$search`, `$status`, `$teacher`, `$teachers`, `$u`, `$user`, `$userData`, `$valid` |
| `app/Http/Controllers/DepartmentController.php` | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`: CRUD للأقسام، بحث/ترقيم، وإدارة بيانات الرجوع للصفحات. | `$back`, `$department`, `$departments`, `$isIndex`, `$prev`, `$q`, `$query`, `$request`, `$s`, `$search`, `$valid` |
| `app/Http/Controllers/SpecializationController.php` | `store`, `update`, `destroy`: إنشاء وتعديل وحذف تخصص تابع لقسم، مع تحقق كلمة المرور الحالية. | `$department`, `$request`, `$specialization`, `$valid` |
| `app/Http/Controllers/Admin/SubjectController.php` | `index`, `show`, `create`, `store`, `edit`, `update`, `destroy`: إدارة المواد وبحثها وتسجيل بيانات المنشئ/المعدّل. | `$q`, `$query`, `$request`, `$search`, `$subject`, `$subjects`, `$user`, `$valid` |
| `app/Http/Controllers/ParentController.php` | `index`, `create` يعرضان الصفحات؛ `store`, `show`, `edit`, `update`, `destroy` غير منفذة بعد. | `$id`, `$request` |
| `app/Http/Controllers/StudentController.php` | `index`, `create` يعرضان الصفحات؛ `store`, `show`, `edit`, `update`, `destroy` غير منفذة بعد. | `$id`, `$request` |
| `app/Http/Controllers/ProfileController.php` | عرض وتحديث الملف الشخصي وحذف الحساب؛ يمنع حذف المدير الرئيسي. | `$request`, `$user` |

### تسجيل الدخول والطلبات وMiddleware

| الملف | المحتوى |
|---|---|
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | `create`, `store`, `destroy`: نموذج الدخول، تسجيل الدخول، وإنهاء الجلسة. المتغير: `$request`. |
| `app/Http/Controllers/Auth/ConfirmablePasswordController.php` | `show`, `store`: عرض/تأكيد كلمة المرور الحالية. المتغير: `$request`. |
| `app/Http/Controllers/Auth/EmailVerificationNotificationController.php` | `store`: إعادة إرسال رسالة التحقق. المتغير: `$request`. |
| `app/Http/Controllers/Auth/EmailVerificationPromptController.php` | `__invoke`: يوجّه المستخدم لتأكيد بريده. المتغير: `$request`. |
| `app/Http/Controllers/Auth/NewPasswordController.php` | `create`, `store`: عرض نموذج وتطبيق كلمة مرور جديدة. المتغيرات: `$request`, `$status`, `$user`. |
| `app/Http/Controllers/Auth/PasswordController.php` | `update`: تغيير كلمة المرور للمستخدم المسجل. المتغيرات: `$request`, `$validated`. |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php` | `create`, `store`: طلب رابط إعادة تعيين كلمة المرور. المتغيرات: `$request`, `$status`. |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | `create`, `store`: التسجيل. المتغيرات: `$request`, `$user`. |
| `app/Http/Controllers/Auth/VerifyEmailController.php` | `__invoke`: تنفيذ رابط التحقق الموقّع. المتغير: `$request`. |
| `app/Http/Requests/Auth/LoginRequest.php` | تحقق الدخول، المصادقة، منع التخمين المتكرر وتكوين مفتاح التحديد. الدوال: `authorize`, `rules`, `authenticate`, `ensureIsNotRateLimited`, `throttleKey`. المتغيرات: `$seconds`, `$this`, `$user`. |
| `app/Http/Requests/ProfileUpdateRequest.php` | قواعد تحقق الاسم والبريد، مع استثناء بريد المستخدم الحالي من شرط التفرد. الدالة: `rules`. المتغيرات: `$attribute`, `$fail`, `$this`, `$user`, `$value`. |
| `app/Http/Middleware/EnsureUserHasRole.php` | يتحقق من تسجيل الدخول والتفعيل ومن أن `role` ضمن الأدوار المطلوبة؛ يرفض غير المصرح. الدالة `handle`; المتغيرات: `$next`, `$request`, `$roles`. |
| `app/Http/Middleware/EnsureUserIsActive.php` | Middleware مضاف إلى مجموعة web؛ ينهي جلسة المستخدم غير النشط ويرجعه للدخول مع رسالة خطأ. الدالة `handle`; المتغيرات: `$next`, `$request`, `$user`. |
| `app/Http/Middleware/EnsureUserIsSuperAdmin.php` | يسمح فقط للمستخدم الذي يطابق `User::isSuperAdmin()`. الدالة `handle`; المتغيرات: `$next`, `$request`, `$user`. |

### Models وبياناتها

| الملف | الجدول والحقول/الثوابت والعلاقات |
|---|---|
| `app/Models/User.php` | `users`. الحقول القابلة للتعبئة عبر Attribute `Fillable`: `name`, `first_name`, `second_name`, `third_name`, `fourth_name`, `birth_date`, `email`, `password`, `role`, `is_active`. المخفية: `password`, `remember_token`. casts: `email_verified_at` إلى datetime، `password` إلى hashed، `birth_date` إلى date، `is_active` إلى boolean. العلاقات/الدوال: `teacher()`, `isTeacher()`, `isSuperAdmin()`. |
| `app/Models/Teacher.php` | `teachers`. `guarded = ['id']`. الثوابت: `STATUSES` = `active`, `on_leave`, `resigned`, `dismissed`, `missing`, `retired`؛ `QUALIFICATIONS` = `Bachelor`, `Master`, `Doctorate`. cast لـ`hire_date` إلى date. يولّد `teacher_code` تلقائيًا بالشكل `T-######` عند الإنشاء إن لم يُحدد. العلاقات: `user()`, `department()`, `specialization()`. |
| `app/Models/Department.php` | `departments`. `$fillable = ['name']`. العلاقات: `specializations()` مرتبة بالاسم، و`teachers()`. |
| `app/Models/Specialization.php` | `specializations`. `$fillable = ['department_id', 'name']`. العلاقة: `department()`. |
| `app/Models/Subject.php` | `subjects`. الحقول القابلة للتعبئة: `name`, `code`, `description`, `created_by_id`, `created_by_name`, `created_by_email`, `created_by_role`, `updated_by_id`, `updated_by_name`, `updated_by_email`, `updated_by_role`. |

### بقية ملفات `app/`

- `app/Providers/AppServiceProvider.php`: موضع تسجيل وتهيئة خدمات التطبيق؛ `register()` و`boot()` فارغتان حاليًا.
- `app/View/Components/AppLayout.php`: مكوّن يعرض `layouts.app` عبر `render()`.
- `app/View/Components/GuestLayout.php`: مكوّن يعرض `layouts.guest` عبر `render()`.
- `database/factories/UserFactory.php`: `definition()` ينشئ بيانات مستخدم اختبارية و`unverified()` ينشئ مستخدمًا غير موثق. المتغيرات: `$attributes`, `$password`, `$this`.
- متغيرات مشتركة تظهر في PHP: `$this` (كائن السياق)، و`$table` في closures الخاصة بالـ migrations؛ بقية المتغيرات الخاصة بكل Controller/Middleware/Request موضحة في الجداول أعلاه.

## 5. المسارات والصلاحيات

- `routes/web.php`: الصفحة `/`، لوحة `/dashboard` بحسب الدور، الملف الشخصي، ومجموعات CRUD للمديرين والمدرسين والمواد والآباء والطلاب والأقسام والتخصصات.
- `routes/auth.php`: التسجيل والدخول والخروج والتحقق من البريد وتأكيد كلمة المرور واستعادتها.
- `routes/console.php`: تعريف أوامر Artisan المخصصة؛ لا يحتوي أوامر تطبيقية مخصصة حاليًا.
- `bootstrap/app.php`: يحمّل ملفات المسارات، يعرّف aliases `role` و`super`، ويضيف `EnsureUserIsActive` إلى web middleware.
- `role:admin` يحمي إدارة المدرسين والمواد والآباء والطلاب والأقسام. مجموعة `super` تحمي إنشاء/تعديل/حذف المديرين؛ عرض قائمة المديرين وتفاصيلهم متاح للمدير العادي.
- `/dashboard` يتطلب `auth` و`verified` ثم يوجّه حسب `User.role`.
- تم تسجيل تعريف POST لـ`departments/{department}/specializations` مرتين في `routes/web.php` بالاسم نفسه `departments.specializations.store`؛ راجع الملف قبل تعديل مسار التخصص.
- المسارات المعروضة بواسطة `php artisan route:list` في هذه البيئة: 66 مسارًا.

## 6. صفحات Blade وبياناتها

المتغيرات أدناه هي أسماء `$variables` التي ظهرت في كل قالب عند الفحص؛ قد تأتي من Controller أو مكوّن Blade أو من سياق Blade العام. أوامر `@csrf` و`@method` تُستخدم عادةً في النماذج.

### الإدارة

| الملف | ما تعرضه الصفحة | متغيرات Blade |
|---|---|---|
| `resources/views/admin/dashboard.blade.php` | لوحة المدير وإحصاءات النظام وروابطها. | `$emoji`, `$name`, `$stat`, `$stats`, `$title`, `$user` |
| `resources/views/admin/index.blade.php` | قائمة المديرين والبحث والإجراءات. | `$admin`, `$admins`, `$fullName`, `$loop`, `$message`, `$search` |
| `resources/views/admin/create.blade.php` | نموذج إنشاء مدير. | `$err`, `$f`, `$input`, `$l`, `$label`, `$message`, `$opt` |
| `resources/views/admin/edit.blade.php` | نموذج تعديل مدير وحقول التاريخ/الدور. | `$admin`, `$dateVal`, `$err`, `$f`, `$input`, `$l`, `$label`, `$message`, `$opt` |
| `resources/views/admin/show.blade.php` | تفاصيل المدير وإجراءات المدير الرئيسي. | `$admin`, `$fullName`, `$isSuper`, `$message` |

### الأقسام والتخصصات

| الملف | ما تعرضه الصفحة | متغيرات Blade |
|---|---|---|
| `resources/views/departments/index.blade.php` | قائمة الأقسام، البحث، التخصصات، ونماذج الإدارة. | `$back`, `$department`, `$departments`, `$errors`, `$message`, `$search`, `$spec` |
| `resources/views/departments/create.blade.php` | نموذج إضافة قسم. | `$message` |
| `resources/views/departments/edit.blade.php` | تعديل القسم وعرض تخصصاته. | `$back`, `$department`, `$message`, `$spec` |
| `resources/views/departments/show.blade.php` | تفاصيل قسمه وتخصصاته. | `$back`, `$department`, `$message`, `$spec` |

### المدرسون والمواد

| الملف | ما تعرضه الصفحة | متغيرات Blade |
|---|---|---|
| `resources/views/teacher/index.blade.php` | قائمة المدرسين والبحث والتصفية حسب الحالة. | `$filtered`, `$fullName`, `$label`, `$loop`, `$message`, `$search`, `$status`, `$statusColors`, `$teacher`, `$teachers`, `$u`, `$value` |
| `resources/views/teacher/create.blade.php` | نموذج حساب/ملف مدرس، القسم والتخصص والبيانات المهنية. | `$backUrl`, `$d`, `$departments`, `$deptData`, `$err`, `$errors`, `$input`, `$label`, `$message`, `$opt`, `$q`, `$s` |
| `resources/views/teacher/edit.blade.php` | تعديل حساب وبيانات المدرس. | `$back`, `$d`, `$dateVal`, `$departments`, `$deptData`, `$err`, `$errors`, `$input`, `$label`, `$message`, `$opt`, `$q`, `$s`, `$teacher`, `$text`, `$user`, `$value` |
| `resources/views/teacher/show.blade.php` | تفاصيل الحساب والبيانات الشخصية/الوظيفية. | `$back`, `$badge`, `$d`, `$date`, `$fullName`, `$message`, `$personal`, `$row`, `$statusLabel`, `$teacher`, `$user`, `$v`, `$val`, `$work` |
| `resources/views/teacher/dashboard.blade.php` | لوحة المدرس. | `$emoji`, `$link`, `$stat`, `$stats`, `$title` |
| `resources/views/subjects/index.blade.php` | قائمة المواد والبحث وإجراءاتها. | `$loop`, `$search`, `$subject`, `$subjects` |
| `resources/views/subjects/create.blade.php` | نموذج إضافة مادة. | `$backUrl`, `$message` |
| `resources/views/subjects/edit.blade.php` | نموذج تعديل المادة. | `$message`, `$subject` |
| `resources/views/subjects/show.blade.php` | تفاصيل المادة وسجل الإنشاء/التعديل. | `$subject` |

### الطالب وولي الأمر والملف الشخصي

| الملف | ما تعرضه الصفحة | متغيرات Blade |
|---|---|---|
| `resources/views/student/dashboard.blade.php` | لوحة الطالب. | `$emoji`, `$link`, `$stat`, `$stats`, `$title` |
| `resources/views/student/index.blade.php` | صفحة قائمة الطلاب؛ Controller الحالي يعرضها دون بيانات. | لا توجد متغيرات ظاهرة. |
| `resources/views/student/create.blade.php` | صفحة إنشاء طالب؛ Controller الحالي يعرضها دون منطق حفظ. | لا توجد متغيرات ظاهرة. |
| `resources/views/parent/dashboard.blade.php` | لوحة ولي الأمر. | `$emoji`, `$link`, `$stat`, `$stats`, `$title` |
| `resources/views/parent/index.blade.php` | صفحة قائمة أولياء الأمور؛ Controller الحالي يعرضها دون بيانات. | لا توجد متغيرات ظاهرة. |
| `resources/views/parent/create.blade.php` | صفحة إنشاء ولي أمر؛ Controller الحالي يعرضها دون منطق حفظ. | لا توجد متغيرات ظاهرة. |
| `resources/views/profile/edit.blade.php` | صفحة الملف الشخصي وتضم أجزاء التعديل والحذف. | لا توجد متغيرات صريحة ظاهرة في الملف الرئيسي. |
| `resources/views/profile/partials/update-profile-information-form.blade.php` | نموذج تحديث الاسم والبريد. | `$errors`, `$user` |
| `resources/views/profile/partials/update-password-form.blade.php` | نموذج تغيير كلمة المرور. | `$errors` |
| `resources/views/profile/partials/delete-user-form.blade.php` | نموذج حذف الحساب مع تأكيد. | `$dispatch`, `$errors` |

### المصادقة والمكوّنات والتخطيطات

| الملف | المحتوى | متغيرات Blade |
|---|---|---|
| `resources/views/auth/login.blade.php` | نموذج تسجيل الدخول. | `$errors` |
| `resources/views/auth/register.blade.php` | نموذج التسجيل. | `$errors` |
| `resources/views/auth/forgot-password.blade.php` | نموذج طلب رابط إعادة التعيين. | `$errors` |
| `resources/views/auth/reset-password.blade.php` | نموذج تعيين كلمة مرور جديدة. | `$errors`, `$request` |
| `resources/views/auth/confirm-password.blade.php` | نموذج تأكيد كلمة المرور. | `$errors` |
| `resources/views/auth/verify-email.blade.php` | رسالة وإجراء تأكيد البريد. | لا توجد متغيرات صريحة ظاهرة. |
| `resources/views/layouts/app.blade.php` | غلاف الصفحات المسجلة الدخول ويضم التنقل. | `$header`, `$slot` |
| `resources/views/layouts/guest.blade.php` | غلاف صفحات الزوار/الدخول. | `$slot` |
| `resources/views/layouts/navigation.blade.php` | قائمة التنقل والروابط المعتمدة على دور المستخدم. | `$emoji`, `$isAdmin`, `$l`, `$label`, `$manageActive`, `$manageLinks`, `$pattern`, `$route` |
| `resources/views/components/application-logo.blade.php` | شعار التطبيق. | لا توجد متغيرات صريحة ظاهرة. |
| `resources/views/components/auth-session-status.blade.php` | عرض حالة/رسالة جلسة المصادقة. | `$attributes`, `$status` |
| `resources/views/components/auth-split.blade.php` | مكوّن قالب مقسوم لصفحات الدخول، بخصائص العنوان والوصف والميزات. | `$feature`, `$slot`, `$subtitle`, `$title` |
| `resources/views/components/danger-button.blade.php` | زر إجراء خطر. | `$attributes`, `$slot` |
| `resources/views/components/dropdown-link.blade.php` | رابط داخل قائمة منسدلة. | `$attributes`, `$slot` |
| `resources/views/components/dropdown.blade.php` | قائمة منسدلة ومواضعها وأحجامها. | `$align`, `$alignmentClasses`, `$content`, `$contentClasses`, `$trigger`, `$width` |
| `resources/views/components/input-error.blade.php` | عرض أخطاء حقول النموذج. | `$attributes`, `$message`, `$messages` |
| `resources/views/components/input-label.blade.php` | تسمية حقل إدخال. | `$attributes`, `$slot`, `$value` |
| `resources/views/components/modal.blade.php` | نافذة حوار تتحكم بها Alpine. | `$attributes`, `$el`, `$event`, `$maxWidth`, `$name`, `$show`, `$slot`, `$watch` |
| `resources/views/components/nav-link.blade.php` | رابط تنقل مع حالة نشطة. | `$active`, `$attributes`, `$classes`, `$slot` |
| `resources/views/components/primary-button.blade.php` | زر أساسي. | `$attributes`, `$slot` |
| `resources/views/components/responsive-nav-link.blade.php` | رابط تنقل للشاشات الصغيرة. | `$active`, `$attributes`, `$classes`, `$slot` |
| `resources/views/components/secondary-button.blade.php` | زر ثانوي. | `$attributes`, `$slot` |
| `resources/views/components/text-input.blade.php` | عنصر إدخال نصي مع دعم التعطيل. | `$attributes`, `$disabled` |
| `resources/views/welcome.blade.php` | صفحة Laravel الترحيبية الافتراضية. | لا توجد متغيرات صريحة ظاهرة. |

## 7. الأصول والإعدادات وبقية الملفات

### ملفات الجذر

| الملف | الغرض |
|---|---|
| `artisan` | واجهة أوامر Laravel. |
| `composer.json`, `composer.lock` | حزم PHP وإصداراتها المقفلة وأوامر Composer. |
| `package.json`, `package-lock.json` | حزم الواجهة وأوامر Vite. |
| `phpunit.xml` | إعداد مجموعتي اختبارات Unit وFeature وبيئة SQLite داخل الذاكرة. |
| `vite.config.js` | مدخلات بناء CSS وJS وإعادة تحميل ملفات الواجهة. |
| `tailwind.config.js`, `postcss.config.js` | إعداد Tailwind وForms وPostCSS/Autoprefixer. |
| `.env.example` | أسماء إعدادات البيئة الافتراضية؛ لا يحتوي إعدادات البيئة المحلية السرية. |
| `.editorconfig`, `.gitattributes`, `.gitignore`, `.npmrc` | تنسيق المحررات، Git، الملفات المستثناة، وإعداد npm. |
| `README.md` | README قالب Laravel الافتراضي، وليس شرحًا مخصصًا كاملًا للنظام. |
| `AGENTS.md`, `CLAUDE.md`, `boost.json`, `.mcp.json` | إرشادات/تهيئة أدوات المساعدة والتطوير. |
| `PROJECT_GUIDE_AR.md` | هذا الدليل المرجعي. |

### الإعداد والتشغيل

- `bootstrap/providers.php`: قائمة مزودي التطبيق.
- `config/app.php`: اسم التطبيق والبيئة والمنطقة الزمنية واللغة ومفتاح تشفير التطبيق وبريد المدير الرئيسي عبر `SUPER_ADMIN_EMAIL`.
- `config/auth.php`: guard الويب وموديل المستخدم وإعداد إعادة تعيين كلمة المرور.
- `config/database.php`: إعداد SQLite وMySQL وMariaDB وPostgreSQL وSQL Server وRedis.
- `config/cache.php`: مخازن التخزين المؤقت.
- `config/filesystems.php`: الأقراص ومسارات التخزين.
- `config/logging.php`: قنوات السجلات.
- `config/mail.php`: إعداد البريد.
- `config/queue.php`: إعداد طوابير المهام.
- `config/session.php`: إعداد الجلسات.
- `config/services.php`: إعدادات خدمات الطرف الثالث.
- `database/factories/UserFactory.php`: إنشاء مستخدمين وهميين للاختبار؛ الدوال `definition()` و`unverified()`.
- `database/seeders/AdminUserSeeder.php`: إنشاء/تهيئة حساب المدير الرئيسي.
- `database/seeders/DatabaseSeeder.php`: نقطة تشغيل seeders.
- `database/.gitignore`: قواعد ملفات قاعدة البيانات التي يتجاهلها Git.

### الأصول العامة والواجهة

- `resources/css/app.css`: توجيهات Tailwind الأساسية.
- `resources/js/app.js`: تحميل Alpine.js وربطه بـ`window.Alpine` ثم تشغيله.
- `public/index.php`: نقطة استقبال طلبات الويب.
- `public/.htaccess`: توجيه طلبات Apache إلى Laravel.
- `public/robots.txt`: قواعد زواحف المواقع.
- `public/favicon.ico`: أيقونة الموقع.
- `public/images/student-svgrepo-com.svg`: صورة SVG للطالب.
- `public/build/manifest.json`, `public/build/assets/app--SPIPhLt.css`, `public/build/assets/app-RtO928pj.js`: مخرجات Vite الحالية؛ أسماء ملفات CSS/JS ذات hash تتغير عند إعادة البناء.
- `public/hot`: ملف تشغيل التطوير الخاص بـVite إن وُجد؛ ملف تشغيلي وليس مصدرًا.

### الاختبارات الحالية

- `tests/TestCase.php`: أساس اختبارات التطبيق.
- `tests/Feature/ExampleTest.php`: يتحقق من نجاح الصفحة الرئيسية. المتغيرات: `$response`, `$this`.
- `tests/Unit/ExampleTest.php`: اختبار Unit بسيط. المتغير: `$this`.
- `tests/Feature/ProfileTest.php`: عرض/تعديل الملف الشخصي، حالة تحقق البريد، حذف الحساب والتحقق من كلمة المرور. المتغيرات: `$response`, `$this`, `$user`.
- `tests/Feature/Auth/AuthenticationTest.php`: سلوك تسجيل الدخول. المتغيرات: `$response`, `$this`, `$user`.
- `tests/Feature/Auth/EmailVerificationTest.php`: التحقق من البريد. المتغيرات: `$response`, `$this`, `$user`, `$verificationUrl`.
- `tests/Feature/Auth/PasswordConfirmationTest.php`: تأكيد كلمة المرور. المتغيرات: `$response`, `$this`, `$user`.
- `tests/Feature/Auth/PasswordResetTest.php`: استعادة كلمة المرور. المتغيرات: `$notification`, `$response`, `$this`, `$user`.
- `tests/Feature/Auth/PasswordUpdateTest.php`: تحديث كلمة المرور. المتغيرات: `$response`, `$this`, `$user`.
- `tests/Feature/Auth/RegistrationTest.php`: التسجيل. المتغيرات: `$response`, `$this`.

### أسماء إعدادات البيئة

الأسماء الموجودة في `.env.example`، بالإضافة إلى الإعدادين المخصصين المستخدمين في `config/app.php`:

`APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `APP_MAINTENANCE_STORE`, `BCRYPT_ROUNDS`, `LOG_CHANNEL`, `LOG_STACK`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_LEVEL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DOMAIN`, `QUEUE_CONNECTION`, `CACHE_STORE`, `MEMCACHED_HOST`, `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`, `VITE_APP_NAME`, `APP_TIMEZONE`, `SUPER_ADMIN_EMAIL`.

قد يحتوي ملف `.env` المحلي على مفاتيح/قيم إضافية أو سرية؛ لا يتضمن هذا الدليل قيمًا من ذلك الملف.

## 8. ملاحظات مهمة قبل استكمال التطوير

1. `ParentController` و`StudentController` بهما عمليات القراءة الأولية فقط؛ عمليات الحفظ والعرض والتعديل والحذف ما زالت فارغة، ولا يوجد نموذج/جدول لهذين الكيانين.
2. الإدارة الفعلية للطلاب وأولياء الأمور غير مكتملة حتى لو أنشأت `Route::resource` مسارات CRUD لهما.
3. قسم `down()` في migration إضافة `role` و`is_active` لا يعكس التعديل، فينبغي إصلاحه في تغيير مستقل قبل الاعتماد على rollback.
4. تكرار مسار إنشاء التخصص في `routes/web.php` يستحق التنظيف لتجنب التباس تعريفات المسارات.
5. ملفات `storage/`, `bootstrap/cache/`, `public/build/`, `node_modules/`, `vendor/` وقاعدة البيانات المحلية بيانات تشغيل/اعتماديات أو ملفات مولّدة؛ ليست مصادر توثيق للمنطق ولا يلزم نسخها للتسليم البرمجي.
6. أسماء الحقول في هذا الدليل مأخوذة من migrations والموديلات الموجودة، أما البنية الفعلية لقاعدة البيانات فتتوقف على migrations المنفذة على البيئة المستهدفة.
