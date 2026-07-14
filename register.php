<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

// إنشاء مجلد uploads إذا لم يكن موجوداً
$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();

    $name = htmlspecialchars(strip_tags($_POST['name']));
    $email = htmlspecialchars(strip_tags($_POST['email']));
    $phone = htmlspecialchars(strip_tags($_POST['phone']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = 'student';

    // رفع الصورة
    $image_path = '';
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['profile_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = time() . '_' . uniqid() . '.' . $ext;
            $image_path = $upload_dir . $new_filename;
            move_uploaded_file($_FILES['profile_image']['tmp_name'], $image_path);
        } else {
            $error = "❌ صورة غير صالحة. الأنواع المسموحة: jpg, jpeg, png, gif, webp";
        }
    }

    if (empty($error)) {
        if (empty($name) || empty($email) || empty($phone) || empty($password)) {
            $error = "❌ جميع الحقول مطلوبة";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "❌ البريد الإلكتروني غير صحيح";
        } elseif (strlen($password) < 6) {
            $error = "❌ كلمة المرور يجب أن تكون 6 أحرف على الأقل";
        } elseif ($password != $confirm_password) {
            $error = "❌ كلمة المرور وتأكيدها غير متطابقين";
        } else {
            try {
                $check_query = "SELECT id FROM users WHERE email = :email";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(':email', $email);
                $check_stmt->execute();

                if ($check_stmt->rowCount() > 0) {
                    $error = "❌ هذا البريد الإلكتروني مسجل بالفعل";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    $query = "INSERT INTO users (name, email, phone, password, role, image) 
                              VALUES (:name, :email, :phone, :password, :role, :image)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':password', $hashed_password);
                    $stmt->bindParam(':role', $role);
                    $stmt->bindParam(':image', $image_path);

                    if ($stmt->execute()) {
                        $user_id = $db->lastInsertId();
                        $_SESSION['user_id'] = $user_id;
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                        $_SESSION['role'] = 'student';
                        $_SESSION['user_image'] = $image_path;

                        header("Location: student/dashboard.php");
                        exit();
                    } else {
                        $error = "❌ فشل التسجيل، حاول مرة أخرى";
                    }
                }
            } catch (PDOException $e) {
                $error = "خطأ في قاعدة البيانات: " . $e->getMessage();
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
    <title>تسجيل جديد - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif;
            padding: 20px;
        }

        .register-card {
            max-width: 600px;
            margin: 40px auto;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            text-align: center;
            border-radius: 20px 20px 0 0;
            padding: 30px;
        }

        .btn-register {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            width: 100%;
            padding: 12px;
            font-size: 18px;
            font-weight: bold;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            color: white;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            font-size: 16px;
            font-weight: bold;
        }

        .btn-login:hover {
            background: #5a67d8;
            color: white;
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
    <div class="container">
        <div class="card register-card">
            <div class="card-header">
                <h2>📝 تسجيل حساب جديد</h2>
                <p>انضم إلى نظام إدارة المدرسة</p>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">👤 الاسم الكامل</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">📧 البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">📱 رقم الجوال</label>
                        <input type="tel" name="phone" class="form-control" required pattern="[0-9]{10}" placeholder="05xxxxxxxx">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">🖼️ الصورة الشخصية (اختياري)</label>
                        <input type="file" name="profile_image" class="form-control" accept="image/*" onchange="previewImage(event)">
                        <div id="imagePreviewContainer" class="text-center mt-2"></div>
                        <small class="text-muted">الأنواع المسموحة: JPG, PNG, GIF, WEBP</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">🔑 كلمة المرور</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                        <small class="text-muted">كلمة المرور يجب أن تكون 6 أحرف على الأقل</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">🔑 تأكيد كلمة المرور</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                    </div>

                    <button type="submit" class="btn btn-register">✅ تسجيل حساب</button>
                </form>

                <hr>

                <button onclick="window.location.href='login.php'" class="btn btn-login">
                    🔐 لديك حساب؟ سجل دخولك
                </button>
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

    <script src="assets/js/alerts.js"></script>
</body>

</html>