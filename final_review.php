<?php
// final_review.php - Doctor views completed lab results and routes to final action
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only DOCTOR can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'DOCTOR') {
    header("location: staff.php");
    exit;
}

$completed_tests = [];
$doctor_id = $_SESSION['id'];
$message = "";

// Check for a one-time message after a successful redirect from medication.php
if (isset($_SESSION['review_message'])) {
    $message = $_SESSION['review_message'];
    unset($_SESSION['review_message']); 
}

// --- FETCH COMPLETED TEST RESULTS ---
$sql_completed = "
    SELECT 
        t.test_id, t.test_name, t.test_result, t.comment, t.return_date,
        p.patients_id, p.patients_firstname, p.patients_lastname, p.symptom_sickness, 
        tr.vitals_bp, tr.vitals_pulse 
    FROM patient_test t
    JOIN patients_record p ON t.patients_id = p.patients_id
    JOIN patients_triage tr ON p.patients_id = tr.patients_id
    WHERE t.test_result IS NOT NULL
    AND t.final_medication IS NULL /* Only show patients needing final prescription */
    AND t.doctor_id = ? 
    ORDER BY t.return_date DESC
";

if ($stmt = $conn->prepare($sql_completed)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $bp = $row['vitals_bp'] ?? 'N/A';
        $pulse = $row['vitals_pulse'] ?? 'N/A';
        $row['vitals_display'] = htmlspecialchars($bp . ' / ' . $pulse);
        $completed_tests[] = $row;
    }
    $stmt->close();
} else {
    $message = "Database error fetching records: " . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor: Final Review</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { border: 1px solid #333; padding: 8px; text-align: left; }
        .data-table th { background-color: #dc3545; color: white; } /* Changed color to match your screenshots */
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        
        .action-button { 
            background-color: #28a745; /* Green color for prescribe */
            color: white; 
            padding: 8px 12px; 
            text-decoration: none;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: inline-block;
        }
        .action-button:hover {
             background-color: #1e7e34; 
        }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - DOCTOR Module</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <h2>View Complete Patient Records (For Final Medication/Treatment)</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php 
        if (!empty($message)) {
            echo '<div class="success-alert">' . htmlspecialchars($message) . '</div>';
        }
        ?>

        <?php if (empty($completed_tests)): ?>
            <p>No test results have been finalized by the lab yet, or all your assigned patients have been treated.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Name</th>
                        <th>Complaint</th>
                        <th>Vitals (BP/HR)</th>
                        <th>Test Ordered</th>
                        <th>Final Lab Result (Table III)</th>
                        <th>Lab Comment</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($completed_tests as $test): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($test['patients_id']); ?></td>
                        <td><?php echo htmlspecialchars($test['patients_firstname'] . ' ' . $test['patients_lastname']); ?></td>
                        <td><?php echo htmlspecialchars($test['symptom_sickness']); ?></td>
                        <td><?php echo $test['vitals_display']; ?></td>
                        <td><?php echo htmlspecialchars($test['test_name']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($test['test_result']); ?><br>
                            <small>(Completed: <?php echo htmlspecialchars($test['return_date']); ?>)</small>
                        </td>
                        <td><?php echo htmlspecialchars($test['comment']); ?></td>
                        
                        <td>
                            <a href="medication.php?test_id=<?php echo htmlspecialchars($test['test_id']); ?>" class="action-button">
                                Prescribe Medicine
                            </a>
                        </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>