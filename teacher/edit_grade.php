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
$grade_id = isset($_GET['grade_id']) ? (int)$_GET['grade_id'] : 0;

$grade_query = "SELECT g.*, s.name as subject_name, s.id as subject_id, u.name as student_name
                FROM grades g
                JOIN subjects s ON g.subject_id = s.id
                JOIN users u ON g.student_id = u.id
                WHERE g.id = :grade_id AND s.teacher_id = :teacher_id";
$grade_stmt = $db->prepare($grade_query);
$grade_stmt->bindParam(':grade_id', $grade_id);
$grade_stmt->bindParam(':teacher_id', $teacher_id);
$grade_stmt->execute();

if ($grade_stmt->rowCount() == 0) {
    header("Location: all_grades.php");
    exit();
}
$grade = $grade_stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $grade_value = (float)$_POST['grade_value'];
    $exam_name = htmlspecialchars(strip_tags($_POST['exam_name']));
    $exam_date = $_POST['exam_date'];
    $term = htmlspecialchars(strip_tags($_POST['term']));
    $notes = htmlspecialchars(strip_tags($_POST['notes']));
    
    if ($grade_value < 0 || $grade_value > 100) {
        $error = "❌ الدرجة يجب أن تكون بين 0 و 100";
    } elseif (empty($exam_name)) {
        $error = "❌ يرجى إدخال اسم الاختبار";
    } else {
        $update_query = "UPDATE grades SET grade_value = :grade_value, exam_name = :exam_name, 
                         exam_date = :exam_date, term = :term, notes = :notes 
                         WHERE id = :grade_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':grade_value', $grade_value);
        $update_stmt->bindParam(':exam_name', $exam_name);
        $update_stmt->bindParam(':exam_date', $exam_date);
        $update_stmt->bindParam(':term', $term);
        $update_stmt->bindParam(':notes', $notes);
        $update_stmt->bindParam(':grade_id', $grade_id);
        
        if ($update_stmt->execute()) {
            $success = "✅ تم تحديث الدرجة بنجاح";
            $grade['grade_value'] = $grade_value;
            $grade['exam_name'] = $exam_name;
            $grade['exam_date'] = $exam_date;
            $grade['term'] = $term;
            $grade['notes'] = $notes;
        } else {
            $error = "❌ فشل تحديث الدرجة";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل درجة - نظام إدارة المدرسة</title>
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
                    <h3>✏️ تعديل درجة</h3>
                    <p class="text-muted mb-0">
                        المادة: <?php echo htmlspecialchars($grade['subject_name']); ?> | 
                        الطالب: <?php echo htmlspecialchars($grade['student_name']); ?>
                    </p>
                </div>

                <div class="p-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-edit"></i> تعديل الدرجة</h5>
                        </div>
                        <div class="card-body">
                            <?php if($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📝 اسم الاختبار/الواجب</label>
                                        <input type="text" name="exam_name" class="form-control" required 
                                               value="<?php echo htmlspecialchars($grade['exam_name']); ?>">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📊 الدرجة (0-100)</label>
                                        <input type="number" name="grade_value" class="form-control" 
                                               step="0.01" min="0" max="100" required
                                               value="<?php echo $grade['grade_value']; ?>">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📅 تاريخ الاختبار</label>
                                        <input type="date" name="exam_date" class="form-control" required
                                               value="<?php echo $grade['exam_date']; ?>">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📚 الفصل الدراسي</label>
                                        <select name="term" class="form-control" required>
                                            <option value="الفصل الأول" <?php echo ($grade['term'] == 'الفصل الأول') ? 'selected' : ''; ?>>الفصل الأول</option>
                                            <option value="الفصل الثاني" <?php echo ($grade['term'] == 'الفصل الثاني') ? 'selected' : ''; ?>>الفصل الثاني</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">📝 ملاحظات (اختياري)</label>
                                        <textarea name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($grade['notes']); ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="text-center mt-3">
                                    <button type="submit" class="btn btn-primary px-5">
                                        <i class="fas fa-save"></i> تحديث الدرجة
                                    </button>
                                    <a href="all_grades.php" class="btn btn-secondary px-5">
                                        <i class="fas fa-arrow-right"></i> العودة
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/alerts.js"></script>
</body>
</html>