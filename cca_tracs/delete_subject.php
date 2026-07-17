<?php
session_start();
require_once 'connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_number'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$subject_code = isset($_POST['subject_code']) ? $_POST['subject_code'] : '';
$section = isset($_POST['section']) ? $_POST['section'] : '';

if (empty($subject_code)) {
    echo json_encode(['success' => false, 'message' => 'Subject code is required']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Delete from subject_students first (enrollments)
    $delete_enrollments = "DELETE FROM subject_students WHERE subject_code = ?";
    if (!empty($section)) {
        $delete_enrollments .= " AND section = ?";
        $stmt = $conn->prepare($delete_enrollments);
        $stmt->bind_param("ss", $subject_code, $section);
    } else {
        $stmt = $conn->prepare($delete_enrollments);
        $stmt->bind_param("s", $subject_code);
    }
    $stmt->execute();
    $stmt->close();
    
    // Delete from attendance records
    $delete_attendance = "DELETE FROM attendance WHERE subject_code = ?";
    if (!empty($section)) {
        $delete_attendance .= " AND section = ?";
        $stmt = $conn->prepare($delete_attendance);
        $stmt->bind_param("ss", $subject_code, $section);
    } else {
        $stmt = $conn->prepare($delete_attendance);
        $stmt->bind_param("s", $subject_code);
    }
    $stmt->execute();
    $stmt->close();
    
    // Delete from subjects table
    $delete_subject = "DELETE FROM subjects WHERE subject_code = ?";
    if (!empty($section)) {
        $delete_subject .= " AND section = ?";
        $stmt = $conn->prepare($delete_subject);
        $stmt->bind_param("ss", $subject_code, $section);
    } else {
        $stmt = $conn->prepare($delete_subject);
        $stmt->bind_param("s", $subject_code);
    }
    $stmt->execute();
    $stmt->close();
    
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Subject deleted successfully']);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to delete subject: ' . $e->getMessage()]);
}

$conn->close();
?>