<?php
// diagnosis.php - Doctor views all patient data for final diagnosis/medication
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only DOCTOR can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'DOCTOR') {
    header("location: staff.php");
    exit;
}

$patients_complete_data = []; 

// --- FETCH COMPLETE PATIENT DATA (I + II + III) ---
// Join all tables to get the full picture, prioritizing records where lab results are available (test_result IS NOT NULL).
// d.test_result is used here, matching the column name in your database structure (Table: patient_test).
$sql_complete_data = "
    SELECT 
        p.patients_id, p.patients_firstname, p.patients_lastname, p.symptom_sickness,
        t.blood_pressure, t.heart_beat, t.Height, t.Weight,
        d.test_description, d.test_result, d.comment, d.return_date
    FROM patients_record p
    JOIN patients_triage t ON p.patients_id = t.patients_id
    JOIN patient_test d ON p.patients_id = d.patients_id 
    WHERE d.test_result IS NOT NULL
    ORDER BY d.return_date DESC
";

if ($result = $conn->query($sql_complete_data)) {
    while ($row = $result->fetch_assoc()) {
        $patients_complete_data[] = $row;
    }
    $result->free();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor: View Complete Records</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { border: 1px solid #333; padding: 8px; text-align: left; vertical-align: top; }
        .data-table th { background-color: #dc3545; color: white; }
        .medication-link {
            display: inline-block;
            padding: 5px 10px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - DOCTOR Module</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION["designation"]); ?> <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <h2>View Complete Patient Records (For Final Medication/Treatment)</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php if (empty($patients_complete_data)): ?>
            <p>No patients currently have finalized lab results for review.</p>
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
                    <?php foreach ($patients_complete_data as $patient): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($patient['patients_id']); ?></td>
                        <td><?php echo htmlspecialchars($patient['patients_firstname'] . ' ' . $patient['patients_lastname']); ?></td>
                        <td><?php echo htmlspecialchars($patient['symptom_sickness']); ?></td>
                        <td><?php echo htmlspecialchars($patient['blood_pressure'] . ' / ' . $patient['heart_beat']); ?></td>
                        <td><?php echo htmlspecialchars($patient['test_description']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($patient['test_result']); ?> 
                            <br><small>(Completed: <?php echo htmlspecialchars($patient['return_date']); ?>)</small>
                        </td>
                        <td><?php echo htmlspecialchars($patient['comment']); ?></td>
                        <td><a href="medication.php?patient_id=<?php echo $patient['patients_id']; ?>" class="medication-link">Prescribe Medicine</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>