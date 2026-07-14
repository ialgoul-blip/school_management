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
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

$check_query = "SELECT id, name FROM subjects WHERE id = :subject_id AND teacher_id = :teacher_id";
$check_stmt = $db->prepare($check_query);
$check_stmt->bindParam(':subject_id', $subject_id);
$check_stmt->bindParam(':teacher_id', $teacher_id);
$check_stmt->execute();

if ($check_stmt->rowCount() == 0) {
    header("Location: my_subjects.php");
    exit();
}
$subject = $check_stmt->fetch();

$error = '';
$success = '';

$students_query = "SELECT u.id, u.name FROM enrollments e
                   JOIN users u ON e.student_id = u.id
                   WHERE e.subject_id = :subject_id AND e.status = 'active'
                   ORDER BY u.name";
$students_stmt = $db->prepare($students_query);
$students_stmt->bindParam(':subject_id', $subject_id);
$students_stmt->execute();
$students = $students_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = (int)$_POST['student_id'];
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
        $insert_query = "INSERT INTO grades (student_id, subject_id, exam_name, grade_value, exam_date, term, notes) 
                         VALUES (:student_id, :subject_id, :exam_name, :grade_value, :exam_date, :term, :notes)";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':student_id', $student_id);
        $insert_stmt->bindParam(':subject_id', $subject_id);
        $insert_stmt->bindParam(':exam_name', $exam_name);
        $insert_stmt->bindParam(':grade_value', $grade_value);
        $insert_stmt->bindParam(':exam_date', $exam_date);
        $insert_stmt->bindParam(':term', $term);
        $insert_stmt->bindParam(':notes', $notes);
        
        if ($insert_stmt->execute()) {
            $success = "✅ تم إضافة الدرجة بنجاح";
        } else {
            $error = "❌ فشل إضافة الدرجة";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة درجة - نظام إدارة المدرسة</title>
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
                <a href="all_grades.php">📈 جميع الدرجات</a>
                <hr class="bg-light">
                <a href="profile.php">👤 ملفي الشخصي</a>
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📝 إضافة درجة جديدة</h3>
                    <p class="text-muted mb-0">المادة: <?php echo htmlspecialchars($subject['name']); ?></p>
                </div>

                <div class="p-4">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-plus"></i> إضافة درجة</h5>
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
                                        <label class="form-label">👨‍🎓 الطالب</label>
                                        <select name="student_id" class="form-control" required>
                                            <option value="">اختر الطالب</option>
                                            <?php foreach($students as $student): ?>
                                                <option value="<?php echo $student['id']; ?>">
                                                    <?php echo htmlspecialchars($student['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📝 اسم الاختبار/الواجب</label>
                                        <input type="text" name="exam_name" class="form-control" required 
                                               placeholder="مثال: اختبار نهائي، واجب منزلي، مشروع...">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📊 الدرجة (0-100)</label>
                                        <input type="number" name="grade_value" class="form-control" step="0.01" min="0" max="100" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📅 تاريخ الاختبار</label>
                                        <input type="date" name="exam_date" class="form-control" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📚 الفصل الدراسي</label>
                                        <select name="term" class="form-control" required>
                                            <option value="الفصل الأول">الفصل الأول</option>
                                            <option value="الفصل الثاني">الفصل الثاني</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">📝 ملاحظات (اختياري)</label>
                                        <textarea name="notes" class="form-control" rows="3"></textarea>
                                    </div>
                                </div>
                                
                                <div class="text-center mt-3">
                                    <button type="submit" class="btn btn-success px-5">
                                        <i class="fas fa-save"></i> حفظ الدرجة
                                    </button>
                                    <a href="subject_students.php?id=<?php echo $subject_id; ?>" class="btn btn-secondary px-5">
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