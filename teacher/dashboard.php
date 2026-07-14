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

// جلب المواد التي يدرسها المعلم
$subjects_query = "SELECT s.id, s.name as subject_name, s.description,
                   c.name as class_name,
                   COUNT(DISTINCT e.student_id) as students_count
                   FROM subjects s
                   JOIN classes c ON s.class_id = c.id
                   LEFT JOIN enrollments e ON e.subject_id = s.id AND e.status = 'active'
                   WHERE s.teacher_id = :teacher_id
                   GROUP BY s.id
                   ORDER BY s.name";

$subjects_stmt = $db->prepare($subjects_query);
$subjects_stmt->bindParam(':teacher_id', $teacher_id);
$subjects_stmt->execute();
$subjects = $subjects_stmt->fetchAll();

// إحصائيات
$stats = [];
$stats['subjects'] = count($subjects);

$total_students = 0;
foreach ($subjects as $subject) {
    $total_students += $subject['students_count'];
}
$stats['total_students'] = $total_students;

$graded_query = "SELECT COUNT(DISTINCT g.subject_id) as graded_count
                 FROM grades g
                 JOIN subjects s ON g.subject_id = s.id
                 WHERE s.teacher_id = :teacher_id";
$graded_stmt = $db->prepare($graded_query);
$graded_stmt->bindParam(':teacher_id', $teacher_id);
$graded_stmt->execute();
$stats['graded'] = $graded_stmt->fetch()['graded_count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المعلم - نظام إدارة المدرسة</title>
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
        .stat-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 36px; font-weight: bold; color: #ff9800; }
        .stat-label { font-size: 16px; color: #666; margin-top: 10px; }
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
                <a href="dashboard.php" class="active">📊 الرئيسية</a>
                <a href="my_subjects.php">📚 المواد التي أدرسها</a>
                <a href="all_students.php">👨‍🎓 جميع الطلاب</a>
                <a href="all_grades.php">📈 جميع الدرجات</a>
                <hr class="bg-light">
                <a href="profile.php">👤 ملفي الشخصي</a>
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📊 لوحة تحكم المعلم</h3>
                    <p class="text-muted mb-0">مرحباً بك في نظام إدارة المدرسة</p>
                </div>

                <div class="p-4">
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['subjects']; ?></div>
                                <div class="stat-label">المواد التي أدرسها</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['total_students']; ?></div>
                                <div class="stat-label">إجمالي الطلاب</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['graded']; ?></div>
                                <div class="stat-label">مواد تم تقييمها</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning">
                        <h5>👋 مرحباً بك يا أستاذ <?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
                        <p>يمكنك من خلال لوحة التحكم إدارة المواد التي تدرسها، ومتابعة الطلاب، وإضافة وتعديل الدرجات.</p>
                    </div>

                    <div class="card mt-4">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-book"></i> المواد التي تدرسها</h5>
                        </div>
                        <div class="card-body">
                            <?php if(count($subjects) > 0): ?>
                                <?php foreach($subjects as $subject): ?>
                                    <div class="subject-card">
                                        <div class="row align-items-center">
                                            <div class="col-md-4">
                                                <h5><?php echo htmlspecialchars($subject['subject_name']); ?></h5>
                                                <small class="text-muted"><?php echo htmlspecialchars($subject['class_name']); ?></small>
                                            </div>
                                            <div class="col-md-3">
                                                <span class="badge bg-info">
                                                    <i class="fas fa-users"></i> <?php echo $subject['students_count']; ?> طالب
                                                </span>
                                            </div>
                                            <div class="col-md-5 text-end">
                                                <a href="subject_students.php?id=<?php echo $subject['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-users"></i> عرض الطلاب
                                                </a>
                                                <a href="add_grade.php?subject_id=<?php echo $subject['id']; ?>" class="btn btn-sm btn-success">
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
                                <div class="alert alert-info text-center">لا توجد مواد تدرسها حالياً</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>