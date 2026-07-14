# 🏫 نظام إدارة المدرسة

## School Management System

## إعداد الطالب: سعد ناصر سعد الغزاوي

---
## رابط الجيت هب  https://github.com/ialgoul-blip/school_management/upload

## 📝 وصف المشروع

نظام متكامل لإدارة المدرسة يشمل إدارة المستخدمين (طلاب، معلمين، مدراء)، الصفوف، المواد، تسجيل الطلاب، والدرجات مع حساب المعدل التراكمي (GPA).

---

## 🎯 فكرة المشروع

حل مشكلة الإدارة اليدوية للمدرسة من خلال نظام إلكتروني متكامل يوفر:

- إدارة مركزية لجميع المستخدمين
- نظام صلاحيات متكامل (Admin, Teacher, Student)
- حساب المعدل التراكمي (GPA) تلقائياً
- واجهة سهلة الاستخدام
- رفع وعرض الصور الشخصية

---

## 💻 التقنيات المستخدمة

| التقنية | الاستخدام |
|----------|-----------|
| PHP | لغة البرمجة الخلفية |
| MySQL | قاعدة البيانات |
| Bootstrap 5 | تنسيق وتصميم الواجهات |
| HTML5/CSS3 | هيكل وتنسيق الصفحات |
| JavaScript | تحسين تجربة المستخدم |

---

## 📊 قاعدة البيانات

- 5 جداول رئيسية: users, classes, subjects, enrollments, grades
- علاقات متكاملة بين الجداول
- تشفير كلمات المرور

---

## 👥 صلاحيات المستخدمين

### 👑 Admin (مدير المدرسة)

| الإجراء | الصلاحية |
|---------|----------|
| إدارة المستخدمين (CRUD) | ✅ |
| إدارة الصفوف (CRUD) | ✅ |
| إدارة المواد (CRUD) | ✅ |
| تسجيل الطلاب في المواد | ✅ |
| عرض جميع الإحصائيات | ✅ |
| تعديل الملف الشخصي | ✅ |

### 👨‍🏫 Teacher (معلم)

| الإجراء | الصلاحية |
|---------|----------|
| عرض المواد التي يدرسها | ✅ |
| عرض طلاب مادته | ✅ |
| إضافة وتعديل الدرجات | ✅ |
| تحديد إكمال المادة للطالب | ✅ |
| تعديل الملف الشخصي | ✅ |

### 👨‍🎓 Student (طالب)

| الإجراء | الصلاحية |
|---------|----------|
| عرض المواد المسجل فيها | ✅ |
| عرض درجاته والمعدل (GPA) | ✅ |
| عرض تفاصيل المواد | ✅ |
| تعديل الملف الشخصي | ✅ |

---

## 🔐 بيانات تسجيل الدخول التجريبية

| الدور | البريد الإلكتروني | كلمة المرور |
|-------|-------------------|--------------|
| مدير | admin@school.com | admin123 |
| معلم | teacher@school.com | teacher123 |
| طالب | student@school.com | student123 |

---

## 🚀 طريقة التشغيل

### المتطلبات الأساسية

- XAMPP / WAMP / LAMP
- PHP 7.4 أو أحدث
- MySQL 5.7 أو أحدث

### خطوات التثبيت

1. **نسخ الملفات**

   ضع مجلد `school_management` داخل `htdocs` (لـ XAMPP)

2. **إنشاء قاعدة البيانات**

   - افتح phpMyAdmin
   - أنشئ قاعدة بيانات باسم `school_management`
   - استورد ملف `database.sql`

3. **تعديل إعدادات الاتصال**

   - افتح ملف `config/database.php`
   - عدل بيانات الاتصال إذا لزم الأمر

```php
private $host = "localhost";
private $port = "3306";
private $db_name = "school_management";
private $username = "root";
private $password = "";
```

4. **تشغيل النظام**

   افتح المتصفح على الرابط: `http://localhost/school_management/`

---

## 📁 هيكل المشروع

```
school_management/
├── admin/
│   ├── dashboard.php
│   ├── profile.php
│   ├── users/
│   │   ├── index.php
│   │   ├── create.php
│   │   └── edit.php
│   ├── classes/
│   │   ├── index.php
│   │   ├── create.php
│   │   └── edit.php
│   ├── subjects/
│   │   ├── index.php
│   │   ├── create.php
│   │   └── edit.php
│   └── enrollments/
│       ├── index.php
│       ├── edit.php
│       └── create.php
├── teacher/
│   ├── dashboard.php
│   ├── my_subjects.php
│   ├── subject_students.php
│   ├── add_grade.php
│   ├── edit_grade.php
│   ├── all_grades.php
│   ├── all_students.php
│   ├── complete_enrollment.php
│   └── profile.php
├── student/
│   ├── dashboard.php
│   ├── my_subjects.php
│   ├── my_grades.php
│   ├── subject_details.php
│   └── profile.php
├── config/
│   └── database.php
├── assets/
│   └── js/
├── sql/
│   └── database.sql
├── uploads/
├── login.php
├── register.php
├── logout.php
└── index.php
```

---

## 🔒 ميزات الأمان المطبقة

| الميزة | التطبيق |
|--------|----------|
| تشفير كلمات المرور | password_hash() و password_verify() |
| منع SQL Injection | Prepared Statements (PDO) |
| منع XSS | htmlspecialchars() و strip_tags() |
| حماية الجلسات | session_start() مع التحقق من الصلاحيات |
| تذكير تسجيل الدخول | Cookies مع خيار "تذكرني" |

---

## ✨ الميزات الإضافية

### JavaScript

| الميزة | التطبيق |
|--------|----------|
| تأكيد الحذف | confirm() في جميع صفحات الحذف |
| اختفاء رسائل التنبيه | اختفاء تلقائي بعد 3 ثواني |
| إظهار/إخفاء كلمة المرور | زر العين في صفحة تسجيل الدخول |

### رفع الصور

| الميزة | التطبيق |
|--------|----------|
| إنشاء مجلد uploads تلقائياً | `if (!file_exists('uploads/')) { mkdir(...); }` |
| التحقق من صيغة الصورة | `in_array($ext, $allowed)` |
| إعادة تسمية الملفات | `time() . '_' . uniqid() . '.' . $ext` |
| حذف الصورة القديمة | `unlink($old_image_path)` |
| معاينة الصورة قبل الرفع | `onchange="previewImage(event)"` |
| صورة افتراضية (Avatar) | `https://ui-avatars.com/api/` |

---

## 📋 الخلاصة

تم تطوير نظام إدارة المدرسة بنجاح باستخدام PHP و MySQL، حيث يلبي جميع المتطلبات التالية:

- ✅ لوحة تحكم كاملة للمسؤول
- ✅ عمليات CRUD كاملة
- ✅ نظام تسجيل دخول وخروج مع Session و Cookies
- ✅ توزيع صلاحيات حسب الأدوار
- ✅ التحقق من صحة المدخلات (Validation)
- ✅ مفاهيم الأمان الأساسية
- ✅ تنسيق كامل باستخدام Bootstrap
- ✅ 5 جداول على الأقل في قاعدة البيانات
- ✅ رفع وعرض الصور الشخصية للمستخدمين
- ✅ توثيق كامل (شرح الشاشات + ERD)

---

## 👨‍💻 فريق العمل

- 

---

## 📅 تاريخ التسليم

14-05-2026

---

**⭐ لا تنسى وضع نجمة (Star) على المشروع إذا أعجبك!**
