<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// إنشاء مجلد uploads إذا لم يكن موجوداً
$upload_dir = '../../uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// جلب بيانات المستخدم
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: index.php");
    exit();
}
$user = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = htmlspecialchars(strip_tags($_POST['name']));
    $phone = htmlspecialchars(strip_tags($_POST['phone']));
    $role = $_POST['role'];
    $new_password = $_POST['new_password'];

    $update_fields = [];
    $params = [':id' => $user_id];

    if (!empty($name)) {
        $update_fields[] = "name = :name";
        $params[':name'] = $name;
    }

    if (!empty($phone)) {
        $update_fields[] = "phone = :phone";
        $params[':phone'] = $phone;
    }

    if (!empty($role)) {
        $update_fields[] = "role = :role";
        $params[':role'] = $role;
    }

    // رفع الصورة الجديدة
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['profile_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            // حذف الصورة القديمة إذا وجدت
            if (!empty($user['image']) && file_exists('../../' . $user['image'])) {
                unlink('../../' . $user['image']);
            }

            $new_filename = time() . '_' . uniqid() . '.' . $ext;
            $image_path = 'uploads/' . $new_filename;
            move_uploaded_file($_FILES['profile_image']['tmp_name'], '../../' . $image_path);

            $update_fields[] = "image = :image";
            $params[':image'] = $image_path;
        } else {
            $error = "❌ صورة غير صالحة. الأنواع المسموحة: jpg, jpeg, png, gif, webp";
        }
    }

    if (!empty($new_password)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_fields[] = "password = :password";
        $params[':password'] = $hashed_password;
    }

    if (empty($error) && !empty($update_fields)) {
        $update_query = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = :id";
        $update_stmt = $db->prepare($update_query);

        try {
            if ($update_stmt->execute($params)) {
                $success = "✅ تم تحديث المستخدم بنجاح";
                // Refresh user data
                $stmt->execute();
                $user = $stmt->fetch();
            } else {
                $error = "❌ فشل تحديث المستخدم";
            }
        } catch (PDOException $e) {
            $error = "خطأ: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل مستخدم - نظام إدارة المدرسة</title>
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

        .profile-image {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #11998e;
        }

        .image-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-top: 10px;
            border: 3px solid #28a745;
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
                    <h3>✏️ تعديل مستخدم</h3>
                    <p class="text-muted mb-0">تعديل بيانات المستخدم</p>
                </div>

                <div class="p-4">
                    <div class="card">
                        <div class="card-header" style="background: #11998e; color: white;">
                            <h5 class="mb-0"><i class="fas fa-user-edit"></i> بيانات المستخدم</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>

                            <div class="text-center mb-4">
                                <?php if (!empty($user['image']) && file_exists('../../' . $user['image'])): ?>
                                    <img src="../../<?php echo $user['image']; ?>" class="profile-image" alt="صورة المستخدم">
                                <?php else: ?>
                                    <img src="https://ui-avatars.com/api/?background=11998e&color=fff&name=<?php echo urlencode($user['name']); ?>" class="profile-image" alt="صورة افتراضية">
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">👤 الاسم الكامل</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>">
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📧 البريد الإلكتروني</label>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                        <small class="text-muted">لا يمكن تغيير البريد الإلكتروني</small>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">📱 رقم الجوال</label>
                                        <input type="tel" name="phone" class="form-control" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($user['phone']); ?>">
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">🎓 الدور</label>
                                        <select name="role" class="form-control">
                                            <option value="student" <?php echo $user['role'] == 'student' ? 'selected' : ''; ?>>طالب</option>
                                            <option value="teacher" <?php echo $user['role'] == 'teacher' ? 'selected' : ''; ?>>معلم</option>
                                            <?php if ($_SESSION['user_id'] != $user['id']): ?>
                                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>مدير</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">🖼️ تغيير الصورة الشخصية</label>
                                        <input type="file" name="profile_image" class="form-control" accept="image/*" onchange="previewImage(event)">
                                        <div id="imagePreviewContainer" class="text-center mt-2"></div>
                                        <small class="text-muted">الأنواع المسموحة: JPG, PNG, GIF, WEBP</small>
                                    </div>
                                </div>

                                <hr>

                                <h5>🔐 تغيير كلمة المرور</h5>
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">كلمة المرور الجديدة (اتركها فارغة إذا لم تريد التغيير)</label>
                                        <input type="password" name="new_password" class="form-control" minlength="6">
                                    </div>
                                </div>

                                <div class="text-center mt-3">
                                    <button type="submit" class="btn btn-admin px-5">
                                        <i class="fas fa-save"></i> تحديث المستخدم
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

    <script>
        function previewImage(event) {
            const container = document.getElementById('imagePreviewContainer');
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    container.innerHTML = `<img src="${e.target.result}" class="image-preview" alt="معاينة الصورة">`;
                }
                reader.readAsDataURL(file);
            } else {
                container.innerHTML = '';
            }
        }
    </script>

    <script src="../../assets/js/alerts.js"></script>
</body>

</html>