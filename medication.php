<?php
// medication.php - Doctor records final treatment/medication and finalizes the record
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only DOCTOR can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'DOCTOR') {
    header("location: staff.php");
    exit;
}

$message = "";
$test_id = null;
$patient_info = null;

// --- STEP 1: LOAD DATA ---
if (isset($_GET['test_id'])) {
    $test_id = intval($_GET['test_id']);

    if ($test_id === 0) {
         $message = "Error: Invalid Test ID provided. Please return to the review list.";
    } else {
        // Fetch ALL data needed for review and form submission
        $sql_info = "
            SELECT 
                t.test_id, t.test_name, t.test_result, t.comment, t.return_date,
                p.patients_firstname, p.patients_lastname, p.patients_id, p.symptom_sickness,
                tr.vitals_bp, tr.vitals_pulse 
            FROM patient_test t
            JOIN patients_record p ON t.patients_id = p.patients_id
            JOIN patients_triage tr ON p.patients_id = tr.patients_id
            WHERE t.test_id = ? AND t.test_result IS NOT NULL
        ";

        if ($stmt = $conn->prepare($sql_info)) {
            $stmt->bind_param("i", $test_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $patient_info = $result->fetch_assoc();
                $bp = $patient_info['vitals_bp'] ?? 'N/A';
                $pulse = $patient_info['vitals_pulse'] ?? 'N/A';
                $patient_info['vitals_display'] = htmlspecialchars($bp . ' / ' . $pulse);
            } else {
                $message = "Error: Test record not found or results are not complete.";
            }
            $stmt->close();
        } else {
            $message = "Database preparation error: " . $conn->error;
        }
    }
} else {
    $message = "Error: No Test ID provided for medication. Please use the 'Prescribe Medicine' button from the review list.";
}

// --- STEP 2: HANDLE FORM SUBMISSION (FINAL UPDATE) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['finalize_treatment'])) {
    
    $t_id = intval($_POST['test_id']); 
    $final_medication_text = trim($_POST['Final_Medication']); 
    
    // This is the CRITICAL UPDATE: Saving the prescription to the single column
    $sql_update = "UPDATE patient_test SET final_medication = ? WHERE test_id = ?";
    
    if ($stmt = $conn->prepare($sql_update)) {
        $stmt->bind_param("si", $final_medication_text, $t_id);
        
        if ($stmt->execute()) {
            $patient_name = $patient_info ? $patient_info['patients_firstname'] . ' ' . $patient_info['patients_lastname'] : 'Patient';

            // Success: Redirect back to the review list with a success message
            $_SESSION['review_message'] = "Prescription confirmed for Test ID: " . $t_id . ". The patient's record is now finalized.";
            header("Location: final_review.php"); // Redirect back to the list page
            exit; 
        } else {
            $message = "Error recording treatment: " . $stmt->error;
        }
        $stmt->close();
    } else {
         $message = "Database preparation error: " . $conn->error;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor: Final Medication</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .medication-form { max-width: 700px; margin: 20px auto; padding: 20px; border: 1px solid #007bff; border-radius: 5px; background-color: #f8f9fa; }
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red; }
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
        <h2>Prescribe Final Treatment / Medication</h2>
        <a href="final_review.php">← Back to Review List</a>

        <?php if (!empty($message)) : ?>
            <div class="error-alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($patient_info): ?>
            <div class="medication-form">
                <h3>Patient: <?php echo htmlspecialchars($patient_info['patients_firstname'] . ' ' . $patient_info['patients_lastname']); ?> (ID: <?php echo htmlspecialchars($patient_info['patients_id']); ?>)</h3>
                <p><strong>Complaint:</strong> <?php echo htmlspecialchars($patient_info['symptom_sickness']); ?></p>
                <p><strong>Vitals (BP/HR):</strong> <?php echo htmlspecialchars($patient_info['vitals_display']); ?></p>
                <p><strong>Test Result:</strong> <?php echo htmlspecialchars($patient_info['test_result']); ?></p>
                <p><strong>Lab Comment:</strong> <?php echo htmlspecialchars($patient_info['comment']); ?></p>

                <hr>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?test_id=' . htmlspecialchars($patient_info['test_id']); ?>" method="post">
                    <input type="hidden" name="finalize_treatment" value="1">
                    <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($patient_info['test_id']); ?>">
                    
                    <div class="form-group">
                        <label>Final Medication/Treatment Prescription (Doctor's Comment)</label>
                        <textarea name="Final_Medication" rows="8" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <input type="submit" value="Finalize Treatment & Save Record">
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>