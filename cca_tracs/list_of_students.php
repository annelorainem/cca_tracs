<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'connect.php';

if (!isset($_SESSION['id_number'])) {
    header("Location: login.php");
    exit();
}

$subject_code = isset($_GET['subject_code']) ? $_GET['subject_code'] : '';
$subject_name = isset($_GET['subject_name']) ? $_GET['subject_name'] : '';
$section = isset($_GET['section']) ? $_GET['section'] : '';

if (empty($subject_code) || empty($section)) {
    die("Invalid subject or section");
}

// Kunin ang tamang section mula sa subjects table (para iwas mismatch)
$correct_section = $section;
$subj_check = $conn->query("SELECT section FROM subjects WHERE subject_code = '$subject_code' LIMIT 1");
if ($subj_check && $subj_check->num_rows > 0) {
    $db_section = $subj_check->fetch_assoc()['section'];
    if (!empty($db_section)) {
        $correct_section = $db_section;
    }
}

$today = date('Y-m-d');

function showMessage($msg, $isError = false, $redirect = '') {
    echo "<script>alert('" . addslashes($msg) . "');" . ($redirect ? "window.location.href='$redirect';" : "") . "</script>";
    if (!$redirect) exit();
}

// ========== CSV UPLOAD (FIXED) ==========
if (isset($_POST['upload'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, "r");
        $inserted = 0;
        $errors = [];
        
        // Kung replace_all ay nakatakda, tanggalin ang kasalukuyang mga estudyante sa subject na ito
        if (isset($_POST['replace_all']) && $_POST['replace_all'] == '1') {
            $conn->query("DELETE FROM subject_students WHERE subject_code = '$subject_code' AND section = '$correct_section'");
        }
        
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (count($data) >= 2) {
                $student_id = trim($data[0]);
                $name = trim($data[1]);
                
                // Idagdag sa master students table (kung wala pa)
                $conn->query("INSERT IGNORE INTO students (student_id, name, section) VALUES ('$student_id', '$name', '$correct_section')");
                
                // Idagdag sa subject_students
                $res = $conn->query("INSERT IGNORE INTO subject_students (subject_code, subject_name, section, student_id, student_name) 
                                     VALUES ('$subject_code', '$subject_name', '$correct_section', '$student_id', '$name')");
                if ($res) {
                    $inserted++;
                } else {
                    $errors[] = "Failed to insert $student_id: " . $conn->error;
                }
            }
        }
        fclose($handle);
        
        if (empty($errors)) {
            showMessage("Upload complete! $inserted students added to subject.", false, "list_of_students.php?subject_code=$subject_code&subject_name=$subject_name&section=$correct_section");
        } else {
            showMessage("Upload completed with errors: " . implode(", ", $errors), true, "list_of_students.php?subject_code=$subject_code&subject_name=$subject_name&section=$correct_section");
        }
    } else {
        showMessage("Please select a valid CSV file.", true);
    }
}

// ========== CLEAR STUDENTS ==========
if (isset($_GET['clear_students'])) {
    $conn->query("DELETE FROM subject_students WHERE subject_code = '$subject_code' AND section = '$correct_section'");
    showMessage("All students removed from this subject.", false, "list_of_students.php?subject_code=$subject_code&subject_name=$subject_name&section=$correct_section");
}

// ========== SAVE ATTENDANCE (FIXED) ==========
if (isset($_POST['save_attendance'])) {
    // Siguraduhing may mga estudyanteng naka-enrol
    $enrolled_check = $conn->query("SELECT COUNT(*) as cnt FROM subject_students WHERE subject_code = '$subject_code' AND section = '$correct_section'");
    $enrolled_count = $enrolled_check ? $enrolled_check->fetch_assoc()['cnt'] : 0;
    if ($enrolled_count == 0) {
        showMessage("No students are enrolled in this subject. Please upload a CSV first.", true, "list_of_students.php?subject_code=$subject_code&subject_name=$subject_name&section=$correct_section");
        exit();
    }
    
    $saved = 0;
    $errors = [];
    
    if (isset($_POST['attendance']) && is_array($_POST['attendance'])) {
        foreach ($_POST['attendance'] as $student_id => $status) {
            $statusText = ($status == 'present') ? 'Present' : (($status == 'late') ? 'Late' : 'Absent');
            
            // I-insert o i-update ang attendance
            $sql = "INSERT INTO attendance (student_id, attendance_date, status, subject_code, subject_name, section) 
                    VALUES ('$student_id', '$today', '$statusText', '$subject_code', '$subject_name', '$correct_section')
                    ON DUPLICATE KEY UPDATE status = '$statusText'";
            
            if ($conn->query($sql)) {
                $saved++;
            } else {
                $errors[] = "Student $student_id: " . $conn->error;
            }
        }
    }
    
    if (empty($errors)) {
        showMessage("Attendance saved! $saved records for $today.", false, "attendance.php");
    } else {
        showMessage("Errors: " . implode(", ", $errors), true, "list_of_students.php?subject_code=$subject_code&subject_name=$subject_name&section=$correct_section");
    }
    exit();
}

// ========== KUNIN ANG LISTAHAN NG MGA ESTUDYANTE ==========
$students = $conn->query("SELECT * FROM subject_students WHERE subject_code = '$subject_code' AND section = '$correct_section' ORDER BY student_name");
if (!$students) die("DB error: " . $conn->error);

// Kunin ang attendance ngayong araw para sa subject na ito
$attToday = [];
$res = $conn->query("SELECT student_id, status FROM attendance WHERE attendance_date = '$today' AND subject_code = '$subject_code' AND section = '$correct_section'");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $attToday[$row['student_id']] = $row['status'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Take Attendance - <?php echo htmlspecialchars($subject_name); ?></title>
    <style>
        /* (Ang iyong umiiral na CSS – maaari mong panatilihin) */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f4f4; padding: 30px 20px; }
        .attendance-container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .header-section { background: linear-gradient(135deg, #004d00, #006d1f); padding: 1.5rem 2rem; border-bottom: 3px solid #f5c542; }
        .header-section h1 { color: white; font-size: 1.8rem; display: flex; align-items: center; gap: 12px; }
        .subject-info { background: rgba(255,255,255,0.1); padding: 8px 15px; border-radius: 30px; margin-top: 10px; display: inline-block; color: #f5c542; }
        .action-bar { display: flex; justify-content: space-between; align-items: center; padding: 1rem 2rem; background: #f9fbf9; border-bottom: 1px solid #e2eee9; flex-wrap: wrap; gap: 15px; }
        .info-wrapper { background: #eef3f0; padding: 0.5rem 1.2rem; border-radius: 40px; display: inline-flex; align-items: center; gap: 10px; }
        .btn-group { display: flex; gap: 12px; }
        .btn { padding: 0.5rem 1.2rem; border-radius: 40px; font-weight: 600; font-size: 0.85rem; border: none; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.2s; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-warning:hover { background: #e0a800; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .table-wrapper { overflow-x: auto; padding: 1.5rem 2rem; }
        .attendance-table { width: 100%; border-collapse: collapse; }
        .attendance-table th { text-align: left; padding: 1rem; background: #eef3f0; color: #004d00; font-weight: 700; }
        .attendance-table td { padding: 1rem; border-bottom: 1px solid #e9efec; color: #2b4b3f; }
        .attendance-select { padding: 8px 12px; border-radius: 8px; border: 1px solid #cde0d9; background: white; cursor: pointer; }
        .save-section { padding: 1rem 2rem 2rem; text-align: right; background: white; border-top: 1px solid #e2eee9; }
        .save-btn { background: #004d00; color: white; padding: 0.8rem 2rem; border-radius: 48px; font-weight: 700; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
        .save-btn:hover { background: #006d1f; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; z-index: 2000; }
        .modal-content { background: white; max-width: 500px; width: 90%; border-radius: 24px; padding: 1.8rem; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .modal-content h3 { color: #004d00; margin-bottom: 1rem; display: flex; align-items: center; gap: 10px; }
        .modal-content input[type="file"] { width: 100%; padding: 12px; border: 1px solid #cde0d9; border-radius: 12px; margin: 1rem 0; background: #f9fbf9; }
        .csv-format { background: #eef3f0; padding: 12px; border-radius: 12px; font-size: 12px; margin: 1rem 0; border-left: 4px solid #004d00; }
        .replace-checkbox { margin: 15px 0; display: flex; align-items: center; gap: 8px; }
        .modal-buttons { display: flex; gap: 12px; justify-content: flex-end; margin-top: 20px; }
        .modal-buttons button { padding: 8px 20px; border-radius: 40px; border: none; cursor: pointer; font-weight: 600; }
        .modal-buttons button:first-child { background: #6c757d; color: white; }
        .modal-buttons button:last-child { background: #28a745; color: white; }
        @media (max-width: 700px) { .action-bar { flex-direction: column; align-items: stretch; } .btn-group { justify-content: flex-end; } }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
<div class="attendance-container">
    <div class="header-section">
        <h1><i class="fas fa-calendar-check"></i> Take Attendance</h1>
        <div class="subject-info">
            <i class="fas fa-book"></i> <?php echo htmlspecialchars($subject_code); ?> - <?php echo htmlspecialchars($subject_name); ?> 
            | <i class="fas fa-users"></i> Section: <?php echo htmlspecialchars($correct_section); ?>
        </div>
    </div>

    <div class="action-bar">
        <div class="info-wrapper">
            <i class="fas fa-calendar-alt"></i> <?php echo date('F d, Y'); ?>
            <i class="fas fa-user-graduate" style="margin-left: 10px;"></i> Enrolled: <?php echo $students->num_rows; ?>
        </div>
        <div class="btn-group">
            <a href="?subject_code=<?php echo urlencode($subject_code); ?>&subject_name=<?php echo urlencode($subject_name); ?>&section=<?php echo urlencode($correct_section); ?>&clear_students=1" class="btn btn-danger" onclick="return confirm('Remove all students from this subject?')">
                <i class="fas fa-trash-alt"></i> Clear All
            </a>
            <button class="btn btn-warning" onclick="showUploadModal()">
                <i class="fas fa-upload"></i> Upload Students
            </button>
            <a href="attendance.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="table-wrapper">
        <form method="POST" id="attendanceForm">
            <table class="attendance-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Section</th>
                        <th>Attendance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students && $students->num_rows > 0): ?>
                        <?php while ($row = $students->fetch_assoc()): 
                            $current = $attToday[$row['student_id']] ?? '';
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['student_id']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($correct_section); ?></td>
                            <td>
                                <select name="attendance[<?php echo $row['student_id']; ?>]" class="attendance-select">
                                    <option value="present" <?php echo $current == 'Present' ? 'selected' : ''; ?>>✅ Present</option>
                                    <option value="late" <?php echo $current == 'Late' ? 'selected' : ''; ?>>⏰ Late</option>
                                    <option value="absent" <?php echo $current == 'Absent' ? 'selected' : ''; ?>>❌ Absent</option>
                                </select>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center; padding: 2rem;">No students found. Click "Upload Students" to add students.<?php endif; ?>
                </tbody>
            </table>
        </form>
    </div>

    <div class="save-section">
        <button type="submit" form="attendanceForm" name="save_attendance" class="save-btn">
            <i class="fas fa-save"></i> Save Attendance
        </button>
    </div>
</div>

<div id="uploadModal" class="modal">
    <div class="modal-content">
        <h3><i class="fas fa-file-csv"></i> Upload Students</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="csv_file" accept=".csv" required>
            <div class="replace-checkbox">
                <input type="checkbox" name="replace_all" value="1" id="replace_all">
                <label for="replace_all"><i class="fas fa-exclamation-triangle"></i> Replace all existing students</label>
            </div>
            <div class="csv-format">
                <strong><i class="fas fa-info-circle"></i> CSV Format:</strong><br>
                Format: <code>student_id, name</code><br>
                Example: <code>23-0003, Juan Dela Cruz</code>
            </div>
            <div class="modal-buttons">
                <button type="button" onclick="hideUploadModal()">Cancel</button>
                <button type="submit" name="upload">Upload</button>
            </div>
        </form>
    </div>
</div>

<script>
    function showUploadModal() { document.getElementById('uploadModal').style.display = 'flex'; }
    function hideUploadModal() { document.getElementById('uploadModal').style.display = 'none'; }
    window.onclick = function(e) { if (e.target === document.getElementById('uploadModal')) hideUploadModal(); }
</script>
</body>
</html>