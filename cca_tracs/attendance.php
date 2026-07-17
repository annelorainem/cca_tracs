<?php
// attendance.php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['id_number'])) {
    header("Location: login.php");
    exit();
}

// ─── Kunin ang petsa mula sa GET (kung mayroon) ──────────────────
$selected_date = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    $selected_date = date('Y-m-d');
}

// Get all subjects
$subjects_result = $conn->query("SELECT DISTINCT subject_code, subject_name, section FROM subjects ORDER BY subject_name ASC");

$subjects = [];
if ($subjects_result && $subjects_result->num_rows > 0) {
    while ($row = $subjects_result->fetch_assoc()) {
        $subject_code = $row['subject_code'];
        $section = $row['section'];
        
        $enrolled_sql = "SELECT COUNT(*) as count FROM subject_students WHERE subject_code = '$subject_code' AND section = '$section'";
        $enrolled_result = $conn->query($enrolled_sql);
        $total_enrolled = $enrolled_result ? $enrolled_result->fetch_assoc()['count'] : 0;
        
        $row['total_enrolled'] = $total_enrolled;
        $subjects[] = $row;
    }
}

// ─── Summary para sa napiling petsa ──────────────────────────────
$summary_sql = "SELECT status, COUNT(*) as count FROM attendance WHERE attendance_date = '$selected_date' GROUP BY status";
$summary_res = $conn->query($summary_sql);
$summary = ['Present' => 0, 'Late' => 0, 'Absent' => 0];
if ($summary_res && $summary_res->num_rows > 0) {
    while ($row = $summary_res->fetch_assoc()) {
        $summary[$row['status']] = (int)$row['count'];
    }
}
$total_today = array_sum($summary);
$attendance_percentage = $total_today > 0 ? round(($summary['Present'] + $summary['Late']) / $total_today * 100, 2) : 0;

$display_date = date('m/d/Y', strtotime($selected_date));
?>

<!DOCTYPE html>
<html>
<head>
    <title>Attendance - TOTALIS HUMANAE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #004d00;
            --primary-dark: #003300;
            --primary-light: #4c7a4c;
            --primary-gradient: linear-gradient(135deg, #004d00 0%, #003300 100%);
            --gold: #C9A84C;
            --gold-light: #E8D5A3;
            --danger: #B22234;
            --danger-light: #D4A0A8;
            --bg: #F8F4F0;
            --card-bg: #FFFFFF;
            --text: #1A1A1A;
            --text-muted: #6B6B6B;
            --border: #E8E0D8;
            --shadow: 0 8px 32px rgba(26, 26, 26, 0.08);
            --radius: 16px;
            --radius-sm: 10px;
            --font: 'Inter', 'Segoe UI', Arial, sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: var(--font);
            display: flex;
            background: var(--bg);
            min-height: 100vh;
        }
        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background-image: url('cca.webp');
            background-size: cover; background-position: center;
            opacity: 0.12; z-index: -1;
        }

        .sidebar {
            width: 120px;
            background: var(--primary-gradient);
            height: 100vh;
            position: fixed;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 30px;
            box-shadow: 5px 0 25px rgba(0, 77, 0, 0.3);
            z-index: 100;
        }
        .sidebar .logo {
            width: 70px;
            margin-bottom: 40px;
            padding: 10px;
            background: rgba(255,255,255,0.12);
            border-radius: 50%;
            transition: 0.3s;
            border: 2px solid rgba(255,255,255,0.1);
        }
        .sidebar .logo:hover {
            transform: scale(1.05);
            background: rgba(255,255,255,0.2);
            border-color: var(--gold);
        }
        .sidebar .nav-icons {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 25px;
            flex: 1;
            width: 100%;
        }
        .sidebar .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
            position: relative;
            width: 100%;
            padding: 8px 0;
        }
        .sidebar .nav-item a {
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            color: rgba(255,255,255,0.7);
        }
        .sidebar .nav-item img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            transition: 0.2s;
            filter: brightness(0) invert(1);
            opacity: 0.7;
        }
        .sidebar .nav-item span {
            color: rgba(255,255,255,0.7);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .sidebar .nav-item:hover a { color: white; }
        .sidebar .nav-item:hover img { transform: translateY(-3px); opacity: 1; }
        .sidebar .nav-item:hover span { color: white; }
        .sidebar .nav-item.active a { color: white; }
        .sidebar .nav-item.active img { opacity: 1; transform: scale(1.1); }
        .sidebar .nav-item.active span { color: var(--gold-light); font-weight: 700; }
        .sidebar .nav-item.active::before {
            content: '';
            position: absolute;
            left: -20px;
            top: 10px;
            width: 4px;
            height: 30px;
            background: var(--gold);
            border-radius: 0 4px 4px 0;
            box-shadow: 0 0 12px rgba(201, 168, 76, 0.5);
        }

        .main-content {
            margin-left: 120px;
            padding: 25px 30px;
            width: calc(100% - 120px);
            min-height: 100vh;
        }

        .header {
            background: var(--primary-gradient);
            padding: 1.4rem 2rem;
            border-radius: var(--radius) var(--radius) 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header h2 {
            color: white;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .header h2 i { color: var(--gold); }
        .back-btn {
            background: rgba(255,255,255,0.15);
            color: white;
            padding: 8px 22px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .back-btn:hover { background: rgba(255,255,255,0.25); }

        .summary-container {
            background: var(--card-bg);
            border-radius: 0 0 var(--radius) var(--radius);
            padding: 20px 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        .summary-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        .summary-header h3 {
            font-size: 18px;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .date-picker {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .date-picker input[type="date"] {
            padding: 6px 14px;
            border: 1px solid var(--border);
            border-radius: 30px;
            font-family: var(--font);
            font-size: 14px;
            background: var(--bg);
            outline: none;
        }
        .date-picker input[type="date"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 77, 0, 0.1);
        }
        .view-attendance-link {
            background: var(--gold);
            color: #1A1A1A;
            padding: 6px 18px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: 0.2s;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .view-attendance-link:hover {
            background: #B8943A;
            transform: translateY(-2px);
        }

        .summary-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }
        .summary-stat {
            background: var(--bg);
            border-radius: var(--radius-sm);
            padding: 12px 16px;
            text-align: center;
            border-left: 4px solid #ccc;
        }
        .summary-stat .label {
            font-size: 12px;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 600;
        }
        .summary-stat .value {
            font-size: 24px;
            font-weight: 700;
            margin-top: 2px;
        }
        .summary-stat.present { border-left-color: #2E7D32; }
        .summary-stat.present .value { color: #2E7D32; }
        .summary-stat.late { border-left-color: #F9A825; }
        .summary-stat.late .value { color: #F9A825; }
        .summary-stat.absent { border-left-color: #D32F2F; }
        .summary-stat.absent .value { color: #D32F2F; }
        .summary-stat.percentage { border-left-color: #1565C0; }
        .summary-stat.percentage .value { color: #1565C0; }

        .add-subject-btn {
            background: var(--gold);
            color: #1A1A1A;
            padding: 10px 20px;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 20px 0;
            transition: 0.2s;
        }
        .add-subject-btn:hover {
            background: #B8943A;
            transform: translateY(-2px);
        }

        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        .subject-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            overflow: hidden;
            transition: 0.2s;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        .subject-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 77, 0, 0.12);
        }
        .card-header {
            background: var(--primary-gradient);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .subject-code { font-size: 20px; font-weight: bold; }
        .subject-name { font-size: 16px; opacity: 0.9; }
        .card-body { padding: 20px; }
        .subject-section {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }
        .student-count {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            color: var(--text-muted);
            font-size: 14px;
        }
        .student-count span:last-child {
            color: var(--primary);
            font-weight: bold;
            font-size: 18px;
        }
        .btn-attendance {
            width: 100%;
            background: var(--primary);
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: var(--radius-sm);
            text-align: center;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-attendance:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        .btn-delete {
            width: 100%;
            background: var(--danger);
            color: white;
            padding: 12px;
            border-radius: var(--radius-sm);
            border: none;
            cursor: pointer;
            font-size: 14px;
            margin-top: 10px;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-delete:hover {
            background: #8B1A2B;
            transform: translateY(-2px);
        }
        .no-subjects {
            text-align: center;
            padding: 60px;
            background: var(--card-bg);
            border-radius: var(--radius);
            color: var(--text-muted);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            border-radius: var(--radius);
            width: 90%;
            max-width: 500px;
            padding: 25px;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-content h2 { color: var(--primary); margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #333; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn-cancel { background: #6c757d; color: white; padding: 8px 20px; border: none; border-radius: var(--radius-sm); cursor: pointer; }
        .btn-submit { background: var(--gold); color: #1A1A1A; padding: 8px 20px; border: none; border-radius: var(--radius-sm); cursor: pointer; font-weight: 600; }
        .close { float: right; font-size: 28px; font-weight: bold; cursor: pointer; color: #999; }
        .close:hover { color: var(--primary); }

        .confirm-modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1001;
            justify-content: center;
            align-items: center;
        }
        .confirm-modal-content {
            background: white;
            border-radius: var(--radius);
            width: 90%;
            max-width: 400px;
            padding: 25px;
            text-align: center;
        }
        .confirm-modal-content h3 { color: var(--danger); margin-bottom: 15px; }
        .confirm-buttons { display: flex; gap: 10px; justify-content: center; margin-top: 20px; }
        .btn-confirm-yes { background: var(--danger); color: white; padding: 10px 20px; border: none; border-radius: var(--radius-sm); cursor: pointer; }
        .btn-confirm-no { background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: var(--radius-sm); cursor: pointer; }

        @media (max-width: 768px) {
            .sidebar { width: 90px; }
            .main-content { margin-left: 90px; padding: 15px; }
            .grid-container { grid-template-columns: 1fr; }
            .header { flex-direction: column; text-align: center; }
            .summary-stats { grid-template-columns: repeat(2, 1fr); }
            .summary-header { flex-direction: column; align-items: stretch; }
            .date-picker { justify-content: flex-start; }
        }
        @media (max-width: 480px) {
            .sidebar { width: 70px; padding-top: 15px; }
            .sidebar .logo { width: 50px; margin-bottom: 20px; }
            .sidebar .nav-item img { width: 32px; height: 32px; }
            .sidebar .nav-item span { font-size: 8px; }
            .main-content { margin-left: 70px; padding: 10px; }
            .summary-stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar">
        <img src="logo1.png" alt="LOGO" class="logo">
        <div class="nav-icons">
            <div class="nav-item">
                <a href="prof_dashboard.php">
                    <img src="dashboard.png" alt="DASHBOARD">
                    <span>Dashboard</span>
                </a>
            </div>
            <div class="nav-item active">
                <a href="attendance.php">
                    <img src="attendance.png" alt="ATTENDANCE">
                    <span>Attendance</span>
                </a>
            </div>
            <div class="nav-item">
                <a href="grades.php">
                    <img src="grades.png" alt="GRADES">
                    <span>Grades</span>
                </a>
            </div>
            <div class="nav-item">
                <a href="settings.php">
                    <img src="settings.png" alt="SETTINGS">
                    <span>Settings</span>
                </a>
            </div>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">
        <div class="header">
            <h2><i class="fas fa-calendar-check"></i> Attendance Management</h2>
            <a href="prof_dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>

        <!-- ─── Summary Container ─── -->
        <div class="summary-container">
            <div class="summary-header">
                <h3><i class="fas fa-chart-simple"></i> Daily Attendance</h3>
                <div class="date-picker">
                    <label for="summaryDate" style="font-weight:500;color:var(--text-muted);">Date:</label>
                    <input type="date" id="summaryDate" value="<?php echo $selected_date; ?>">
                    <a href="#" id="viewAttendanceLink" class="view-attendance-link">
                        <i class="fas fa-eye"></i> View Attendance
                    </a>
                </div>
            </div>
            <div class="summary-stats" id="summaryStats">
                <div class="summary-stat present">
                    <div class="label"><i class="fas fa-check-circle"></i> Present</div>
                    <div class="value" id="presentCount"><?php echo $summary['Present']; ?></div>
                </div>
                <div class="summary-stat late">
                    <div class="label"><i class="fas fa-clock"></i> Late</div>
                    <div class="value" id="lateCount"><?php echo $summary['Late']; ?></div>
                </div>
                <div class="summary-stat absent">
                    <div class="label"><i class="fas fa-times-circle"></i> Absent</div>
                    <div class="value" id="absentCount"><?php echo $summary['Absent']; ?></div>
                </div>
                <div class="summary-stat percentage">
                    <div class="label"><i class="fas fa-percent"></i> Attendance %</div>
                    <div class="value" id="attendancePercent"><?php echo $attendance_percentage; ?>%</div>
                </div>
            </div>
        </div>

        <button class="add-subject-btn" onclick="openAddSubjectModal()">
            <i class="fas fa-plus"></i> Add New Subject
        </button>

        <!-- ─── Subject Grid ─── -->
        <div class="grid-container">
            <?php if (count($subjects) > 0): ?>
                <?php foreach ($subjects as $subject): ?>
                    <div class="subject-card">
                        <div class="card-header">
                            <div class="subject-code"><?php echo htmlspecialchars($subject['subject_code']); ?></div>
                            <div class="subject-name"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                        </div>
                        <div class="card-body">
                            <div class="subject-section">
                                <i class="fas fa-users"></i> Section: <?php echo htmlspecialchars($subject['section']); ?>
                            </div>
                            <div class="student-count">
                                <span><i class="fas fa-user-graduate"></i> Enrolled:</span>
                                <span><?php echo $subject['total_enrolled']; ?></span>
                            </div>
                            <a href="list_of_students.php?subject_code=<?php echo urlencode($subject['subject_code']); ?>&subject_name=<?php echo urlencode($subject['subject_name']); ?>&section=<?php echo urlencode($subject['section']); ?>" class="btn-attendance">
                                <i class="fas fa-calendar-check"></i> Take Attendance
                            </a>
                            <button class="btn-delete" onclick="confirmDelete('<?php echo htmlspecialchars($subject['subject_code']); ?>', '<?php echo htmlspecialchars($subject['subject_name']); ?>', '<?php echo htmlspecialchars($subject['section']); ?>')">
                                <i class="fas fa-trash-alt"></i> Delete Subject
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-subjects">
                    <i class="fas fa-folder-open" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>No subjects found. Click "Add New Subject" to get started.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Subject Modal -->
    <div id="addSubjectModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddSubjectModal()">&times;</span>
            <h2><i class="fas fa-plus-circle"></i> Add New Subject</h2>
            <form id="addSubjectForm" method="POST" action="add_subject.php">
                <div class="form-group">
                    <label>Subject Code</label>
                    <input type="text" name="subject_code" required placeholder="e.g., 225B075">
                </div>
                <div class="form-group">
                    <label>Subject Name</label>
                    <input type="text" name="subject_name" required placeholder="e.g., Capstone Project 1">
                </div>
                <div class="form-group">
                    <label>Section</label>
                    <input type="text" name="section" required placeholder="e.g., I301">
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeAddSubjectModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Add Subject</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="confirm-modal">
        <div class="confirm-modal-content">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
            <p id="deleteMessage">Are you sure you want to delete this subject?</p>
            <p style="font-size: 12px; color: #999;">This will also delete all attendance records.</p>
            <div class="confirm-buttons">
                <button class="btn-confirm-no" onclick="closeDeleteModal()">Cancel</button>
                <button class="btn-confirm-yes" onclick="deleteSubject()">Yes, Delete</button>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('viewAttendanceLink').addEventListener('click', function(e) {
            e.preventDefault();
            const date = document.getElementById('summaryDate').value;
            if (date) {
                window.location.href = 'attendance.php?date=' + date;
            }
        });

        let deleteData = {};

        function openAddSubjectModal() { document.getElementById('addSubjectModal').style.display = 'flex'; }
        function closeAddSubjectModal() { document.getElementById('addSubjectModal').style.display = 'none'; document.getElementById('addSubjectForm').reset(); }

        function confirmDelete(subjectCode, subjectName, section) {
            deleteData = { subject_code: subjectCode, subject_name: subjectName, section: section };
            document.getElementById('deleteMessage').innerHTML = 'Are you sure you want to delete <strong>' + subjectCode + ' - ' + subjectName + '</strong> (Section: ' + section + ')?';
            document.getElementById('deleteConfirmModal').style.display = 'flex';
        }
        function closeDeleteModal() { document.getElementById('deleteConfirmModal').style.display = 'none'; deleteData = {}; }

        function deleteSubject() {
            if (!deleteData.subject_code) return;
            fetch('delete_subject.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'subject_code=' + encodeURIComponent(deleteData.subject_code) + '&section=' + encodeURIComponent(deleteData.section)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) { alert('Subject deleted!'); location.reload(); }
                else { alert('Error: ' + data.message); }
            })
            .catch(error => alert('Error: ' + error));
            closeDeleteModal();
        }

        document.getElementById('summaryDate').addEventListener('change', function() {
            const date = this.value;
            if (!date) return;
            fetch('api/get_dashboard_data.php?date=' + date + '&section=all')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('presentCount').textContent = data.present || 0;
                    document.getElementById('lateCount').textContent = data.late || 0;
                    document.getElementById('absentCount').textContent = data.absent || 0;
                    const percent = data.attendance_percentage || 0;
                    document.getElementById('attendancePercent').textContent = percent + '%';
                })
                .catch(error => console.error('Error fetching summary:', error));
        });

        window.onclick = function(e) {
            if (e.target === document.getElementById('addSubjectModal')) closeAddSubjectModal();
            if (e.target === document.getElementById('deleteConfirmModal')) closeDeleteModal();
        }
    </script>

</body>
</html>