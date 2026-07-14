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

$grades_query = "SELECT g.id, g.grade_value, g.exam_name, g.exam_date, g.notes, g.term,
                 u.name as student_name, s.name as subject_name, c.name as class_name
                 FROM grades g
                 JOIN users u ON g.student_id = u.id
                 JOIN subjects s ON g.subject_id = s.id
                 JOIN classes c ON s.class_id = c.id
                 WHERE s.teacher_id = :teacher_id
                 ORDER BY g.exam_date DESC, u.name";

$stmt = $db->prepare($grades_query);
$stmt->bindParam(':teacher_id', $teacher_id);
$stmt->execute();
$grades = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جميع الدرجات - نظام إدارة المدرسة</title>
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
                <a href="all_students.php">👨‍🎓 جميع الطلاب</a>
                <a href="all_grades.php" class="active">📈 جميع الدرجات</a>
                <hr class="bg-light">
                <a href="profile.php">👤 ملفي الشخصي</a>
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📈 جميع الدرجات</h3>
                    <p class="text-muted mb-0">سجل جميع الدرجات الفردية</p>
                </div>

                <div class="p-4">
                    <div class="card">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-star"></i> الدرجات (<?php echo count($grades); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>الطالب</th>
                                            <th>المادة</th>
                                            <th>الصف</th>
                                            <th>نوع الاختبار</th>
                                            <th>الدرجة</th>
                                            <th>التاريخ</th>
                                            <th>الفصل</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($grades) > 0): ?>
                                            <?php $counter = 1; foreach($grades as $grade): ?>
                                                <tr>
                                                    <td><?php echo $counter++; ?></td>
                                                    <td><strong><?php echo htmlspecialchars($grade['student_name']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($grade['subject_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($grade['class_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($grade['exam_name']); ?></td>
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
                                                    <td>
                                                        <a href="edit_grade.php?grade_id=<?php echo $grade['id']; ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-edit"></i> تعديل
                                                        </a>
                                                    </div>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="9" class="text-center">لا توجد درجات مضافة بعد</td></tr>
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