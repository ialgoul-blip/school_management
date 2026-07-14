<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// ========== التأكد من وجود المستخدمين الثلاثة بكلمات مرور صحيحة ==========
$default_users = [
    ['name' => 'مدير المدرسة', 'email' => 'admin@school.com', 'phone' => '0500000001', 'password' => 'admin123', 'role' => 'admin'],
    ['name' => 'أحمد المعلم', 'email' => 'teacher@school.com', 'phone' => '0500000002', 'password' => 'teacher123', 'role' => 'teacher'],
    ['name' => 'سعيد الطالب', 'email' => 'student@school.com', 'phone' => '0500000003', 'password' => 'student123', 'role' => 'student']
];

foreach ($default_users as $user) {
    // التحقق إذا كان المستخدم موجود
    $check_query = "SELECT id, password FROM users WHERE email = :email";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':email', $user['email']);
    $check_stmt->execute();
    
    $hashed_password = password_hash($user['password'], PASSWORD_DEFAULT);
    
    if ($check_stmt->rowCount() > 0) {
        // المستخدم موجود، تحقق من كلمة المرور
        $existing_user = $check_stmt->fetch();
        if (!password_verify($user['password'], $existing_user['password'])) {
            // كلمة المرور غير صحيحة، قم بتحديثها
            $update_query = "UPDATE users SET password = :password WHERE email = :email";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':password', $hashed_password);
            $update_stmt->bindParam(':email', $user['email']);
            $update_stmt->execute();
        }
    } else {
        // المستخدم غير موجود، قم بإضافته
        $insert_query = "INSERT INTO users (name, email, phone, password, role) 
                         VALUES (:name, :email, :phone, :password, :role)";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':name', $user['name']);
        $insert_stmt->bindParam(':email', $user['email']);
        $insert_stmt->bindParam(':phone', $user['phone']);
        $insert_stmt->bindParam(':password', $hashed_password);
        $insert_stmt->bindParam(':role', $user['role']);
        $insert_stmt->execute();
    }
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION['role'] == 'teacher') {
        header("Location: teacher/dashboard.php");
    } elseif ($_SESSION['role'] == 'student') {
        header("Location: student/dashboard.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = htmlspecialchars(strip_tags($_POST['email']));
    $password = $_POST['password'];

    try {
        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_image'] = $user['image'];

                if (isset($_POST['remember'])) {
                    setcookie('user_email', $email, time() + (86400 * 7), "/");
                }

                if ($user['role'] == 'admin') {
                    header("Location: admin/dashboard.php");
                } elseif ($user['role'] == 'teacher') {
                    header("Location: teacher/dashboard.php");
                } else {
                    header("Location: student/dashboard.php");
                }
                exit();
            } else {
                $error = "❌ كلمة مرور غير صحيحة";
            }
        } else {
            $error = "❌ لم يتم العثور على حساب بهذا البريد الإلكتروني";
        }
    } catch (PDOException $e) {
        $error = "خطأ في قاعدة البيانات: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دخول - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif;
        }
        .login-card {
            max-width: 450px;
            margin: 80px auto;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            border-radius: 20px 20px 0 0;
            padding: 30px;
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 100%;
            padding: 12px;
            font-size: 18px;
            font-weight: bold;
        }
        .btn-login:hover { transform: translateY(-2px); color: white; }
        .btn-register {
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: white;
            font-size: 16px;
            font-weight: bold;
        }
        .btn-register:hover { background: #218838; color: white; }
        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
        }
        .password-wrapper {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
            font-size: 16px;
            z-index: 10;
        }
        .password-toggle:hover {
            color: #667eea;
        }
        .password-wrapper input {
            padding-left: 40px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card login-card">
            <div class="card-header">
                <h2>🏫 نظام إدارة المدرسة</h2>
                <p>تسجيل الدخول إلى النظام</p>
            </div>
            <div class="card-body p-4">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">📧 البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control" required 
                               value="<?php echo isset($_COOKIE['user_email']) ? htmlspecialchars($_COOKIE['user_email']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">🔑 كلمة المرور</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="password" class="form-control" required>
                            <button type="button" class="password-toggle" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">تذكرني</label>
                    </div>
                    
                    <button type="submit" name="login" class="btn btn-login mb-3">🔐 دخول</button>
                </form>
                
                <hr>
                
                <button onclick="window.location.href='register.php'" class="btn btn-register">
                    📝 تسجيل حساب جديد
                </button>
                
                <div class="info-box">
                    <h6 class="text-center">📋 بيانات تسجيل الدخول التجريبية</h6>
                    <hr>
                    <p><strong>مدير:</strong> admin@school.com / admin123</p>
                    <p><strong>معلم:</strong> teacher@school.com / teacher123</p>
                    <p><strong>طالب:</strong> student@school.com / student123</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // إظهار/إخفاء كلمة المرور
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            // تبديل نوع input بين password و text
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // تبديل الأيقونة
            const icon = this.querySelector('i');
            if (type === 'text') {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>