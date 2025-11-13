<?php
// billing.php - Accounts staff views unique patients ready for billing
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only ACCOUNTS can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'ACCOUNTS') {
    header("location: staff.php");
    exit;
}

$patients_for_billing = [];
$message = "";

// Check for a success message after bill generation
if (isset($_SESSION['billing_message'])) {
    $message = $_SESSION['billing_message'];
    unset($_SESSION['billing_message']); 
}

// --- FETCH UNIQUE PATIENTS READY FOR BILLING ---
// Select unique patients who are dispensed (t.dispensed_status = TRUE) AND have NOT been billed yet (p.billing_status = FALSE).
$sql_patients = "
    SELECT DISTINCT
        p.patients_id, p.patients_firstname, p.patients_lastname 
    FROM patients_record p
    JOIN patient_test t ON p.patients_id = t.patients_id
    WHERE t.dispensed_status = TRUE 
    AND p.billing_status = FALSE /* <<<--- NEW CONDITION ADDED */
    ORDER BY p.patients_lastname ASC
";

if ($conn) {
    if ($stmt = $conn->prepare($sql_patients)) {
        // Assuming patients_id is an integer (i) in the query condition, 
        // though not used here, the query is safe without binding.
        $stmt->execute();
        $patients_for_billing = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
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
    <title>ACCOUNTS: Select Patient for Billing</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { border: 1px solid #333; padding: 12px; text-align: left; vertical-align: middle; }
        .data-table th { background-color: #5a5a5a; color: white; } /* Accounts color */
        .select-button { 
            background-color: #007bff; 
            color: white; 
            padding: 8px 15px; 
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .select-button:hover {
            background-color: #0056b3;
        }
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red; }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - ACCOUNTS Module</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <h2>Select Patient to Generate Final Bill</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php 
        if (!empty($message)) {
            $alert_class = (strpos($message, 'Error') !== false || strpos($message, 'failed') !== false) ? 'error-alert' : 'success-alert';
            echo '<div class="' . $alert_class . '">' . htmlspecialchars($message) . '</div>';
        }
        ?>

        <?php if (empty($patients_for_billing)): ?>
            <p>No patients are currently marked as fully dispensed and ready for billing.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Patient Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients_for_billing as $patient): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($patient['patients_id']); ?></td>
                        <td><?php echo htmlspecialchars($patient['patients_firstname'] . ' ' . $patient['patients_lastname']); ?></td>
                        <td>
                            <a href="billing_form.php?patient_id=<?php echo htmlspecialchars($patient['patients_id']); ?>" class="select-button">
                                Generate Bill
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