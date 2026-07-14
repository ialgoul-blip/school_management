<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// حذف مادة
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $delete_query = "DELETE FROM subjects WHERE id = :id";
    $delete_stmt = $db->prepare($delete_query);
    $delete_stmt->bindParam(':id', $delete_id);
    if ($delete_stmt->execute()) {
        header("Location: index.php?msg=deleted");
        exit();
    }
}

$query = "SELECT s.*, c.name as class_name, u.name as teacher_name 
          FROM subjects s
          JOIN classes c ON s.class_id = c.id
          JOIN users u ON s.teacher_id = u.id
          ORDER BY s.name";
$stmt = $db->prepare($query);
$stmt->execute();
$subjects = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المواد - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif; }
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar .active { background: rgba(255,255,255,0.3); }
        .header { background: white; padding: 15px 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .btn-admin { background: #11998e; color: white; }
        .btn-admin:hover { background: #0e7a6e; color: white; }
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
                    <h3>📚 إدارة المواد</h3>
                    <p class="text-muted mb-0">إضافة، تعديل، حذف وعرض المواد الدراسية</p>
                </div>

                <div class="p-4">
                    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                        <div class="alert alert-success">✅ تم حذف المادة بنجاح</div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-header" style="background: #11998e; color: white;">
                            <h5 class="mb-0 d-inline-block"><i class="fas fa-book"></i> قائمة المواد</h5>
                            <a href="create.php" class="btn btn-light btn-sm float-start" style="color: #11998e;">➕ إضافة مادة جديدة</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>اسم المادة</th>
                                            <th>الصف</th>
                                            <th>المعلم</th>
                                            <th>الوصف</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($subjects) > 0): ?>
                                            <?php $counter = 1; foreach($subjects as $subject): ?>
                                                <tr>
                                                    <td><?php echo $counter++; ?></td>
                                                    <td><strong><?php echo htmlspecialchars($subject['name']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($subject['class_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($subject['teacher_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($subject['description']) ?: '---'; ?></td>
                                                    <td>
                                                        <a href="edit.php?id=<?php echo $subject['id']; ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-edit"></i> تعديل
                                                        </a>
                                                        <a href="?delete=<?php echo $subject['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذه المادة؟ سيتم حذف جميع درجاتها وتسجيلاتها!')">
                                                            <i class="fas fa-trash"></i> حذف
                                                        </a>
                                                    </div>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="6" class="text-center">لا توجد بيانات</div></div>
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