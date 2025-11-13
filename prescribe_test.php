<?php
// prescribe_test.php - Doctor's Final Diagnosis Module (Table III Insertion)
require_once 'config.php';

// Check if session has not been started yet
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only DOCTOR can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'DOCTOR') {
    header("location: staff.php");
    exit;
}

$designation = $_SESSION["designation"];
$message = "";
$patients_awaiting_diagnosis = []; 

// Check for a one-time message after a successful redirect
if (isset($_SESSION['prescribe_message'])) {
    $message = $_SESSION['prescribe_message'];
    unset($_SESSION['prescribe_message']); 
}

// --- HANDLE DIAGNOSIS/PRESCRIPTION FORM SUBMISSION (Table III Insertion) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['record_final_diagnosis'])) {

    // 1. Collect and sanitize input
    $p_id = intval($_POST['patients_id']); 
    $test_result = trim($_POST['Final_Diagnosis']);      // Maps to test_result
    $test_description = trim($_POST['Prescription_Details']); // Maps to test_description
    $doctor_comment = trim($_POST['Doctor_Comment']);    // Maps to comment
    $fee = floatval($_POST['Fee']);                     // Maps to fee
    
    // Collect auto-fill fields
    $doctor_id = $_SESSION['id']; 
    $date_time = date('Y-m-d H:i:s');
    
    // 2. Prepare the INSERT statement for patient_test (Table III)
    // Columns: patients_id, doctor_id, test_result, test_description, comment, fee, date_time
    $sql = "INSERT INTO patient_test (patients_id, doctor_id, test_result, test_description, comment, fee, date_time) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        // Bind parameters: i i s s s d s 
        $stmt->bind_param("iissdss", 
            $p_id, 
            $doctor_id, 
            $test_result,         
            $test_description,    
            $doctor_comment,      
            $fee,
            $date_time
        );
        
        // 3. Execute
        if ($stmt->execute()) {
            $_SESSION['prescribe_message'] = "Final diagnosis and prescription recorded for Patient ID: {$p_id}.";
            header("Location: prescribe_test.php"); // Redirect
            exit; 
        } else {
            $message = "Error recording diagnosis: " . $stmt->error;
        }
        $stmt->close();
    } else {
         $message = "Database preparation error: " . $conn->error;
    }
}

// --- FETCH PATIENT DATA for Doctor's Review (Patients who completed Triage but lack FINAL Diagnosis) ---
// This query selects patients with a Triage record (Table II) but no Final Diagnosis record (Table III).
$sql_patients = "
    SELECT 
        p.patients_id, p.patients_firstname, p.patients_lastname, p.symptom_sickness,
        t.blood_pressure, t.heart_beat, t.Height, t.Weight, t.time_of_reg
    FROM patients_record p
    JOIN patients_triage t ON p.patients_id = t.patients_id
    LEFT JOIN patient_test d ON p.patients_id = d.patients_id 
    WHERE d.patients_id IS NULL OR d.test_result IS NULL 
    ORDER BY t.time_of_reg ASC
";

if ($result = $conn->query($sql_patients)) {
    while ($row = $result->fetch_assoc()) {
        $patients_awaiting_diagnosis[] = $row;
    }
    $result->free();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor: Prescribe Test / Final Diagnosis</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .test-form { max-width: 800px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; }
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red;}
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { border: 1px solid #333; padding: 8px; text-align: left; }
        .data-table th { background-color: #dc3545; color: white; }
        .data-table tr:nth-child(even) { background-color: #f2f2f2; }
        .data-table tr:hover { background-color: #ddd; }
        textarea { width: 100%; min-height: 100px; resize: vertical; }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - <?php echo htmlspecialchars($designation); ?> Module</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($designation); ?> <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <h2>Prescribe Test / Record Final Diagnosis (Table III)</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php if (!empty($message)) : ?>
            <div class="<?php echo (strpos($message, 'Error') === false ? 'success-alert' : 'error-alert'); ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="test-form">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="record_final_diagnosis" value="1">
                
                <h3>Select Patient for Diagnosis</h3>
                
                <div class="form-group">
                    <label>Select Patient</label>
                    <select name="patients_id" required>
                        <option value="">-- Select Patient --</option>
                        <?php foreach ($patients_awaiting_diagnosis as $patient) : ?>
                            <option value="<?php echo htmlspecialchars($patient['patients_id']); ?>">
                                <?php echo htmlspecialchars($patient['patients_firstname'] . ' ' . $patient['patients_lastname'] . ' (Complaint: ' . $patient['symptom_sickness'] . ' - Triage Time: ' . date('h:i a', strtotime($patient['time_of_reg'])) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <hr>
                
                <h3>Record Final Diagnosis (Table III)</h3>

                <div class="form-group">
                    <label>Final Diagnosis (Saved to 'test_result')</label>
                    <input type="text" name="Final_Diagnosis" required>
                </div>

                <div class="form-group">
                    <label>Prescription Details (Saved to 'test_description')</label>
                    <textarea name="Prescription_Details" rows="5" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Fee Charged for Doctor's Service (Saved to 'fee')</label>
                    <input type="number" name="Fee" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Doctor's Final Comment (Saved to 'comment')</label>
                    <textarea name="Doctor_Comment" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <input type="submit" value="Finalize Diagnosis & Save Record (Table III)">
                </div>
            </form>
        </div>
        
        <hr>
        
        <h3>Patients Awaiting Final Diagnosis</h3>
        
        <?php if (empty($patients_awaiting_diagnosis)): ?>
            <div class="success-alert">All triaged patients have a final diagnosis.</div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Chief Complaint</th>
                        <th>Vitals (BP/HR)</th>
                        <th>Time Triage Done</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients_awaiting_diagnosis as $patient): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($patient['patients_id']); ?></td>
                        <td><?php echo htmlspecialchars($patient['patients_firstname'] . ' ' . $patient['patients_lastname']); ?></td>
                        <td><?php echo htmlspecialchars($patient['symptom_sickness']); ?></td>
                        <td><?php echo htmlspecialchars($patient['blood_pressure']) . ' / ' . htmlspecialchars($patient['heart_beat']); ?></td>
                        <td><?php echo htmlspecialchars(date('h:i a', strtotime($patient['time_of_reg']))); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
    </div>
</body>
</html>