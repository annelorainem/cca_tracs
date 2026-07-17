<?php
session_start();
require_once 'connect.php';
if (!isset($_SESSION['id_number']) || $_SESSION['role'] !== 'dean') {
    header("Location: login.php");
    exit();
}
$dean_name = $_SESSION['name'];
$dean_id = $_SESSION['id_number'];

// --- Compute key metrics ---
// Total students (from students table)
$total_students = $conn->query("SELECT COUNT(*) as cnt FROM students")->fetch_assoc()['cnt'];

// At-risk students (2+ absences in any subject)
$at_risk_query = $conn->query("
    SELECT COUNT(DISTINCT student_id) as cnt 
    FROM (
        SELECT student_id, subject_code, COUNT(*) as absent_count
        FROM attendance
        WHERE status = 'Absent'
        GROUP BY student_id, subject_code
        HAVING COUNT(*) >= 2
    ) as at_risk
");
$at_risk_count = $at_risk_query ? $at_risk_query->fetch_assoc()['cnt'] : 0;

// Retention rate: assume retained = not at-risk + passed grades (simplified)
$retained_count = $conn->query("
    SELECT COUNT(DISTINCT s.student_id) as cnt
    FROM students s
    LEFT JOIN (
        SELECT student_id, subject_code, COUNT(*) as absent_count
        FROM attendance
        WHERE status = 'Absent'
        GROUP BY student_id, subject_code
        HAVING COUNT(*) >= 2
    ) as at_risk ON s.student_id = at_risk.student_id
    LEFT JOIN grades g ON s.student_id = g.student_id AND g.remarks = 'Failed'
    WHERE at_risk.student_id IS NULL AND g.student_id IS NULL
")->fetch_assoc()['cnt'];

$retention_rate = $total_students > 0 ? round(($retained_count / $total_students) * 100, 1) : 0;
$attrition_rate = 100 - $retention_rate;

// For trends (sample data – replace with actual historical)
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
$retention_trend = [88, 86, 85, 84, 84, $retention_rate];
$attrition_trend = [12, 14, 15, 16, 16, $attrition_rate];

// At-risk details for alerts
$at_risk_details = [];
$risk_query = $conn->query("
    SELECT a.student_id, s.name as student_name, a.subject_code, subj.subject_name, 
           COUNT(*) as absent_count,
           GROUP_CONCAT(DISTINCT DATE(a.attendance_date) ORDER BY a.attendance_date SEPARATOR ', ') as absent_dates
    FROM attendance a
    JOIN students s ON a.student_id = s.student_id
    LEFT JOIN subjects subj ON a.subject_code = subj.subject_code
    WHERE a.status = 'Absent'
    GROUP BY a.student_id, a.subject_code
    HAVING COUNT(*) >= 2
    ORDER BY s.name
");
if ($risk_query && $risk_query->num_rows > 0) {
    while ($row = $risk_query->fetch_assoc()) {
        $at_risk_details[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dean Dashboard – TOTALIS HUMANAE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ─── BASE ─── */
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

        /* ─── Sidebar ─── */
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

        /* ─── Main Content ─── */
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
        .header .date-badge {
            background: rgba(255,255,255,0.15);
            color: white;
            padding: 8px 22px;
            border-radius: 30px;
            font-weight: 500;
            border: 1px solid rgba(255,255,255,0.1);
        }

        /* ─── Stats Cards ─── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 25px 0;
        }
        .stat-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 25px 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: 0.2s;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 77, 0, 0.12);
        }
        .stat-card .stat-label {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .stat-card .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text);
        }
        .stat-card .stat-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 28px;
            opacity: 0.15;
        }
        /* ─── Kulay ng mga cards ─── */
        .stat-card.green .stat-label { color: #2E7D32; }
        .stat-card.green .stat-value { color: #2E7D32; }
        .stat-card.danger .stat-label { color: var(--danger); }
        .stat-card.danger .stat-value { color: var(--danger); }
        .stat-card.gold .stat-value { color: var(--gold); }

        /* ─── Charts Row ─── */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 30px;
        }
        .chart-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        .chart-card .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
        }
        .chart-card canvas { max-height: 220px; }

        /* ─── Alerts Panel ─── */
        .alert-panel {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            margin-bottom: 30px;
        }
        .alert-panel .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 15px;
        }
        .alert-panel .badge {
            display: inline-block;
            background: var(--danger);
            color: white;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-left: 10px;
        }
        .alert-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            background: #FFF5F5;
            border-left: 4px solid var(--danger);
            margin-bottom: 10px;
        }
        .alert-item:last-child { margin-bottom: 0; }
        .alert-item .alert-icon { font-size: 18px; flex-shrink: 0; }
        .alert-item .alert-msg { flex: 1; font-size: 14px; }
        .alert-item .alert-msg strong { color: var(--danger); }
        .alert-item .alert-time { font-size: 12px; color: var(--text-muted); flex-shrink: 0; }

        /* ─── Table ─── */
        .table-wrap {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            overflow-x: auto;
        }
        .table-wrap .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table-wrap #searchInput {
            padding: 6px 14px;
            border-radius: 30px;
            border: 1px solid var(--border);
            font-size: 0.9rem;
            outline: none;
        }
        .table-wrap #searchInput:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 77, 0, 0.1);
        }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table thead th {
            text-align: left;
            padding: 12px 12px 12px 0;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            border-bottom: 2px solid var(--border);
        }
        table tbody td {
            padding: 12px 12px 12px 0;
            border-bottom: 1px solid var(--border);
            color: var(--text);
        }
        table tbody tr:last-child td { border-bottom: none; }
        table tbody tr:hover td { background: #FAFAFA; }
        .status-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.at-risk { background: var(--danger); color: white; }
        .status-badge.retained { background: #E3F2FD; color: #0D47A1; }
        .btn-sm {
            padding: 4px 14px;
            border-radius: 20px;
            border: none;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-sm.outline {
            background: transparent;
            border: 1.5px solid var(--primary);
            color: var(--primary);
        }
        .btn-sm.outline:hover {
            background: var(--primary);
            color: white;
        }

        /* ─── Responsive ─── */
        @media (max-width: 768px) {
            .sidebar { width: 90px; }
            .main-content { margin-left: 90px; padding: 15px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .charts-row { grid-template-columns: 1fr; }
            .header { flex-direction: column; text-align: center; }
        }
        @media (max-width: 480px) {
            .sidebar { width: 70px; padding-top: 15px; }
            .sidebar .logo { width: 50px; margin-bottom: 20px; }
            .sidebar .nav-item img { width: 32px; height: 32px; }
            .sidebar .nav-item span { font-size: 8px; }
            .main-content { margin-left: 70px; padding: 10px; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- ═══ SIDEBAR ═══ -->
    <div class="sidebar">
        <img src="logo1.png" alt="LOGO" class="logo">
        <div class="nav-icons">
            <div class="nav-item active">
                <a href="dean_dashboard.php">
                    <img src="dashboard.png" alt="DASHBOARD">
                    <span>Dashboard</span>
                </a>
            </div>
            <div class="nav-item">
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

    <!-- ═══ MAIN CONTENT ═══ -->
    <div class="main-content">

        <!-- Header -->
        <div class="header">
            <h2><i class="fas fa-university"></i> Dean's Dashboard</h2>
            <div class="date-badge"><i class="far fa-calendar-alt"></i> <?php echo date('m/d/Y'); ?></div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <!-- TOTAL STUDENTS - NGAYON AY BERDE NA -->
            <div class="stat-card green">
                <span class="stat-icon"><i class="fas fa-users"></i></span>
                <div class="stat-label">Total Students</div>
                <div class="stat-value"><?php echo $total_students; ?></div>
            </div>
            <!-- RETENTION RATE - BERDE NA RIN -->
            <div class="stat-card green">
                <span class="stat-icon"><i class="fas fa-check-circle"></i></span>
                <div class="stat-label">Retention Rate</div>
                <div class="stat-value"><?php echo $retention_rate; ?>% <span style="font-size:14px;color:#2E7D32;">▲</span></div>
            </div>
            <!-- ATTRITION RATE - PULA -->
            <div class="stat-card danger">
                <span class="stat-icon"><i class="fas fa-user-slash"></i></span>
                <div class="stat-label">Attrition Rate</div>
                <div class="stat-value"><?php echo $attrition_rate; ?>% <span style="font-size:14px;color:var(--danger);">▼</span></div>
            </div>
            <!-- AT-RISK STUDENTS - PULA -->
            <div class="stat-card danger">
                <span class="stat-icon"><i class="fas fa-exclamation-triangle"></i></span>
                <div class="stat-label">At‑Risk Students</div>
                <div class="stat-value"><?php echo $at_risk_count; ?></div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="charts-row">
            <div class="chart-card">
                <div class="card-title">
                    Retention &amp; Attrition Trends
                    <span style="font-size:12px;background:var(--bg);padding:4px 12px;border-radius:20px;">AY 2025–2026</span>
                </div>
                <canvas id="trendChart"></canvas>
            </div>
            <div class="chart-card">
                <div class="card-title">
                    Student Status
                    <span style="font-size:12px;background:var(--bg);padding:4px 12px;border-radius:20px;">Current</span>
                </div>
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Alerts Panel -->
        <div class="alert-panel">
            <div class="card-title">
                <i class="fas fa-bell" style="color:var(--danger);"></i> At‑Risk Alerts
                <span class="badge"><?php echo count($at_risk_details); ?></span>
            </div>
            <?php if (count($at_risk_details) > 0): ?>
                <?php foreach (array_slice($at_risk_details, 0, 5) as $risk): ?>
                    <div class="alert-item">
                        <span class="alert-icon"><i class="fas fa-exclamation-triangle" style="color:var(--danger);"></i></span>
                        <div class="alert-msg">
                            <strong><?php echo htmlspecialchars($risk['student_name']); ?></strong> (<?php echo htmlspecialchars($risk['student_id']); ?>) –
                            <?php echo $risk['absent_count']; ?> absences in <?php echo htmlspecialchars($risk['subject_code']); ?>.
                            Dates: <?php echo htmlspecialchars($risk['absent_dates']); ?>
                        </div>
                        <span class="alert-time"><?php echo date('M d'); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:var(--text-muted);">No at‑risk students at this time.</p>
            <?php endif; ?>
        </div>

        <!-- Student Table -->
        <div class="table-wrap">
            <div class="card-title">
                Student Retention List
                <input type="text" id="searchInput" placeholder="Search...">
            </div>
            <table>
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Year</th><th>GPA</th><th>Attendance</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody id="studentTableBody">
                    <?php 
                    $students = $conn->query("SELECT s.*, 
                        (SELECT AVG(average) FROM grades WHERE student_id = s.student_id) as gpa,
                        (SELECT COUNT(*) FROM attendance WHERE student_id = s.student_id AND status IN ('Present','Late')) as attended,
                        (SELECT COUNT(*) FROM attendance WHERE student_id = s.student_id) as total_att
                        FROM students s LIMIT 10");
                    while ($row = $students->fetch_assoc()):
                        $attendance_rate = $row['total_att'] > 0 ? round(($row['attended'] / $row['total_att']) * 100) : 0;
                        $status = ($attendance_rate < 70) ? 'At-Risk' : 'Retained';
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['year_level'] ?? 'N/A'); ?></td>
                        <td><?php echo number_format($row['gpa'] ?? 0, 2); ?></td>
                        <td><?php echo $attendance_rate; ?>%</td>
                        <td><span class="status-badge <?php echo $status == 'At-Risk' ? 'at-risk' : 'retained'; ?>"><?php echo $status; ?></span></td>
                        <td><button class="btn-sm outline" onclick="alert('View details')">View</button></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- ═══ CHART SCRIPTS ═══ -->
    <script>
        // Trend Chart
        const ctx1 = document.getElementById('trendChart').getContext('2d');
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [
                    {
                        label: 'Retention %',
                        data: <?php echo json_encode($retention_trend); ?>,
                        borderColor: '#2E7D32',
                        backgroundColor: 'rgba(46,125,50,0.1)',
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#2E7D32',
                        pointRadius: 4,
                    },
                    {
                        label: 'Attrition %',
                        data: <?php echo json_encode($attrition_trend); ?>,
                        borderColor: '#B22234',
                        backgroundColor: 'rgba(178,34,52,0.1)',
                        fill: true,
                        tension: 0.3,
                        borderDash: [5, 5],
                        pointBackgroundColor: '#B22234',
                        pointRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 14, padding: 12, font: { size: 11 } } }
                },
                scales: {
                    y: { min: 0, max: 100, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Status Doughnut Chart
        const ctx2 = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: ['Retained', 'At-Risk'],
                datasets: [{
                    data: [<?php echo $retained_count; ?>, <?php echo $at_risk_count; ?>],
                    backgroundColor: ['#2E7D32', '#B22234'],
                    borderColor: '#fff',
                    borderWidth: 3,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } }
                },
                cutout: '60%'
            }
        });

        // Search filter
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const q = this.value.toLowerCase();
            const rows = document.querySelectorAll('#studentTableBody tr');
            rows.forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    </script>

</body>
</html>