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

$query = "SELECT s.id, s.name as subject_name, s.description, 
                 c.name as class_name, u.name as teacher_name,
                 e.status as enrollment_status
          FROM enrollments e
          JOIN subjects s ON e.subject_id = s.id
          JOIN classes c ON s.class_id = c.id
          JOIN users u ON s.teacher_id = u.id
          WHERE e.student_id = :student_id AND e.status IN ('active', 'completed')
          ORDER BY 
            CASE e.status 
                WHEN 'active' THEN 1 
                WHEN 'completed' THEN 2 
            END, s.name";

$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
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
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar .active { background: rgba(255,255,255,0.3); }
        .header { background: white; padding: 15px 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .subject-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; transition: all 0.3s; }
        .subject-card.active { border-right: 4px solid #667eea; }
        .subject-card.completed { border-right: 4px solid #28a745; background: #f8fff8; }
        .subject-card:hover { transform: translateX(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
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
                    <h3>📚 المواد المسجلة</h3>
                    <p class="text-muted mb-0">قائمة المواد التي قمت بالتسجيل فيها</p>
                </div>

                <div class="p-4">
                    <?php if(count($subjects) > 0): ?>
                        <?php foreach($subjects as $subject): ?>
                            <div class="subject-card <?php echo $subject['enrollment_status']; ?>">
                                <div class="row align-items-center">
                                    <div class="col-md-4">
                                        <h4><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                                        <p class="text-muted mb-0"><?php echo htmlspecialchars($subject['class_name']); ?></p>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="status-badge <?php echo $subject['enrollment_status'] == 'active' ? 'status-active' : 'status-completed'; ?>">
                                            <?php echo $subject['enrollment_status'] == 'active' ? '🟡 جاري الدراسة' : '✅ مكتمل'; ?>
                                        </span>
                                    </div>
                                    <div class="col-md-3">
                                        <i class="fas fa-chalkboard-user text-primary"></i>
                                        <strong>المعلم:</strong> <?php echo htmlspecialchars($subject['teacher_name']); ?>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <a href="subject_details.php?id=<?php echo $subject['id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-eye"></i> عرض التفاصيل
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
                        <div class="alert alert-warning text-center">
                            <i class="fas fa-info-circle"></i> لا توجد مواد مسجلة حالياً
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>