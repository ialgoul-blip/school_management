<?php
session_start();

// إذا كان المستخدم مسجل دخول، اذهب إلى لوحة التحكم المناسبة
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
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام إدارة المدرسة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', 'Tahoma', 'Segoe UI', Arial, sans-serif;
            background: #f0f2f5;
        }

        /* Custom Font Import */
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap');

        /* Navbar Styles */
        .navbar {
            background: white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            padding: 1rem 0;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .navbar-brand i {
            background: none;
            -webkit-background-clip: unset;
            background-clip: unset;
            color: #667eea;
        }
        .nav-link {
            font-weight: 600;
            color: #4a5568;
            margin: 0 0.5rem;
            transition: 0.3s;
        }
        .nav-link:hover {
            color: #667eea;
        }
        .btn-login-nav {
            border: 2px solid #667eea;
            color: #667eea;
            border-radius: 30px;
            padding: 0.5rem 1.8rem;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-login-nav:hover {
            background: #667eea;
            color: white;
        }
        .btn-register-nav {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 30px;
            padding: 0.5rem 1.8rem;
            font-weight: 600;
            transition: 0.3s;
            margin-right: 0.8rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-register-nav:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 140px 0 100px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            position: relative;
            z-index: 10;
        }
        .hero p {
            font-size: 1.2rem;
            opacity: 0.95;
            margin-bottom: 2rem;
            position: relative;
            z-index: 10;
        }
        .hero-buttons {
            position: relative;
            z-index: 10;
        }
        .btn-hero-login {
            background: white;
            color: #667eea;
            border-radius: 50px;
            padding: 0.8rem 2.5rem;
            font-weight: 700;
            font-size: 1.1rem;
            transition: 0.3s;
            margin: 0 0.5rem;
            border: none;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
        }
        .btn-hero-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            color: #667eea;
        }
        .btn-hero-register {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            color: white;
            border-radius: 50px;
            padding: 0.8rem 2.5rem;
            font-weight: 700;
            font-size: 1.1rem;
            transition: 0.3s;
            margin: 0 0.5rem;
            border: 2px solid white;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
        }
        .btn-hero-register:hover {
            background: white;
            color: #667eea;
            transform: translateY(-3px);
        }

        /* Section Headers */
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        .section-header h2 {
            font-size: 2.2rem;
            font-weight: 800;
            color: #2d3748;
            margin-bottom: 0.8rem;
        }
        .section-header p {
            font-size: 1rem;
            color: #718096;
        }
        .section-header .divider {
            width: 80px;
            height: 4px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 1rem auto 0;
            border-radius: 2px;
        }

        /* Features Section */
        .features {
            padding: 80px 0;
            background: white;
        }
        .feature-card {
            background: #f8f9fc;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
            border: 1px solid #e9ecef;
        }
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 35px rgba(0,0,0,0.1);
            border-color: transparent;
        }
        .feature-icon {
            width: 85px;
            height: 85px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
        }
        .feature-icon i {
            font-size: 2.2rem;
            color: white;
        }
        .feature-card h4 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #2d3748;
        }
        .feature-card p {
            color: #718096;
            line-height: 1.7;
            font-size: 0.9rem;
        }

        /* Roles Section */
        .roles {
            padding: 80px 0;
            background: #f8f9fc;
        }
        .role-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .role-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .role-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
        }
        .role-icon.admin {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        .role-icon.teacher {
            background: linear-gradient(135deg, #ff9800 0%, #f44336 100%);
        }
        .role-icon.student {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .role-icon i {
            font-size: 2rem;
            color: white;
        }
        .role-card h4 {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
            color: #2d3748;
        }
        .role-card ul {
            text-align: right;
            padding-right: 1.2rem;
            margin-top: 1rem;
        }
        .role-card li {
            margin-bottom: 0.7rem;
            color: #4a5568;
            font-size: 0.9rem;
        }
        .role-card li i {
            margin-left: 0.5rem;
            font-size: 0.8rem;
        }

        /* Stats Section */
        .stats {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 60px 0;
            color: white;
        }
        .stat-item {
            text-align: center;
            padding: 1rem;
        }
        .stat-number {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }

        /* Footer */
        .footer {
            background: #1a202c;
            color: #a0aec0;
            padding: 50px 0 20px;
        }
        .footer h5 {
            color: white;
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
        }
        .footer p {
            line-height: 1.8;
            font-size: 0.85rem;
        }
        .footer-links {
            list-style: none;
            padding: 0;
        }
        .footer-links li {
            margin-bottom: 0.6rem;
        }
        .footer-links a {
            color: #a0aec0;
            text-decoration: none;
            transition: 0.3s;
            font-size: 0.85rem;
        }
        .footer-links a:hover {
            color: #667eea;
            padding-right: 5px;
        }
        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid #2d3748;
            font-size: 0.8rem;
        }
        .credential-box {
            background: rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 1rem;
            margin-top: 1rem;
        }
        .credential-box p {
            margin-bottom: 0.3rem;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .hero h1 { font-size: 2rem; }
            .hero p { font-size: 1rem; }
            .section-header h2 { font-size: 1.8rem; }
            .navbar-brand { font-size: 1.2rem; }
            .btn-hero-login, .btn-hero-register { padding: 0.6rem 1.5rem; font-size: 0.9rem; }
            .hero { padding: 120px 0 80px; }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-school me-2"></i> نظام إدارة المدرسة
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="#home">الرئيسية</a></li>
                    <li class="nav-item"><a class="nav-link" href="#features">المميزات</a></li>
                    <li class="nav-item"><a class="nav-link" href="#roles">الصلاحيات</a></li>
                </ul>
                <div>
                    <a href="login.php" class="btn-login-nav">دخول</a>
                    <a href="register.php" class="btn-register-nav">تسجيل جديد</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="container text-center">
            <h1>🏫 نظام إدارة المدرسة المتكامل</h1>
            <p>حل متكامل لإدارة الطلاب والمعلمين والدرجات بكل سهولة واحترافية</p>
            <div class="hero-buttons">
                <a href="login.php" class="btn-hero-login">🔐 تسجيل الدخول</a>
                <a href="register.php" class="btn-hero-register">📝 إنشاء حساب جديد</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="container">
            <div class="section-header">
                <h2>✨ مميزات النظام</h2>
                <p>نظام متكامل يلبي جميع احتياجات إدارة المدرسة</p>
                <div class="divider"></div>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4>إدارة المستخدمين</h4>
                        <p>إضافة وتعديل وحذف وعرض جميع المستخدمين (طلاب، معلمين، مدراء) بكل سهولة</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chalkboard"></i>
                        </div>
                        <h4>إدارة الصفوف والمواد</h4>
                        <p>إنشاء الصفوف الدراسية والمواد مع ربطها بالمعلمين المناسبين</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <h4>نظام الدرجات GPA</h4>
                        <p>إدارة درجات الطلاب وحساب المعدل التراكمي (GPA) تلقائياً</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4>تقارير وإحصائيات</h4>
                        <p>عرض إحصائيات دقيقة عن عدد الطلاب والمعلمين والمواد</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>نظام أمان متكامل</h4>
                        <p>تشفير كلمات المرور والحماية من هجمات SQL Injection و XSS</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4>تصميم متجاوب</h4>
                        <p>يعمل على جميع الأجهزة (كمبيوتر، تابلت، جوال) بكل سلاسة</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Roles Section -->
    <section id="roles" class="roles">
        <div class="container">
            <div class="section-header">
                <h2>👥 صلاحيات المستخدمين</h2>
                <p>كل دور له صلاحيات محددة تتناسب مع مهامه</p>
                <div class="divider"></div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="role-card">
                        <div class="role-icon admin">
                            <i class="fas fa-crown"></i>
                        </div>
                        <h4>مدير المدرسة</h4>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check-circle text-success me-2"></i> إدارة جميع المستخدمين</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> إدارة الصفوف والمواد</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> تسجيل الطلاب في المواد</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> عرض جميع الإحصائيات</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> صلاحية كاملة للنظام</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="role-card">
                        <div class="role-icon teacher">
                            <i class="fas fa-chalkboard-user"></i>
                        </div>
                        <h4>المعلم</h4>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check-circle text-success me-2"></i> عرض المواد التي يدرسها</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> عرض طلاب مادته</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> إضافة وتعديل الدرجات</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> تحديد إكمال المادة</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> تعديل ملفه الشخصي</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="role-card">
                        <div class="role-icon student">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h4>الطالب</h4>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check-circle text-success me-2"></i> عرض المواد المسجل فيها</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> عرض درجاته والمعدل</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> عرض تفاصيل المواد</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> متابعة تقدمه الدراسي</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> تعديل ملفه الشخصي</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-3 col-sm-6">
                    <div class="stat-item">
                        <div class="stat-number">3</div>
                        <div class="stat-label">أدوار مختلفة</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-item">
                        <div class="stat-number">5+</div>
                        <div class="stat-label">جداول رئيسية</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-item">
                        <div class="stat-number">100%</div>
                        <div class="stat-label">نظام آمن</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-item">
                        <div class="stat-number">24/7</div>
                        <div class="stat-label">دعم فني</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-school me-2"></i> نظام إدارة المدرسة</h5>
                    <p>نظام متكامل لإدارة المدرسة يساعد في تنظيم العملية التعليمية وإدارة الطلاب والمعلمين والدرجات بكفاءة عالية.</p>
                </div>
                <div class="col-lg-4 mb-4">
                    <h5>روابط سريعة</h5>
                    <ul class="footer-links">
                        <li><a href="#home">الرئيسية</a></li>
                        <li><a href="#features">المميزات</a></li>
                        <li><a href="#roles">الصلاحيات</a></li>
                        <li><a href="login.php">تسجيل الدخول</a></li>
                        <li><a href="register.php">إنشاء حساب جديد</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 mb-4">
                    <h5>بيانات الدخول التجريبية</h5>
                    <div class="credential-box">
                        <p><strong>👑 مدير:</strong> admin@school.com / admin123</p>
                        <p><strong>👨‍🏫 معلم:</strong> teacher@school.com / teacher123</p>
                        <p><strong>👨‍🎓 طالب:</strong> student@school.com / student123</p>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 نظام إدارة المدرسة - جميع الحقوق محفوظة</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>