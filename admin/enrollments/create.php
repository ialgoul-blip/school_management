<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// جلب الطلاب
$students_query = "SELECT id, name FROM users WHERE role = 'student' ORDER BY name";
$students_stmt = $db->prepare($students_query);
$students_stmt->execute();
$students = $students_stmt->fetchAll();

// جلب المواد
$subjects_query = "SELECT s.id, s.name as subject_name, c.name as class_name 
                   FROM subjects s
                   JOIN classes c ON s.class_id = c.id
                   ORDER BY s.name";
$subjects_stmt = $db->prepare($subjects_query);
$subjects_stmt->execute();
$subjects = $subjects_stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = (int)$_POST['student_id'];
    $subject_id = (int)$_POST['subject_id'];
    $enrollment_date = $_POST['enrollment_date'];
    $status = $_POST['status'];

    if (empty($student_id) || empty($subject_id) || empty($enrollment_date)) {
        $error = "❌ جميع الحقول مطلوبة";
    } else {
        // ✅ التحقق من عدم وجود تسجيل مكرر
        $check_query = "SELECT id, status FROM enrollments WHERE student_id = :student_id AND subject_id = :subject_id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':student_id', $student_id);
        $check_stmt->bindParam(':subject_id', $subject_id);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $existing = $check_stmt->fetch();
            $status_text = ($existing['status'] == 'active') ? 'نشط' : (($existing['status'] == 'completed') ? 'مكتمل' : 'منسحب');
            $error = "❌ هذا الطالب مسجل بالفعل في هذه المادة! (الحالة الحالية: $status_text)";
        } else {
            // إدراج التسجيل الجديد
            $query = "INSERT INTO enrollments (student_id, subject_id, enrollment_date, status) 
                      VALUES (:student_id, :subject_id, :enrollment_date, :status)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':subject_id', $subject_id);
            $stmt->bindParam(':enrollment_date', $enrollment_date);
            $stmt->bindParam(':status', $status);

            if ($stmt->execute()) {
                $success = "✅ تم تسجيل الطالب بنجاح";
                $_POST = [];
            } else {
                $error = "❌ فشل تسجيل الطالب";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل طالب - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f5f5f5;
            font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif;
        }

        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            transition: 0.3s;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .sidebar .active {
            background: rgba(255, 255, 255, 0.3);
        }

        .header {
            background: white;
            padding: 15px 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-admin {
            background: #11998e;
            color: white;
        }

        .btn-admin:hover {
            background: #0e7a6e;
            color: white;
        }

        .info-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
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
                <a href="../dashboard.php">📊 الرئيسية</a>
                <a href="../users/index.php">👥 إدارة المستخدمين</a>
                <a href="../classes/index.php">🏫 إدارة الصفوف</a>
                <a href="../subjects/index.php">📚 إدارة المواد</a>
                <a href="index.php" class="active">📝 تسجيل الطلاب</a>
                <hr class="bg-light">
                <a href="../profile.php">👤 ملفي الشخصي</a>
                <a href="../../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>➕ تسجيل طالب في مادة</h3>
                    <p class="text-muted mb-0">تسجيل طالب في مادة دراسية</p>
                </div>

                <div class="p-4">
                    <div class="card shadow-sm">
                        <div class="card-header" style="background: #11998e; color: white;">
                            <h5 class="mb-0"><i class="fas fa-user-graduate"></i> بيانات التسجيل</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label">👨‍🎓 الطالب</label>
                                    <select name="student_id" class="form-control" required>
                                        <option value="">اختر الطالب</option>
                                        <?php foreach ($students as $student): ?>
                                            <option value="<?php echo $student['id']; ?>" <?php echo (isset($_POST['student_id']) && $_POST['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($student['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">📚 المادة</label>
                                    <select name="subject_id" class="form-control" required>
                                        <option value="">اختر المادة</option>
                                        <?php foreach ($subjects as $subject): ?>
                                            <option value="<?php echo $subject['id']; ?>" <?php echo (isset($_POST['subject_id']) && $_POST['subject_id'] == $subject['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($subject['subject_name']); ?> (<?php echo htmlspecialchars($subject['class_name']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">📅 تاريخ التسجيل</label>
                                    <input type="date" name="enrollment_date" class="form-control" required value="<?php echo isset($_POST['enrollment_date']) ? $_POST['enrollment_date'] : date('Y-m-d'); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">📌 الحالة</label>
                                    <select name="status" class="form-control" required>
                                        <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'active') ? 'selected' : ''; ?>>✅ نشط</option>
                                        <option value="completed" <?php echo (isset($_POST['status']) && $_POST['status'] == 'completed') ? 'selected' : ''; ?>>📖 مكتمل</option>
                                    </select>
                                    <small class="text-muted">ملاحظة: لا يمكن تسجيل طالب في نفس المادة مرتين</small>
                                </div>

                                <div class="text-center mt-3">
                                    <button type="submit" class="btn btn-admin px-5">
                                        <i class="fas fa-save"></i> حفظ التسجيل
                                    </button>
                                    <a href="index.php" class="btn btn-secondary px-5">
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

    <script src="../../assets/js/alerts.js"></script>
</body>

</html>