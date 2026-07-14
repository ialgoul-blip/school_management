<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$subject_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$query = "SELECT * FROM subjects WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $subject_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: index.php");
    exit();
}
$subject = $stmt->fetch();

// جلب الصفوف
$classes_query = "SELECT id, name FROM classes ORDER BY name";
$classes_stmt = $db->prepare($classes_query);
$classes_stmt->execute();
$classes = $classes_stmt->fetchAll();

// جلب المعلمين
$teachers_query = "SELECT id, name FROM users WHERE role = 'teacher' ORDER BY name";
$teachers_stmt = $db->prepare($teachers_query);
$teachers_stmt->execute();
$teachers = $teachers_stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = htmlspecialchars(strip_tags($_POST['name']));
    $class_id = (int)$_POST['class_id'];
    $teacher_id = (int)$_POST['teacher_id'];
    $description = htmlspecialchars(strip_tags($_POST['description']));

    if (empty($name) || empty($class_id) || empty($teacher_id)) {
        $error = "❌ جميع الحقول مطلوبة";
    } else {
        $update_query = "UPDATE subjects SET name = :name, class_id = :class_id, 
                         teacher_id = :teacher_id, description = :description WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':name', $name);
        $update_stmt->bindParam(':class_id', $class_id);
        $update_stmt->bindParam(':teacher_id', $teacher_id);
        $update_stmt->bindParam(':description', $description);
        $update_stmt->bindParam(':id', $subject_id);

        if ($update_stmt->execute()) {
            $success = "✅ تم تحديث المادة بنجاح";
            $subject['name'] = $name;
            $subject['class_id'] = $class_id;
            $subject['teacher_id'] = $teacher_id;
            $subject['description'] = $description;
        } else {
            $error = "❌ فشل تحديث المادة";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل مادة - نظام إدارة المدرسة</title>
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
                <a href="index.php" class="active">📚 إدارة المواد</a>
                <a href="../enrollments/index.php">📝 تسجيل الطلاب</a>
                <hr class="bg-light">
                <a href="../profile.php">👤 ملفي الشخصي</a>
                <a href="../../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>✏️ تعديل مادة</h3>
                    <p class="text-muted mb-0">تعديل بيانات المادة</p>
                </div>

                <div class="p-4">
                    <div class="card">
                        <div class="card-header" style="background: #11998e; color: white;">
                            <h5 class="mb-0"><i class="fas fa-edit"></i> بيانات المادة</h5>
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
                                    <label class="form-label">📚 اسم المادة</label>
                                    <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($subject['name']); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">🏫 الصف</label>
                                    <select name="class_id" class="form-control" required>
                                        <option value="">اختر الصف</option>
                                        <?php foreach ($classes as $class): ?>
                                            <option value="<?php echo $class['id']; ?>" <?php echo $subject['class_id'] == $class['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($class['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">👨‍🏫 المعلم</label>
                                    <select name="teacher_id" class="form-control" required>
                                        <option value="">اختر المعلم</option>
                                        <?php foreach ($teachers as $teacher): ?>
                                            <option value="<?php echo $teacher['id']; ?>" <?php echo $subject['teacher_id'] == $teacher['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($teacher['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">📝 الوصف (اختياري)</label>
                                    <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($subject['description']); ?></textarea>
                                </div>

                                <div class="text-center mt-3">
                                    <button type="submit" class="btn btn-admin px-5">
                                        <i class="fas fa-save"></i> تحديث المادة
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