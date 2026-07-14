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
$subject_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// جلب تفاصيل المادة مع GPA
$query = "SELECT s.id, s.name as subject_name, s.description, 
                 c.name as class_name, c.description as class_description,
                 u.name as teacher_name, u.email as teacher_email, u.phone as teacher_phone,
                 e.status as enrollment_status,
                 ROUND(AVG(g.grade_value), 2) as gpa,
                 COUNT(g.id) as exams_count
          FROM subjects s
          JOIN classes c ON s.class_id = c.id
          JOIN users u ON s.teacher_id = u.id
          LEFT JOIN enrollments e ON e.subject_id = s.id AND e.student_id = :student_id_e
          LEFT JOIN grades g ON g.subject_id = s.id AND g.student_id = :student_id_g
          WHERE s.id = :subject_id
          GROUP BY s.id";

$stmt = $db->prepare($query);
$stmt->bindParam(':subject_id', $subject_id, PDO::PARAM_INT);
$stmt->bindParam(':student_id_e', $student_id, PDO::PARAM_INT);
$stmt->bindParam(':student_id_g', $student_id, PDO::PARAM_INT);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: my_subjects.php");
    exit();
}
$subject = $stmt->fetch();

// جلب جميع درجات الطالب في هذه المادة
$grades_query = "SELECT * FROM grades 
                 WHERE student_id = :student_id AND subject_id = :subject_id
                 ORDER BY exam_date DESC";
$grades_stmt = $db->prepare($grades_query);
$grades_stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
$grades_stmt->bindParam(':subject_id', $subject_id, PDO::PARAM_INT);
$grades_stmt->execute();
$grades = $grades_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل المادة - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif; }
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar .active { background: rgba(255,255,255,0.3); }
        .header { background: white; padding: 15px 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .info-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .gpa-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 15px; padding: 30px; margin-bottom: 25px; text-align: center; }
        .gpa-value { font-size: 48px; font-weight: bold; margin: 15px 0; }
        .grade-A { color: #28a745; }
        .grade-B { color: #17a2b8; }
        .grade-C { color: #ffc107; }
        .grade-D { color: #fd7e14; }
        .grade-F { color: #dc3545; }
        .grade-pending { color: #6c757d; font-size: 28px; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
        .info-item { background: #f8f9fa; padding: 12px 15px; border-radius: 10px; }
        .info-item .label { font-weight: bold; color: #667eea; display: block; margin-bottom: 5px; font-size: 13px; }
        .btn-back { background: #6c757d; color: white; padding: 10px 30px; border-radius: 5px; text-decoration: none; display: inline-block; }
        .btn-back:hover { background: #5a6268; color: white; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; }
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
                <a href="my_subjects.php" class="active">📚 المواد المسجلة</a>
                <a href="my_grades.php">📈 درجاتي</a>
                <a href="profile.php">👤 ملفي الشخصي</a>
                <hr class="bg-light">
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📖 تفاصيل المادة</h3>
                    <div class="text-muted"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                </div>

                <div class="p-4">
                    <div class="info-card">
                        <h5><i class="fas fa-book text-primary"></i> معلومات المادة</h5>
                        <hr>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="label">📚 اسم المادة</span>
                                <span class="value"><?php echo htmlspecialchars($subject['subject_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">🏫 الصف الدراسي</span>
                                <span class="value"><?php echo htmlspecialchars($subject['class_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">📌 حالة التسجيل</span>
                                <span class="value">
                                    <span class="status-badge <?php echo $subject['enrollment_status'] == 'active' ? 'status-active' : 'status-completed'; ?>">
                                        <?php echo $subject['enrollment_status'] == 'active' ? '🟡 جاري الدراسة' : '✅ مكتمل'; ?>
                                    </span>
                                </span>
                            </div>
                        </div>
                        <?php if($subject['description']): ?>
                        <div class="mt-3">
                            <div class="info-item" style="background: #e8f0fe;">
                                <span class="label">📝 وصف المادة</span>
                                <span class="value"><?php echo nl2br(htmlspecialchars($subject['description'])); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="info-card">
                        <h5><i class="fas fa-chalkboard-user text-primary"></i> معلومات المعلم</h5>
                        <hr>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="label">👨‍🏫 اسم المعلم</span>
                                <span class="value"><?php echo htmlspecialchars($subject['teacher_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">📧 البريد الإلكتروني</span>
                                <span class="value"><?php echo htmlspecialchars($subject['teacher_email']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">📱 رقم الجوال</span>
                                <span class="value"><?php echo htmlspecialchars($subject['teacher_phone']); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="gpa-card">
                        <h5><i class="fas fa-star"></i> المعدل التراكمي (GPA)</h5>
                        <?php if($subject['gpa'] !== null): ?>
                            <?php
                            $grade_class = '';
                            $grade_text = '';
                            if($subject['gpa'] >= 90) {
                                $grade_class = 'grade-A';
                                $grade_text = 'ممتاز';
                            } elseif($subject['gpa'] >= 80) {
                                $grade_class = 'grade-B';
                                $grade_text = 'جيد جداً';
                            } elseif($subject['gpa'] >= 70) {
                                $grade_class = 'grade-C';
                                $grade_text = 'جيد';
                            } elseif($subject['gpa'] >= 60) {
                                $grade_class = 'grade-D';
                                $grade_text = 'مقبول';
                            } else {
                                $grade_class = 'grade-F';
                                $grade_text = 'ضعيف';
                            }
                            ?>
                            <div class="gpa-value <?php echo $grade_class; ?>"><?php echo $subject['gpa']; ?>%</div>
                            <p class="mb-0">التقدير: <strong><?php echo $grade_text; ?></strong></p>
                            <p class="mt-2 mb-0 small">(مستندة إلى <?php echo $subject['exams_count']; ?> اختبار/واجب)</p>
                        <?php else: ?>
                            <div class="grade-pending">
                                <i class="fas fa-clock fa-3x"></i>
                                <p class="mt-3 mb-0">لم يتم التقييم بعد</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if(count($grades) > 0): ?>
                    <div class="info-card">
                        <h5><i class="fas fa-list text-info"></i> قائمة الدرجات التفصيلية</h5>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>اسم الاختبار/الواجب</th>
                                        <th>الدرجة</th>
                                        <th>التاريخ</th>
                                        <th>الفصل الدراسي</th>
                                        <th>ملاحظات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $counter = 1; foreach($grades as $grade): ?>
                                        <tr>
                                            <td><?php echo $counter++; ?></td>
                                            <td><?php echo htmlspecialchars($grade['exam_name']); ?></td>
                                            <td><span class="badge bg-success"><?php echo $grade['grade_value']; ?>%</span></td>
                                            <td><?php echo date('Y-m-d', strtotime($grade['exam_date'])); ?></div>
                                            <td><?php echo htmlspecialchars($grade['term']); ?></div>
                                            <td><?php echo htmlspecialchars($grade['notes']) ?: '---'; ?></div>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="info-card text-center">
                        <i class="fas fa-info-circle fa-2x text-muted mb-3"></i>
                        <p class="text-muted">لا توجد درجات مسجلة لهذه المادة حتى الآن</p>
                    </div>
                    <?php endif; ?>

                    <div class="text-center mt-3">
                        <a href="my_subjects.php" class="btn-back">
                            <i class="fas fa-arrow-right"></i> العودة إلى المواد المسجلة
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>