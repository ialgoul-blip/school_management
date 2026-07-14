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

$student_query = "SELECT name, email, phone FROM users WHERE id = :id AND role = 'student'";
$student_stmt = $db->prepare($student_query);
$student_stmt->bindParam(':id', $student_id);
$student_stmt->execute();

if ($student_stmt->rowCount() == 0) {
    header("Location: all_students.php");
    exit();
}
$student = $student_stmt->fetch();

$subjects_query = "SELECT s.id, s.name as subject_name, c.name as class_name,
                   ROUND(AVG(g.grade_value), 2) as subject_gpa,
                   COUNT(g.id) as exams_count
                   FROM enrollments e
                   JOIN subjects s ON e.subject_id = s.id
                   JOIN classes c ON s.class_id = c.id
                   LEFT JOIN grades g ON g.student_id = e.student_id AND g.subject_id = s.id
                   WHERE e.student_id = :student_id AND s.teacher_id = :teacher_id AND e.status = 'active'
                   GROUP BY s.id
                   ORDER BY s.name";

$subjects_stmt = $db->prepare($subjects_query);
$subjects_stmt->bindParam(':student_id', $student_id);
$subjects_stmt->bindParam(':teacher_id', $teacher_id);
$subjects_stmt->execute();
$subjects = $subjects_stmt->fetchAll();

$total_gpa = 0;
$subject_count = 0;
foreach ($subjects as $subject) {
    if ($subject['subject_gpa'] !== null) {
        $total_gpa += $subject['subject_gpa'];
        $subject_count++;
    }
}
$overall_gpa = $subject_count > 0 ? round($total_gpa / $subject_count, 2) : 0;

$grades_query = "SELECT g.*, s.name as subject_name, c.name as class_name
                 FROM grades g
                 JOIN subjects s ON g.subject_id = s.id
                 JOIN classes c ON s.class_id = c.id
                 WHERE g.student_id = :student_id AND s.teacher_id = :teacher_id
                 ORDER BY g.exam_date DESC, s.name";

$grades_stmt = $db->prepare($grades_query);
$grades_stmt->bindParam(':student_id', $student_id);
$grades_stmt->bindParam(':teacher_id', $teacher_id);
$grades_stmt->execute();
$all_grades = $grades_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>درجات الطالب - نظام إدارة المدرسة</title>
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
                    <h3>📖 درجات الطالب</h3>
                    <p class="text-muted mb-0"><?php echo htmlspecialchars($student['name']); ?></p>
                </div>

                <div class="p-4">
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-user"></i> معلومات الطالب</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4"><strong>👤 الاسم:</strong> <?php echo htmlspecialchars($student['name']); ?></div>
                                <div class="col-md-4"><strong>📧 البريد:</strong> <?php echo htmlspecialchars($student['email']); ?></div>
                                <div class="col-md-4"><strong>📱 الجوال:</strong> <?php echo htmlspecialchars($student['phone']); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="card bg-primary text-white mb-4">
                        <div class="card-body text-center">
                            <h4>المعدل التراكمي العام للطالب</h4>
                            <h1 class="display-4"><?php echo $overall_gpa; ?>%</h1>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line"></i> المعدل التراكمي لكل مادة</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>المادة</th>
                                            <th>الصف</th>
                                            <th>المعدل (GPA)</th>
                                            <th>عدد الاختبارات</th>
                                            <th>التقدير</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($subjects as $subject): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($subject['subject_name']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($subject['class_name']); ?></td>
                                                <td>
                                                    <?php if($subject['subject_gpa'] !== null): ?>
                                                        <span class="badge bg-<?php 
                                                            echo $subject['subject_gpa'] >= 90 ? 'success' : 
                                                                ($subject['subject_gpa'] >= 80 ? 'info' : 
                                                                ($subject['subject_gpa'] >= 70 ? 'warning' : 'danger')); 
                                                        ?> p-2">
                                                            <?php echo $subject['subject_gpa']; ?>%
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">لا توجد درجات</span>
                                                    <?php endif; ?>
                                                </div>
                                                <td><?php echo $subject['exams_count']; ?> اختبار(ات)</div>
                                                <td>
                                                    <?php
                                                    if($subject['subject_gpa'] >= 90) echo 'ممتاز';
                                                    elseif($subject['subject_gpa'] >= 80) echo 'جيد جداً';
                                                    elseif($subject['subject_gpa'] >= 70) echo 'جيد';
                                                    elseif($subject['subject_gpa'] >= 60) echo 'مقبول';
                                                    elseif($subject['subject_gpa'] !== null) echo 'ضعيف';
                                                    else echo '---';
                                                    ?>
                                                </div>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-list"></i> جميع الدرجات التفصيلية</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>المادة</th>
                                            <th>الصف</th>
                                            <th>نوع الاختبار</th>
                                            <th>الدرجة</th>
                                            <th>التاريخ</th>
                                            <th>الفصل</th>
                                            <th>ملاحظات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($all_grades) > 0): ?>
                                            <?php foreach($all_grades as $grade): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($grade['subject_name']); ?></div>
                                                    <td><?php echo htmlspecialchars($grade['class_name']); ?></div>
                                                    <td><?php echo htmlspecialchars($grade['exam_name']); ?></div>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            echo $grade['grade_value'] >= 90 ? 'success' : 
                                                                ($grade['grade_value'] >= 80 ? 'info' : 
                                                                ($grade['grade_value'] >= 70 ? 'warning' : 'danger')); 
                                                        ?>">
                                                            <?php echo $grade['grade_value']; ?>%
                                                        </span>
                                                    </div>
                                                    <td><?php echo date('Y-m-d', strtotime($grade['exam_date'])); ?></div>
                                                    <td><?php echo htmlspecialchars($grade['term']); ?></div>
                                                    <td><?php echo htmlspecialchars($grade['notes']) ?: '---'; ?></div>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="7" class="text-center">لا توجد درجات لهذا الطالب في موادك</div></div>
                                        <?php endif; ?>
                                    </tbody>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <a href="all_students.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-right"></i> العودة إلى قائمة الطلاب
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>