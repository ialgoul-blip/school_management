<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// حذف مستخدم
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    
    // جلب الصورة قبل الحذف
    $img_query = "SELECT image FROM users WHERE id = :id";
    $img_stmt = $db->prepare($img_query);
    $img_stmt->bindParam(':id', $delete_id);
    $img_stmt->execute();
    $user_img = $img_stmt->fetch();
    
    if (!empty($user_img['image']) && file_exists('../../' . $user_img['image'])) {
        unlink('../../' . $user_img['image']);
    }
    
    $delete_query = "DELETE FROM users WHERE id = :id AND role != 'admin'";
    $delete_stmt = $db->prepare($delete_query);
    $delete_stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
    if ($delete_stmt->execute()) {
        header("Location: index.php?msg=deleted");
        exit();
    }
}

// جلب جميع المستخدمين
$query = "SELECT * FROM users ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - نظام إدارة المدرسة</title>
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
        .table th, .table td { vertical-align: middle; text-align: center; }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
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
                <a href="index.php" class="active">👥 إدارة المستخدمين</a>
                <a href="../classes/index.php">🏫 إدارة الصفوف</a>
                <a href="../subjects/index.php">📚 إدارة المواد</a>
                <a href="../enrollments/index.php">📝 تسجيل الطلاب</a>
                <hr class="bg-light">
                <a href="../profile.php">👤 ملفي الشخصي</a>
                <a href="../../logout.php">🚪 تسجيل خروج</a>
            </div>

            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>👥 إدارة المستخدمين</h3>
                    <p class="text-muted mb-0">إضافة، تعديل، حذف وعرض المستخدمين</p>
                </div>

                <div class="p-4">
                    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                        <div class="alert alert-success">✅ تم حذف المستخدم بنجاح</div>
                    <?php endif; ?>

                    <div class="card shadow-sm">
                        <div class="card-header" style="background: #11998e; color: white;">
                            <h5 class="mb-0 d-inline-block"><i class="fas fa-users"></i> قائمة المستخدمين (<?php echo count($users); ?>)</h5>
                            <a href="create.php" class="btn btn-light btn-sm float-start" style="color: #11998e;">➕ إضافة مستخدم جديد</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>الصورة</th>
                                            <th>الاسم</th>
                                            <th>البريد الإلكتروني</th>
                                            <th>رقم الجوال</th>
                                            <th>الدور</th>
                                            <th>تاريخ التسجيل</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($users) > 0): ?>
                                            <?php $counter = 1; foreach($users as $user): ?>
                                                <tr>
                                                    <td><?php echo $counter++; ?></td>
                                                    <td>
                                                        <?php if(!empty($user['image']) && file_exists('../../' . $user['image'])): ?>
                                                            <img src="../../<?php echo $user['image']; ?>" class="user-avatar" alt="صورة">
                                                        <?php else: ?>
                                                            <img src="https://ui-avatars.com/api/?background=11998e&color=fff&name=<?php echo urlencode($user['name']); ?>" class="user-avatar" alt="صورة">
                                                        <?php endif; ?>
                                                    </div>
                                                    <td class="fw-bold"><?php echo htmlspecialchars($user['name']); ?></div>
                                                    <td><?php echo htmlspecialchars($user['email']); ?></div>
                                                    <td><?php echo htmlspecialchars($user['phone']); ?></div>
                                                    <td>
                                                        <?php
                                                        if($user['role'] == 'admin') echo '<span class="badge bg-danger">مدير</span>';
                                                        elseif($user['role'] == 'teacher') echo '<span class="badge bg-warning">معلم</span>';
                                                        else echo '<span class="badge bg-info">طالب</span>';
                                                        ?>
                                                    </div>
                                                    <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></div>
                                                    <td>
                                                        <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-edit"></i> تعديل
                                                        </a>
                                                        <?php if($user['role'] != 'admin' && $_SESSION['user_id'] != $user['id']): ?>
                                                            <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">
                                                                <i class="fas fa-trash"></i> حذف
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <i class="fas fa-users fa-2x text-muted mb-2 d-block"></i>
                                                    لا توجد بيانات
                                                </div>
                                            </tr>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>