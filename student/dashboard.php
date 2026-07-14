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

// جلب المواد المسجلة (active + completed)
$query = "SELECT s.id, s.name as subject_name, c.name as class_name, 
                 ROUND(AVG(g.grade_value), 2) as gpa,
                 COUNT(g.id) as exams_count,
                 e.status as enrollment_status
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

// إحصائيات
$stats = [];
$stats['subjects'] = count($subjects);
$stats['active_count'] = 0;
$stats['completed_count'] = 0;

$total_gpa = 0;
$graded_count = 0;
foreach ($subjects as $subject) {
    if ($subject['enrollment_status'] == 'active') {
        $stats['active_count']++;
    } else {
        $stats['completed_count']++;
    }
    
    if ($subject['gpa'] !== null) {
        $total_gpa += $subject['gpa'];
        $graded_count++;
    }
}
$stats['average'] = $graded_count > 0 ? round($total_gpa / $graded_count, 2) : 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الطالب - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif; }
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar .active { background: rgba(255,255,255,0.3); }
        .header { background: white; padding: 15px 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 36px; font-weight: bold; color: #667eea; }
        .stat-label { font-size: 16px; color: #666; margin-top: 10px; }
        .grade-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; transition: all 0.3s; }
        .grade-card.active { border-right: 4px solid #667eea; }
        .grade-card.completed { border-right: 4px solid #28a745; background: #f8fff8; }
        .grade-value { font-size: 28px; font-weight: bold; }
        .grade-A { color: #28a745; }
        .grade-B { color: #17a2b8; }
        .grade-C { color: #ffc107; }
        .grade-D { color: #fd7e14; }
        .grade-F { color: #dc3545; }
        .grade-pending { color: #6c757d; }
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; }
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
                <a href="dashboard.php" class="active">📊 الرئيسية</a>
                <a href="my_subjects.php">📚 المواد المسجلة</a>
                <a href="my_grades.php">📈 درجاتي</a>
                <a href="profile.php">👤 ملفي الشخصي</a>
                <hr class="bg-light">
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📊 لوحة تحكم الطالب</h3>
                    <p class="text-muted mb-0">مرحباً بك في نظام إدارة المدرسة</p>
                </div>

                <div class="p-4">
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['subjects']; ?></div>
                                <div class="stat-label">إجمالي المواد</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['active_count']; ?></div>
                                <div class="stat-label">جاري الدراسة</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['completed_count']; ?></div>
                                <div class="stat-label">مكتملة</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['average']; ?>%</div>
                                <div class="stat-label">المعدل العام</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-success">
                        <h5>👋 مرحباً بك يا <?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
                        <p>هذه هي لوحة التحكم الخاصة بك. يمكنك متابعة درجاتك والمواد المسجلة من هنا.</p>
                    </div>

                    <div class="card mt-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">📚 المواد المسجلة والمعدل التراكمي (GPA)</h5>
                        </div>
                        <div class="card-body">
                            <?php if(count($subjects) > 0): ?>
                                <?php foreach($subjects as $subject): ?>
                                    <div class="grade-card <?php echo $subject['enrollment_status']; ?>">
                                        <div class="row align-items-center">
                                            <div class="col-md-3">
                                                <h5><?php echo htmlspecialchars($subject['subject_name']); ?></h5>
                                                <small class="text-muted"><?php echo htmlspecialchars($subject['class_name']); ?></small>
                                            </div>
                                            <div class="col-md-2">
                                                <span class="status-badge <?php echo $subject['enrollment_status'] == 'active' ? 'status-active' : 'status-completed'; ?>">
                                                    <?php echo $subject['enrollment_status'] == 'active' ? '🟡 جاري الدراسة' : '✅ مكتمل'; ?>
                                                </span>
                                            </div>
                                            <div class="col-md-3">
                                                <?php if($subject['gpa'] !== null): ?>
                                                    <?php
                                                    $grade_class = '';
                                                    if($subject['gpa'] >= 90) $grade_class = 'grade-A';
                                                    elseif($subject['gpa'] >= 80) $grade_class = 'grade-B';
                                                    elseif($subject['gpa'] >= 70) $grade_class = 'grade-C';
                                                    elseif($subject['gpa'] >= 60) $grade_class = 'grade-D';
                                                    else $grade_class = 'grade-F';
                                                    ?>
                                                    <span class="grade-value <?php echo $grade_class; ?>">
                                                        <?php echo $subject['gpa']; ?>%
                                                    </span>
                                                    <small class="text-muted">(<?php echo $subject['exams_count']; ?> اختبار)</small>
                                                <?php else: ?>
                                                    <span class="grade-value grade-pending">
                                                        <i class="fas fa-clock"></i> لم يتم التقييم بعد
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <a href="subject_details.php?id=<?php echo $subject['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> تفاصيل
                                                </a>
                                                <?php if($subject['enrollment_status'] == 'completed'): ?>
                                                    <span class="badge bg-success ms-2"><i class="fas fa-check-circle"></i> مكتمل</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-warning text-center">لا توجد مواد مسجلة حالياً</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>