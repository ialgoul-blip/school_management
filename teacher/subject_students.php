<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$teacher_id = $_SESSION['user_id'];
$subject_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$check_query = "SELECT id, name FROM subjects WHERE id = :subject_id AND teacher_id = :teacher_id";
$check_stmt = $db->prepare($check_query);
$check_stmt->bindParam(':subject_id', $subject_id);
$check_stmt->bindParam(':teacher_id', $teacher_id);
$check_stmt->execute();

if ($check_stmt->rowCount() == 0) {
    header("Location: my_subjects.php");
    exit();
}
$subject = $check_stmt->fetch();

// جلب الطلاب مع حالة التسجيل
$students_query = "SELECT u.id, u.name, u.email, u.phone,
                   ROUND(AVG(g.grade_value), 2) as gpa,
                   COUNT(g.id) as exams_count,
                   e.status as enrollment_status
                   FROM enrollments e
                   JOIN users u ON e.student_id = u.id
                   LEFT JOIN grades g ON g.student_id = e.student_id AND g.subject_id = e.subject_id
                   WHERE e.subject_id = :subject_id
                   GROUP BY u.id
                   ORDER BY u.name";

$students_stmt = $db->prepare($students_query);
$students_stmt->bindParam(':subject_id', $subject_id);
$students_stmt->execute();
$students = $students_stmt->fetchAll();

// جلب جميع الدرجات لكل طالب
$all_grades = [];
foreach ($students as $student) {
    $grades_query = "SELECT * FROM grades 
                     WHERE student_id = :student_id AND subject_id = :subject_id
                     ORDER BY exam_date DESC";
    $grades_stmt = $db->prepare($grades_query);
    $grades_stmt->bindParam(':student_id', $student['id']);
    $grades_stmt->bindParam(':subject_id', $subject_id);
    $grades_stmt->execute();
    $all_grades[$student['id']] = $grades_stmt->fetchAll();
}

// عرض رسالة إذا وجدت
$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلاب المادة - نظام إدارة المدرسة</title>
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
            background: linear-gradient(135deg, #ff9800 0%, #f44336 100%);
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

        .modal-header .btn-close {
            background-color: white;
            border-radius: 50%;
            opacity: 1;
            padding: 8px;
            margin: 0;
        }

        .btn-back {
            background-color: #6c757d;
            color: white;
            padding: 10px 30px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
        }

        .btn-back:hover {
            background-color: #5a6268;
            color: white;
        }

        .table th,
        .table td {
            vertical-align: middle;
            text-align: center;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-active {
            background-color: #ffc107;
            color: #000;
        }

        .status-completed {
            background-color: #28a745;
            color: #fff;
        }

        .complete-btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.3s;
        }

        .complete-btn:hover {
            background-color: #218838;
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
                <a href="dashboard.php">📊 الرئيسية</a>
                <a href="my_subjects.php" class="active">📚 المواد التي أدرسها</a>
                <a href="all_students.php">👨‍🎓 جميع الطلاب</a>
                <a href="all_grades.php">📈 جميع الدرجات</a>
                <hr class="bg-light">
                <a href="profile.php">👤 ملفي الشخصي</a>
                <a href="../logout.php">🚪 تسجيل خروج</a>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-0">
                <div class="header">
                    <h3>📖 <?php echo htmlspecialchars($subject['name']); ?></h3>
                    <p class="text-muted mb-0">قائمة الطلاب المسجلين في هذه المادة</p>
                </div>

                <div class="p-4">
                    <!-- Message Alert -->
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Students Card -->
                    <div class="card shadow-sm">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-users"></i> الطلاب المسجلين (<?php echo count($students); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>اسم الطالب</th>
                                            <th>البريد الإلكتروني</th>
                                            <th>رقم الجوال</th>
                                            <th>المعدل (GPA)</th>
                                            <th>عدد الاختبارات</th>
                                            <th>الحالة</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($students) > 0): ?>
                                            <?php $counter = 1;
                                            foreach ($students as $student): ?>
                                                <tr id="student-row-<?php echo $student['id']; ?>">
                                                    <td><?php echo $counter++; ?></td>
                                                    <td class="fw-bold"><?php echo htmlspecialchars($student['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                                    <td>
                                                        <?php if ($student['gpa'] !== null): ?>
                                                            <span class="badge <?php
                                                                                if ($student['gpa'] >= 90) echo 'bg-success';
                                                                                elseif ($student['gpa'] >= 80) echo 'bg-info';
                                                                                elseif ($student['gpa'] >= 70) echo 'bg-warning';
                                                                                else echo 'bg-danger';
                                                                                ?> p-2 fs-6">
                                                                <?php echo $student['gpa']; ?>%
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">لا توجد درجات</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $student['exams_count']; ?> اختبار/واجب
                            </div>
                            <td>
                                <?php if ($student['enrollment_status'] == 'completed'): ?>
                                    <span class="status-badge status-completed">
                                        <i class="fas fa-check-circle"></i> مكتمل
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-active">
                                        <i class="fas fa-clock"></i> نشط
                                    </span>
                                <?php endif; ?>
                        </div>
                        <td>
                            <div class="d-flex flex-column gap-2">
                                <button type="button" class="btn btn-sm btn-info text-white" onclick="showGradesModal(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>')">
                                    <i class="fas fa-star"></i> عرض الدرجات
                                </button>
                                <?php if ($student['enrollment_status'] != 'completed' && $student['enrollment_status'] != 'dropped'): ?>
                                    <a href="add_grade.php?subject_id=<?php echo $subject_id; ?>&student_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-plus"></i> إضافة درجة
                                    </a>
                                <?php else: ?>
                                    <div class="text-muted small">
                                        <i class="fas fa-lock"></i>
                                        <?php echo ($student['enrollment_status'] == 'completed') ? 'المادة مكتملة' : 'الطالب منسحب'; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($student['enrollment_status'] != 'completed' && $student['exams_count'] > 0): ?>
                                    <a href="complete_enrollment.php?student_id=<?php echo $student['id']; ?>&subject_id=<?php echo $subject_id; ?>"
                                        class="btn btn-sm complete-btn"
                                        onclick="return confirm('⚠️ هل أنت متأكد من إكمال هذه المادة للطالب؟\n\nبعد الإكمال، لن يتمكن الطالب من إضافة درجات جديدة.')">
                                        <i class="fas fa-check"></i> تحديد كمكتمل
                                    </a>
                                <?php elseif ($student['enrollment_status'] != 'completed' && $student['exams_count'] == 0): ?>
                                    <button class="btn btn-sm btn-secondary" disabled title="يجب إضافة درجات أولاً">
                                        <i class="fas fa-lock"></i> أضف درجات أولاً
                                    </button>
                                <?php endif; ?>
                            </div>
                    </div>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-user-graduate fa-2x text-muted mb-2 d-block"></i>
                        لا يوجد طلاب مسجلين في هذه المادة
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
            </table>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="text-center mt-4">
            <a href="my_subjects.php" class="btn-back">
                <i class="fas fa-arrow-right"></i> العودة إلى المواد
            </a>
        </div>
    </div>
    </div>
    </div>
    </div>

    <!-- Single Modal Structure -->
    <div class="modal fade" id="gradesModal" tabindex="-1" aria-labelledby="gradesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title" id="gradesModalLabel">
                        <i class="fas fa-chart-line"></i> درجات الطالب: <span id="studentName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalBody">
                    <div class="text-center">
                        <div class="spinner-border text-warning" role="status">
                            <span class="visually-hidden">جاري التحميل...</span>
                        </div>
                        <p>جاري تحميل الدرجات...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Store grades data in JavaScript
        const gradesData = <?php
                            $data = [];
                            foreach ($all_grades as $student_id => $grades) {
                                $data[$student_id] = [];
                                foreach ($grades as $grade) {
                                    $data[$student_id][] = [
                                        'exam_name' => $grade['exam_name'],
                                        'grade_value' => $grade['grade_value'],
                                        'exam_date' => date('Y-m-d', strtotime($grade['exam_date'])),
                                        'term' => $grade['term'],
                                        'notes' => $grade['notes'] ?: '---'
                                    ];
                                }
                            }
                            echo json_encode($data);
                            ?>;

        function showGradesModal(studentId, studentName) {
            document.getElementById('studentName').innerText = studentName;
            const grades = gradesData[studentId] || [];
            let modalContent = '';

            if (grades.length > 0) {
                modalContent = `
                    <table class="table table-bordered table-striped">
                        <thead class="table-warning">
                            <tr>
                                <th>اسم الاختبار</th>
                                <th>الدرجة</th>
                                <th>التاريخ</th>
                                <th>الفصل</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                for (let grade of grades) {
                    modalContent += `
                        <tr>
                            <td>${escapeHtml(grade.exam_name)}</td>
                            <td><strong>${grade.grade_value}%</strong></td>
                            <td>${grade.exam_date}</td>
                            <td>${escapeHtml(grade.term)}</td>
                            <td>${escapeHtml(grade.notes)}</td>
                        </tr>
                    `;
                }
                modalContent += `</tbody></table>`;
            } else {
                modalContent = `
                    <div class="text-center py-5">
                        <i class="fas fa-chart-simple fa-3x text-muted mb-3"></i>
                        <h5>لا توجد درجات</h5>
                        <p class="text-muted">لم يتم تسجيل أي درجات لهذا الطالب بعد</p>
                    </div>
                `;
            }

            document.getElementById('modalBody').innerHTML = modalContent;
            const modal = new bootstrap.Modal(document.getElementById('gradesModal'));
            modal.show();
        }

        function escapeHtml(text) {
            if (!text) return '---';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>

</html>