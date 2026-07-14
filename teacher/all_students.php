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

$students_query = "SELECT u.id, u.name, u.email, u.phone,
                   ROUND(AVG(g.grade_value), 2) as overall_gpa,
                   COUNT(DISTINCT g.id) as total_grades_count,
                   COUNT(DISTINCT s.id) as subjects_count
                   FROM enrollments e
                   JOIN users u ON e.student_id = u.id
                   JOIN subjects s ON e.subject_id = s.id
                   LEFT JOIN grades g ON g.student_id = e.student_id AND g.subject_id = s.id
                   WHERE s.teacher_id = :teacher_id AND e.status = 'active'
                   GROUP BY u.id
                   ORDER BY u.name";

$stmt = $db->prepare($students_query);
$stmt->bindParam(':teacher_id', $teacher_id);
$stmt->execute();
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جميع الطلاب - نظام إدارة المدرسة</title>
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
                <a href="my_subjects.php">📚 المواد التي أدرسها</a>
                <a href="all_students.php" class="active">👨‍🎓 جميع الطلاب</a>
                <a href="all_grades.php">📈 جميع الدرجات</a>
                <hr class="bg-light">
                <a href="profile.php">👤 ملفي الشخصي</a>
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>👨‍🎓 جميع الطلاب</h3>
                    <p class="text-muted mb-0">الطلاب الذين تدرسهم مع معدلاتهم</p>
                </div>

                <div class="p-4">
                    <div class="card">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-users"></i> الطلاب (<?php echo count($students); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>اسم الطالب</th>
                                            <th>البريد الإلكتروني</th>
                                            <th>رقم الجوال</th>
                                            <th>المعدل التراكمي</th>
                                            <th>عدد المواد</th>
                                            <th>عدد الاختبارات</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($students) > 0): ?>
                                            <?php $counter = 1; foreach($students as $student): ?>
                                                <tr>
                                                    <td><?php echo $counter++; ?></td>
                                                    <td><strong><?php echo htmlspecialchars($student['name']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                                    <td>
                                                        <?php if($student['overall_gpa'] !== null): ?>
                                                            <span class="badge bg-<?php 
                                                                echo $student['overall_gpa'] >= 90 ? 'success' : 
                                                                    ($student['overall_gpa'] >= 80 ? 'info' : 
                                                                    ($student['overall_gpa'] >= 70 ? 'warning' : 'danger')); 
                                                            ?> p-2">
                                                                <?php echo $student['overall_gpa']; ?>%
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">لا توجد درجات</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <td><?php echo $student['subjects_count']; ?> مادة(ات)</div>
                                                    <td><?php echo $student['total_grades_count']; ?> اختبار(ات)</div>
                                                    <td>
                                                        <a href="student_grades.php?student_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info">
                                                            <i class="fas fa-star"></i> عرض الدرجات
                                                        </a>
                                                    </div>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="8" class="text-center">لا يوجد طلاب مسجلين في موادك</div></div>
                                        <?php endif; ?>
                                    </tbody>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>