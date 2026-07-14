<?php
session_start();
require_once '../config/database.php';

// التحقق من الصلاحية
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// إحصائيات
$stats = [];

// عدد المستخدمين
$query = "SELECT 
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
            SUM(CASE WHEN role = 'teacher' THEN 1 ELSE 0 END) as teachers,
            SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as students
          FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['users'] = $stmt->fetch();

// عدد الصفوف
$query = "SELECT COUNT(*) as total FROM classes";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['classes'] = $stmt->fetch()['total'];

// عدد المواد
$query = "SELECT COUNT(*) as total FROM subjects";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['subjects'] = $stmt->fetch()['total'];

// عدد التسجيلات النشطة
$query = "SELECT COUNT(*) as total FROM enrollments WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['enrollments'] = $stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدير - نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f5f5f5;
            font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif;
        }

        /* Admin Sidebar - لون أخضر/أزرق */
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

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #11998e;
        }

        .stat-label {
            font-size: 16px;
            color: #666;
            margin-top: 10px;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center p-4">
                    <h4 style="font-size: 18px;">🏫 نظام المدرسة</h4>
                    <p class="small">مرحباً <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                </div>
                <hr class="bg-light">
                <a href="dashboard.php" class="active">📊 الرئيسية</a>
                <a href="users/index.php">👥 إدارة المستخدمين</a>
                <a href="classes/index.php">🏫 إدارة الصفوف</a>
                <a href="subjects/index.php">📚 إدارة المواد</a>
                <a href="enrollments/index.php">📝 تسجيل الطلاب</a>
                <hr class="bg-light">
                <a href="profile.php">👤 ملفي الشخصي</a>
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📊 لوحة تحكم المدير</h3>
                    <p class="text-muted mb-0">مرحباً بك في نظام إدارة المدرسة</p>
                </div>

                <div class="p-4">
                    <!-- Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['users']['admins'] + $stats['users']['teachers'] + $stats['users']['students']; ?></div>
                                <div class="stat-label">إجمالي المستخدمين</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['users']['teachers']; ?></div>
                                <div class="stat-label">المعلمين</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['users']['students']; ?></div>
                                <div class="stat-label">الطلاب</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['classes']; ?></div>
                                <div class="stat-label">الصفوف</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['subjects']; ?></div>
                                <div class="stat-label">المواد الدراسية</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['enrollments']; ?></div>
                                <div class="stat-label">تسجيلات الطلاب</div>
                            </div>
                        </div>
                    </div>

                    <!-- Welcome Message -->
                    <div class="alert alert-success">
                        <h5>👋 مرحباً بك يا <?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
                        <p>يمكنك من خلال لوحة التحكم إدارة المستخدمين والصفوف والمواد الدراسية.</p>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" style="background: #11998e; color: white;">
                                    <h5 class="mb-0">⚡ إجراءات سريعة</h5>
                                </div>
                                <div class="card-body">
                                    <a href="users/create.php" class="btn btn-outline-success m-1">➕ إضافة مستخدم جديد</a>
                                    <a href="classes/create.php" class="btn btn-outline-primary m-1">➕ إضافة صف جديد</a>
                                    <a href="subjects/create.php" class="btn btn-outline-info m-1">📖 إضافة مادة جديدة</a>
                                    <a href="enrollments/create.php" class="btn btn-outline-warning m-1">📝 تسجيل طالب في مادة</a>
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