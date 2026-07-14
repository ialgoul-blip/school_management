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

$query = "SELECT s.id, s.name as subject_name, s.description,
                 c.name as class_name, c.description as class_description,
                 COUNT(DISTINCT e.student_id) as students_count
          FROM subjects s
          JOIN classes c ON s.class_id = c.id
          LEFT JOIN enrollments e ON e.subject_id = s.id AND e.status = 'active'
          WHERE s.teacher_id = :teacher_id
          GROUP BY s.id
          ORDER BY s.name";

$stmt = $db->prepare($query);
$stmt->bindParam(':teacher_id', $teacher_id);
$stmt->execute();
$subjects = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>موادي - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif; }
        
        /* Sidebar - Teacher Colors (موحد) */
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #ff9800 0%, #f44336 100%); color: white; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar .active { background: rgba(255,255,255,0.3); }
        
        .header { background: white; padding: 15px 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .subject-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; border-right: 4px solid #ff9800; transition: all 0.3s; }
        .subject-card:hover { transform: translateX(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar - Teacher Colors -->
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center p-4">
                    <h4 style="font-size: 18px;">🏫 نظام المدرسة</h4>
                    <p class="small">مرحباً <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                </div>
                <hr class="bg-light">
                <a href="dashboard.php">📊 الرئيسية</a>
                <a href="my_subjects.php" class="active">📚 المواد التي أدرسها</a>
                <a href="all_students.php">👨‍🎓 جميع الطلاب</a>
                <a href="all_grades.php">📈 جميع الدرجات</a>
                <hr class="bg-light">
                <a href="profile.php">👤 ملفي الشخصي</a>
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📚 المواد التي أدرسها</h3>
                    <p class="text-muted mb-0">قائمة المواد المخصصة لك</p>
                </div>

                <div class="p-4">
                    <?php if(count($subjects) > 0): ?>
                        <?php foreach($subjects as $subject): ?>
                            <div class="subject-card">
                                <div class="row align-items-center">
                                    <div class="col-md-4">
                                        <h4><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                                        <p class="text-muted mb-0"><?php echo htmlspecialchars($subject['class_name']); ?></p>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="badge bg-info p-2">
                                            <i class="fas fa-users"></i> <?php echo $subject['students_count']; ?> طالب
                                        </span>
                                    </div>
                                    <div class="col-md-5 text-end">
                                        <a href="subject_students.php?id=<?php echo $subject['id']; ?>" class="btn btn-warning">
                                            <i class="fas fa-users"></i> عرض الطلاب
                                        </a>
                                        <a href="add_grade.php?subject_id=<?php echo $subject['id']; ?>" class="btn btn-success">
                                            <i class="fas fa-plus"></i> إضافة درجة
                                        </a>
                                    </div>
                                </div>
                                <?php if($subject['description']): ?>
                                    <hr>
                                    <p class="mb-0"><strong>وصف المادة:</strong> <?php echo htmlspecialchars($subject['description']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-warning text-center">لا توجد مواد مخصصة لك حالياً</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>