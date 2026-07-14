<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$enrollment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// جلب بيانات التسجيل
$query = "SELECT e.*, u.name as student_name, s.name as subject_name, c.name as class_name
          FROM enrollments e
          JOIN users u ON e.student_id = u.id
          JOIN subjects s ON e.subject_id = s.id
          JOIN classes c ON s.class_id = c.id
          WHERE e.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $enrollment_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: index.php");
    exit();
}
$enrollment = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];
    $enrollment_date = $_POST['enrollment_date'];

    $update_query = "UPDATE enrollments SET status = :status, enrollment_date = :enrollment_date WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':status', $status);
    $update_stmt->bindParam(':enrollment_date', $enrollment_date);
    $update_stmt->bindParam(':id', $enrollment_id);

    if ($update_stmt->execute()) {
        $success = "✅ تم تحديث حالة التسجيل بنجاح";
        $enrollment['status'] = $status;
        $enrollment['enrollment_date'] = $enrollment_date;
    } else {
        $error = "❌ فشل تحديث التسجيل";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل تسجيل - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
                    <h3>✏️ تعديل تسجيل</h3>
                    <p class="text-muted mb-0">تعديل حالة تسجيل الطالب في المادة</p>
                </div>

                <div class="p-4">
                    <div class="card shadow-sm">
                        <div class="card-header" style="background: #11998e; color: white;">
                            <h5 class="mb-0"><i class="fas fa-edit"></i> بيانات التسجيل</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>

                            <!-- معلومات الطالب والمادة -->
                            <div class="info-card">
                                <div class="row">
                                    <div class="col-md-4">
                                        <strong>👨‍🎓 الطالب:</strong> <?php echo htmlspecialchars($enrollment['student_name']); ?>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>📚 المادة:</strong> <?php echo htmlspecialchars($enrollment['subject_name']); ?>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>🏫 الصف:</strong> <?php echo htmlspecialchars($enrollment['class_name']); ?>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label">📅 تاريخ التسجيل</label>
                                    <input type="date" name="enrollment_date" class="form-control" required
                                        value="<?php echo $enrollment['enrollment_date']; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">📌 حالة التسجيل</label>
                                    <select name="status" class="form-control" required>
                                        <option value="active" <?php echo $enrollment['status'] == 'active' ? 'selected' : ''; ?>>
                                            ✅ نشط - الطالب لا يزال يدرس المادة
                                        </option>
                                        <option value="completed" <?php echo $enrollment['status'] == 'completed' ? 'selected' : ''; ?>>
                                            📖 مكتمل - انتهى الطالب من دراسة المادة
                                        </option>
                                        <option value="dropped" <?php echo $enrollment['status'] == 'dropped' ? 'selected' : ''; ?>>
                                            ⚠️ منسحب - انسحب الطالب من المادة
                                        </option>
                                    </select>
                                    <small class="text-muted">
                                        تغيير الحالة يؤثر على تقارير الطالب
                                    </small>
                                </div>

                                <div class="text-center mt-3">
                                    <button type="submit" class="btn btn-admin px-5">
                                        <i class="fas fa-save"></i> تحديث التسجيل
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