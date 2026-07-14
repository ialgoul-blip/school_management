<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$student_id = $_SESSION['user_id'];

// جلب المواد مع GPA (تشمل active و completed)
$query = "SELECT s.name as subject_name, c.name as class_name, 
                 ROUND(AVG(g.grade_value), 2) as gpa,
                 COUNT(g.id) as exams_count,
                 e.status as enrollment_status,
                 CASE 
                     WHEN ROUND(AVG(g.grade_value), 2) >= 90 THEN 'ممتاز'
                     WHEN ROUND(AVG(g.grade_value), 2) >= 80 THEN 'جيد جداً'
                     WHEN ROUND(AVG(g.grade_value), 2) >= 70 THEN 'جيد'
                     WHEN ROUND(AVG(g.grade_value), 2) >= 60 THEN 'مقبول'
                     WHEN ROUND(AVG(g.grade_value), 2) IS NULL THEN 'لم يقيم بعد'
                     ELSE 'ضعيف'
                 END as grade_text
          FROM enrollments e
          JOIN subjects s ON e.subject_id = s.id
          JOIN classes c ON s.class_id = c.id
          LEFT JOIN grades g ON g.student_id = e.student_id AND g.subject_id = s.id
          WHERE e.student_id = :student_id AND e.status IN ('active', 'completed')
          GROUP BY s.id
          ORDER BY 
            CASE e.status 
                WHEN 'active' THEN 1 
                WHEN 'completed' THEN 2 
            END, s.name";

$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$subjects = $stmt->fetchAll();

// حساب المعدل العام
$total_gpa = 0;
$count = 0;
foreach ($subjects as $subject) {
    if ($subject['gpa'] !== null) {
        $total_gpa += $subject['gpa'];
        $count++;
    }
}
$overall_average = $count > 0 ? round($total_gpa / $count, 2) : 0;

// جلب جميع الدرجات الفردية مع الفصل الدراسي
$all_grades_query = "SELECT g.*, s.name as subject_name, c.name as class_name
                     FROM grades g
                     JOIN subjects s ON g.subject_id = s.id
                     JOIN classes c ON s.class_id = c.id
                     WHERE g.student_id = :student_id
                     ORDER BY g.exam_date DESC, s.name";
$all_grades_stmt = $db->prepare($all_grades_query);
$all_grades_stmt->bindParam(':student_id', $student_id);
$all_grades_stmt->execute();
$all_grades = $all_grades_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>درجاتي - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif; }
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar .active { background: rgba(255,255,255,0.3); }
        .header { background: white; padding: 15px 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .grade-A { color: #28a745; font-weight: bold; }
        .grade-B { color: #17a2b8; font-weight: bold; }
        .grade-C { color: #ffc107; font-weight: bold; }
        .grade-D { color: #fd7e14; font-weight: bold; }
        .grade-F { color: #dc3545; font-weight: bold; }
        .grade-pending { color: #6c757d; }
        .status-badge { padding: 3px 8px; border-radius: 15px; font-size: 11px; }
        .status-active { background: #ffc107; color: #000; }
        .status-completed { background: #28a745; color: #fff; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center p-4">
                    <h4 style="font-size: 18px;">🏫 نظام المدرسة</h4>
                    <p class="small">مرحباً <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                </div>
                <hr class="bg-light">
                <a href="dashboard.php">📊 الرئيسية</a>
                <a href="my_subjects.php">📚 المواد المسجلة</a>
                <a href="my_grades.php" class="active">📈 درجاتي</a>
                <a href="profile.php">👤 ملفي الشخصي</a>
                <hr class="bg-light">
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📈 درجاتي</h3>
                    <p class="text-muted mb-0">المعدل التراكمي (GPA) لكل مادة وجميع الدرجات</p>
                </div>

                <div class="p-4">
                    <div class="card bg-primary text-white mb-4">
                        <div class="card-body text-center">
                            <h4>المعدل العام</h4>
                            <h1 class="display-4"><?php echo $overall_average; ?>%</h1>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">📋 المعدل التراكمي (GPA) لكل مادة</h5>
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
                                            <th>الحالة</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($subjects as $subject): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($subject['subject_name']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($subject['class_name']); ?></td>
                                                <td>
                                                    <?php if($subject['gpa'] !== null): ?>
                                                        <span class="grade-<?php 
                                                            if($subject['gpa'] >= 90) echo 'A';
                                                            elseif($subject['gpa'] >= 80) echo 'B';
                                                            elseif($subject['gpa'] >= 70) echo 'C';
                                                            elseif($subject['gpa'] >= 60) echo 'D';
                                                            else echo 'F';
                                                        ?>">
                                                            <?php echo $subject['gpa']; ?>%
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="grade-pending">---</span>
                                                    <?php endif; ?>
                                                </div>
                                                <td><?php echo $subject['exams_count']; ?> اختبار(ات)</div>
                                                <td><?php echo htmlspecialchars($subject['grade_text']); ?></div>
                                                <td>
                                                    <span class="status-badge <?php echo $subject['enrollment_status'] == 'active' ? 'status-active' : 'status-completed'; ?>">
                                                        <?php echo $subject['enrollment_status'] == 'active' ? 'جاري الدراسة' : 'مكتمل'; ?>
                                                    </span>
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
                            <h5 class="mb-0">📋 جميع الدرجات التفصيلية</h5>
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
                                            <th>الفصل الدراسي</th>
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
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="6" class="text-center">لا توجد درجات مسجلة بعد</div></div>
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