<?php
require_once 'config.php';

// Check if the user is logged in AND is a DOCTOR or LAB-TECH
$designation = $_SESSION["designation"] ?? '';
if (!isset($_SESSION["loggedin"]) || !in_array($designation, ['DOCTOR', 'LAB-TECH'])) {
    header("location: staff.php");
    exit;
}

$action = $_GET['action'] ?? 'view'; // Default to viewing tests

$success_message = $error_message = "";

// --- Doctor: Prescribe Test Logic ---
if ($designation === 'DOCTOR' && $action === 'prescribe' && $_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Sanitize and validate inputs based on TABLE III schema 
    $test_id = trim($_POST['test_id']);
    $test_name = trim($_POST['test_name']);
    $patients_id = trim($_POST['patients_id']);
    $test_description = trim($_POST['test_description'] ?? '');
    $return_date = trim($_POST['return_date']);
    $fee = (int)$_POST['Fee']; 

    // Note: lab_scientist_id and test_result are left empty/default upon prescription
    $sql = "INSERT INTO Patient_Test (test_id, test_name, test_description, patients_id, lab_scientist_id, doctor_id, Date_time, return_date, test_result, Fee) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, 'PENDING', ?)";

    if ($stmt = $conn->prepare($sql)) {
        $lab_scientist_id = 'N/A'; // Placeholder until assigned or completed
        $stmt->bind_param("ssssssi", 
            $test_id, $test_name, $test_description, $patients_id, $lab_scientist_id, 
            $_SESSION['id'], // doctor_id is the logged-in staff_id
            $return_date, $fee
        );
                
        if ($stmt->execute()) {
            $success_message = "Test **$test_name** prescribed successfully for Patient ID: $patients_id.";
        } else {
            $error_message = "ERROR: Could not execute query. " . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}

// --- Lab-Tech: Record Result Logic ---
if ($designation === 'LAB-TECH' && $action === 'record' && $_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Sanitize and validate inputs
    $test_id = trim($_POST['test_id']);
    $test_result = trim($_POST['test_result']);
    $comment = trim($_POST['Comment'] ?? '');

    // 2. Update Patient_Test table
    $sql = "UPDATE Patient_Test SET test_result = ?, Comment = ?, lab_scientist_id = ? WHERE test_id = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssss", $test_result, $comment, $_SESSION['id'], $test_id);
                
        if ($stmt->execute()) {
            $success_message = "Test results recorded successfully for Test ID: $test_id.";
        } else {
            $error_message = "ERROR: Could not execute query. " . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Test Module - <?php echo $designation; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>HDMS - Patient Test Module (TABLE III)</h1>
        <div class="user-info">
            <span>Welcome, <?php echo $designation; ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </header>

    <div class="container">
        <?php
        if (!empty($success_message)) { echo '<div class="success-alert">' . $success_message . '</div>'; }
        if (!empty($error_message)) { echo '<div class="error-alert">' . $error_message . '</div>'; }

        if ($designation === 'DOCTOR' && $action === 'prescribe'): 
        // --- Doctor Prescription Form ---
        ?>
        <h2>Prescribe New Test</h2>
        <form action="tests.php?action=prescribe" method="post">
            <div class="form-group"><label>Test ID</label><input type="text" name="test_id" required value="T-<?php echo time(); ?>"></div>
            <div class="form-group"><label>Patient ID (FK)</label><input type="text" name="patients_id" required></div>
            <div class="form-group"><label>Test Name</label><input type="text" name="test_name" required></div>
            <div class="form-group"><label>Test Description</label><textarea name="test_description" rows="2"></textarea></div>
            <div class="form-group"><label>Expected Return Date</label><input type="date" name="return_date" required></div>
            <div class="form-group"><label>Fee Charge (Int)</label><input type="number" name="Fee" required></div>
            <div class="form-group"><input type="submit" value="Prescribe Test"></div>
        </form>

        <?php elseif ($designation === 'LAB-TECH' && $action === 'record'): 
        // --- Lab-Tech Record Result Form ---
        // Ideally, this section would list PENDING tests first
        ?>
        <h2>Record Test Results</h2>
        <form action="tests.php?action=record" method="post">
            <div class="form-group"><label>Test ID to Record</label><input type="text" name="test_id" required></div>
            <div class="form-group"><label>Test Result (Varchar(50))</label><input type="text" name="test_result" required></div>
            <div class="form-group"><label>Lab Scientist Comment</label><textarea name="Comment" rows="2"></textarea></div>
            <div class="form-group"><input type="submit" value="Record Results"></div>
        </form>
        
        <?php else: 
        // --- View All Tests (Common for both) ---
        ?>
        <h2>View All Tests</h2>
        <p>Use the links below to access your specific duties:</p>
        <a href="tests.php?action=view">View All Tests</a> | 
        <?php if ($designation === 'DOCTOR'): ?>
            <a href="tests.php?action=prescribe">Prescribe New Test</a>
        <?php endif; ?>
        <?php if ($designation === 'LAB-TECH'): ?>
            <a href="tests.php?action=record">Record Test Results</a>
        <?php endif; ?>
        
        <?php 
        // Simple list of tests for viewing
        $tests_query = $conn->query("SELECT * FROM Patient_Test ORDER BY Date_time DESC LIMIT 10");
        echo "<table><tr><th>Test ID</th><th>Patient ID</th><th>Test Name</th><th>Doctor ID</th><th>Result</th><th>Fee</th></tr>";
        while ($row = $tests_query->fetch_assoc()) {
            echo "<tr><td>{$row['test_id']}</td><td>{$row['patients_id']}</td><td>{$row['test_name']}</td><td>{$row['doctor_id']}</td><td>{$row['test_result']}</td><td>{$row['Fee']}</td></tr>";
        }
        echo "</table>";
        endif; ?>
    </div>
</body>
</html>


