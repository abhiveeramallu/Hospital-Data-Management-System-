<?php
// pharmacy_dispense_list.php - Pharmacist views pending prescriptions and links to the dispensing form
require_once 'config.php'; // <--- VERIFY THIS FILE PATH IS CORRECT

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only PHARMACY can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'PHARMARCY') {
    header("location: staff.php");
    exit;
}

$pending_prescriptions = [];
$message = "";

// Check for a success message after a redirect
if (isset($_SESSION['dispense_message'])) {
    $message = $_SESSION['dispense_message'];
    unset($_SESSION['dispense_message']); 
}

// --- FETCH PENDING PRESCRIPTIONS ---
// Select records where the doctor has finalized the medication (NOT NULL) 
// AND the pharmacy has NOT yet completed the dispensing (dispensed_status = FALSE).
// NOTE: Make sure you ran the SQL to create the 'dispensed_status' column!
$sql_pending = "
    SELECT 
        t.test_id, t.final_medication, t.test_name, t.comment,
        p.patients_id, p.patients_firstname, p.patients_lastname
    FROM patient_test t
    JOIN patients_record p ON t.patients_id = p.patients_id
    WHERE t.final_medication IS NOT NULL
    AND t.dispensed_status = FALSE 
    ORDER BY t.test_id ASC
";

// Check if $conn (from config.php) is available before preparing the statement
if ($conn) {
    if ($stmt = $conn->prepare($sql_pending)) {
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $pending_prescriptions[] = $row;
        }
        $stmt->close();
    } else {
        // This usually means the SQL query itself has an error (e.g., missing column)
        $message = "Database preparation error during fetch: " . $conn->error;
    }
} else {
    $message = "Database connection failed. Check config.php.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PHARMACY: Dispense Prescriptions</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { border: 1px solid #333; padding: 8px; text-align: left; vertical-align: top; }
        .data-table th { background-color: #17a2b8; color: white; } /* Pharmacy color */
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red; }
        .dispense-button { 
            background-color: #28a745; 
            color: white; 
            padding: 8px 12px; 
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
            display: inline-block;
        }
        .dispense-button:hover {
             background-color: #1e7e34; 
        }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - PHARMACY Module</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <h2>Prescriptions Awaiting Dispensing</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php 
        if (!empty($message)) {
            // Display error messages using the error-alert style
            $alert_class = (strpos($message, 'error') !== false || strpos($message, 'failed') !== false) ? 'error-alert' : 'success-alert';
            echo '<div class="' . $alert_class . '">' . htmlspecialchars($message) . '</div>';
        }
        ?>

        <?php if (empty($pending_prescriptions)): ?>
            <p>No prescriptions are currently pending dispensing.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient ID / Name</th>
                        <th>Test ID / Test Ordered</th>
                        <th>Doctor's Final Prescription/Comment</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_prescriptions as $prescription): ?>
                    <tr>
                        <td>
                            <strong>ID:</strong> <?php echo htmlspecialchars($prescription['patients_id']); ?><br>
                            <strong>Name:</strong> <?php echo htmlspecialchars($prescription['patients_firstname'] . ' ' . $prescription['patients_lastname']); ?>
                        </td>
                         <td>
                            <strong>Test ID:</strong> <?php echo htmlspecialchars($prescription['test_id']); ?><br>
                            <strong>Test:</strong> <?php echo htmlspecialchars($prescription['test_name']); ?>
                        </td>
                        <td>
                            <?php echo nl2br(htmlspecialchars($prescription['final_medication'])); ?>
                        </td>
                        <<td>
                            <a href="pharmacy_dispensing_form.php?test_id=<?php echo htmlspecialchars($prescription['test_id']); ?>" class="dispense-button">
                                  Add & Dispense Drugs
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