-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS school_management;
USE school_management;

-- حذف الجداول القديمة
DROP TABLE IF EXISTS grades;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS users;

-- جدول المستخدمين
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول الصفوف
CREATE TABLE classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول المواد الدراسية
CREATE TABLE subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);

-- جدول التسجيل (الطلاب في المواد)
CREATE TABLE enrollments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    enrollment_date DATE NOT NULL,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (student_id, subject_id)
);

-- جدول الدرجات
CREATE TABLE grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    exam_name VARCHAR(100) NOT NULL,
    grade_value DECIMAL(5,2) NOT NULL,
    exam_date DATE NOT NULL,
    term VARCHAR(20) DEFAULT 'الفصل الأول',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- إدخال بيانات تجريبية

-- 1. المستخدمين (كلمات المرور مشفرة: admin123, teacher123, student123)
INSERT INTO users (name, email, phone, password, role) VALUES
('مدير المدرسة', 'admin@school.com', '0500000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
INSERT INTO users (name, email, phone, password, role) VALUES
('أحمد المعلم', 'teacher@school.com', '0500000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher');
INSERT INTO users (name, email, phone, password, role) VALUES
('سعيد الطالب', 'student@school.com', '0500000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

-- 2. الصفوف
INSERT INTO classes (name, description) VALUES
('الصف السادس', 'طلاب الصف السادس الابتدائي'),
('الصف السابع', 'طلاب الصف السابع المتوسط'),
('الصف الثامن', 'طلاب الصف الثامن المتوسط');

-- 3. المواد (ربطها بالصفوف والمعلمين)
INSERT INTO subjects (name, class_id, teacher_id, description) VALUES
('الرياضيات', 1, 2, 'مادة الرياضيات للصف السادس'),
('العلوم', 1, 2, 'مادة العلوم للصف السادس'),
('الرياضيات', 2, 2, 'مادة الرياضيات للصف السابع'),
('العلوم', 2, 2, 'مادة العلوم للصف السابع');

-- 4. تسجيل الطلاب في المواد
INSERT INTO enrollments (student_id, subject_id, enrollment_date, status) VALUES
(3, 1, '2024-01-15', 'active'),
(3, 2, '2024-01-15', 'active');

-- 5. الدرجات
INSERT INTO grades (student_id, subject_id, exam_name, grade_value, exam_date, term) VALUES
(3, 1, 'اختبار نهائي', 85, '2024-12-20', 'الفصل الأول'),
(3, 1, 'واجب منزلي', 90, '2024-11-15', 'الفصل الأول'),
(3, 1, 'اختبار شهري', 88, '2024-12-01', 'الفصل الأول'),
(3, 2, 'اختبار نهائي', 92, '2024-12-20', 'الفصل الأول'),
(3, 2, 'مشروع', 95, '2024-12-10', 'الفصل الأول');
