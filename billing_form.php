<?php
// billing_form.php - Form to calculate and generate the final bill (Table VI)
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only ACCOUNTS can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'ACCOUNTS') {
    header("location: staff.php");
    exit;
}

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;
$patient_info = null;
$bill_data = [];
$message = "";

// --- Load Patient and Service Data ---
if ($patient_id > 0) {
    // 1. Get Patient Details
    // Assuming patients_id is an integer (i). If it's a string, change "i" to "s" in bind_param.
    $sql_patient = "SELECT patients_firstname, patients_lastname FROM patients_record WHERE patients_id = ?";
    if ($stmt = $conn->prepare($sql_patient)) {
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $patient_info = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    // 2. Calculate Costs (Mock Data - Replace with real cost lookup)
    
    // Total Medicine Cost
    $sql_med = "
        SELECT SUM(pd.quantity) as total_items 
        FROM pharmacy_dispensing pd
        JOIN patient_test pt ON pd.test_id = pt.test_id
        WHERE pt.patients_id = ?
    ";
    $total_meds_qty = 0;
    if ($stmt = $conn->prepare($sql_med)) {
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $total_meds_qty = $result['total_items'] ?? 0;
        $stmt->close();
    }
    // Mock cost: 20 per item
    $bill_data['medicine_charge'] = $total_meds_qty * 20; 

    // Total Lab Cost (Using 'test_result' as the final column name)
    $sql_lab = "
        SELECT COUNT(test_id) as total_tests 
        FROM patient_test 
        WHERE patients_id = ? 
        AND test_result IS NOT NULL 
        AND test_result <> ''      
    ";
    $total_tests = 0;
    if ($stmt = $conn->prepare($sql_lab)) {
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $total_tests = $result['total_tests'] ?? 0;
        $stmt->close();
    }
    // Mock cost: 150 per test
    $bill_data['lab_charge'] = $total_tests * 150; 

    // Mock/Default Charges
    $bill_data['doctor_charge'] = 500;
    $bill_data['nursing_charge'] = 100;
    $bill_data['room_charge_per_day'] = 300; // Default for form
    $bill_data['operation_charge'] = 0; 
    $bill_data['advance_payment'] = 0; 

} else {
    $message = "Error: No patient ID provided. Please select a patient from the list.";
}


// --- Handle Form Submission (Generate Final Bill) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['generate_bill'])) {
    // Collect and sanitize all charges from the form
    $form_data = [
        'bill_id' => trim($_POST['bill_id']),
        'patient_id_fk' => intval($_POST['patient_id_fk']),
        'doctor_charge' => floatval($_POST['doctor_charge']),
        'medicine_charge' => floatval($_POST['medicine_charge']),
        'room_charge_per_day' => floatval($_POST['room_charge_per_day']),
        'num_days_room' => intval($_POST['num_days_room']),
        'nursing_charge' => floatval($_POST['nursing_charge']),
        'lab_charge' => floatval($_POST['lab_charge']),
        'operation_charge' => floatval($_POST['operation_charge']),
        'advance_payment' => floatval($_POST['advance_payment']),
        'insurance_info' => trim($_POST['insurance_info']),
        'generated_by_staff_id' => $_SESSION['id'] // Accounts staff ID
    ];

    $total_room_charge = $form_data['room_charge_per_day'] * $form_data['num_days_room'];
    $subtotal = $form_data['doctor_charge'] + $form_data['medicine_charge'] + $total_room_charge + $form_data['nursing_charge'] + $form_data['lab_charge'] + $form_data['operation_charge'];
    $net_amount = $subtotal - $form_data['advance_payment'];

    // SQL 1: Insert into the patients_bill table (Table VI)
    $sql_insert_bill = "
        INSERT INTO patients_bill (
            bill_id, patients_id, doctor_charge, medicine_charge, room_charge, 
            nursing_charge, lab_charge, operation_charge, advance_payment, 
            health_card, total_amount, generated_by_staff_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    if ($stmt = $conn->prepare($sql_insert_bill)) {
        // Data types: s=string, i=integer, d=double/float
        $stmt->bind_param("siddddddsdsi", 
            $form_data['bill_id'], $form_data['patient_id_fk'], $form_data['doctor_charge'], 
            $form_data['medicine_charge'], $total_room_charge, $form_data['nursing_charge'], 
            $form_data['lab_charge'], $form_data['operation_charge'], $form_data['advance_payment'], 
            $form_data['insurance_info'], $net_amount, $form_data['generated_by_staff_id']
        );
        
        if ($stmt->execute()) {
            $stmt->close(); // Close the insert statement

            // --- NEW LOGIC: MARK PATIENT AS BILLED ---
            $sql_mark_billed = "UPDATE patients_record SET billing_status = TRUE WHERE patients_id = ?";
            
            if ($stmt_update = $conn->prepare($sql_mark_billed)) {
                $stmt_update->bind_param("i", $form_data['patient_id_fk']);
                $stmt_update->execute();
                $stmt_update->close();
            } else {
                error_log("Failed to mark patient as billed: " . $conn->error);
            }
            // --- END NEW LOGIC ---

            $_SESSION['billing_message'] = "Bill (ID: " . $form_data['bill_id'] . ") successfully generated for " . htmlspecialchars($patient_info['patients_lastname']) . ". Net payable: " . number_format($net_amount, 2);
            header("Location: billing.php"); 
            exit;
        } else {
            $message = "Error generating bill: " . $stmt->error;
            $stmt->close();
        }
    } else {
        $message = "Database preparation error (Insert Bill): " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ACCOUNTS: Generate Bill</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .billing-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            max-width: 900px;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #5a5a5a;
            border-radius: 8px;
            background-color: #f9f9f9;
        }
        .form-group { margin-bottom: 10px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 3px; font-size: 0.9em; }
        .form-group input[type="text"], .form-group input[type="number"] { width: 95%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .mandatory-charge { color: #dc3545; }
        .optional-charge { color: #007bff; }
        .form-submit { grid-column: 1 / -1; text-align: center; padding-top: 15px; }
        .generate-btn { background-color: #28a745; color: white; padding: 12px 25px; border: none; border-radius: 5px; cursor: pointer; font-size: 1.1em; }
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red; }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - Patient Billing Module (TABLE VI)</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <h2>Generate New Patient Bill (TABLE VI)</h2>
        <a href="billing.php">← Back to Patient List</a>

        <?php 
        if (!empty($message)) {
            $alert_class = (strpos($message, 'Error') !== false || strpos($message, 'failed') !== false) ? 'error-alert' : 'success-alert';
            echo '<div class="' . $alert_class . '">' . htmlspecialchars($message) . '</div>';
        }
        ?>

        <?php if ($patient_info): ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?patient_id=' . htmlspecialchars($patient_id); ?>" method="post">
            <input type="hidden" name="generate_bill" value="1">
            <input type="hidden" name="patient_id_fk" value="<?php echo htmlspecialchars($patient_id); ?>">

            <div class="billing-form-grid">
                
                <div class="form-group">
                    <label>Bill ID (Varchar(50) PK)</label>
                    <input type="text" name="bill_id" value="<?php echo 'B-' . time() . rand(100, 999); ?>" readonly required>
                </div>
                <div class="form-group">
                    <label class="mandatory-charge">Patient ID (Varchar(5) FK)</label>
                    <input type="text" value="<?php echo htmlspecialchars($patient_id); ?>" readonly required>
                </div>
                <div class="form-group">
                    <label class="mandatory-charge">Doctor Charge</label>
                    <input type="number" name="doctor_charge" value="<?php echo htmlspecialchars($bill_data['doctor_charge']); ?>" min="0" step="0.01" required>
                </div>

                <div class="form-group">
                    <label class="mandatory-charge">Medicine Charge (Auto-Calculated)</label>
                    <input type="number" name="medicine_charge" value="<?php echo htmlspecialchars($bill_data['medicine_charge']); ?>" min="0" step="0.01" readonly required>
                </div>
                <div class="form-group">
                    <label class="mandatory-charge">Room Charge (Per Day)</label>
                    <input type="number" name="room_charge_per_day" value="<?php echo htmlspecialchars($bill_data['room_charge_per_day']); ?>" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label class="mandatory-charge">No. of Days (for Room)</label>
                    <input type="number" name="num_days_room" value="1" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="optional-charge">Nursing Charge</label>
                    <input type="number" name="nursing_charge" value="<?php echo htmlspecialchars($bill_data['nursing_charge']); ?>" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label class="optional-charge">Lab Charge (Auto-Calculated)</label>
                    <input type="number" name="lab_charge" value="<?php echo htmlspecialchars($bill_data['lab_charge']); ?>" min="0" step="0.01" readonly>
                </div>
                <div class="form-group">
                    <label class="optional-charge">Operation Charge</label>
                    <input type="number" name="operation_charge" value="<?php echo htmlspecialchars($bill_data['operation_charge']); ?>" min="0" step="0.01">
                </div>

                <div class="form-group">
                    <label class="optional-charge">Advance Payment</label>
                    <input type="number" name="advance_payment" value="<?php echo htmlspecialchars($bill_data['advance_payment']); ?>" min="0" step="0.01">
                </div>
                <div class="form-group" style="grid-column: 2 / span 2;">
                    <label>Health Card/Insurance Info</label>
                    <input type="text" name="insurance_info" value="">
                </div>
                
                <div class="form-submit">
                    <button type="submit" class="generate-btn">Generate Final Bill</button>
                </div>
            </div>
        </form>
        <?php else: ?>
            <p>Could not load patient details for billing. Please return to the list and select a patient.</p>
        <?php endif; ?>
    </div>
</body>
</html>