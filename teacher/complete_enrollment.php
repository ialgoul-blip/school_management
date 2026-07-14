<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$teacher_id = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

// التحقق من أن المادة تخص هذا المعلم
$check_subject = "SELECT id FROM subjects WHERE id = :subject_id AND teacher_id = :teacher_id";
$check_subject_stmt = $db->prepare($check_subject);
$check_subject_stmt->bindParam(':subject_id', $subject_id);
$check_subject_stmt->bindParam(':teacher_id', $teacher_id);
$check_subject_stmt->execute();

if ($check_subject_stmt->rowCount() == 0) {
    header("Location: my_subjects.php");
    exit();
}

// تحديث حالة التسجيل إلى completed
$update_query = "UPDATE enrollments SET status = 'completed' 
                 WHERE student_id = :student_id AND subject_id = :subject_id";
$update_stmt = $db->prepare($update_query);
$update_stmt->bindParam(':student_id', $student_id);
$update_stmt->bindParam(':subject_id', $subject_id);

if ($update_stmt->execute()) {
    $_SESSION['message'] = "✅ تم تحديث حالة الطالب إلى مكتمل";
} else {
    $_SESSION['message'] = "❌ فشل تحديث الحالة";
}

header("Location: subject_students.php?id=" . $subject_id);
exit();
?>