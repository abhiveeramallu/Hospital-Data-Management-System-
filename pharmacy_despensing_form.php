<?php
// pharmacy_dispensing_form.php - Pharmacist records medicine dispensed for a prescription
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only PHARMACY can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'PHARMARCY') {
    header("location: staff.php");
    exit;
}

$message = "";
$test_id = null;
$prescription_info = null;
$dispensed_items = [];
$pharmacist_id = $_SESSION['id'];

// --- STEP 1: LOAD DATA AND HANDLE GET REQUEST ---
if (isset($_GET['test_id'])) {
    $test_id = intval($_GET['test_id']);

    // Fetch prescription and patient details
    $sql_info = "
        SELECT 
            t.test_id, t.final_medication, t.test_name, t.dispensed_status,
            p.patients_firstname, p.patients_lastname, p.patients_id
        FROM patient_test t
        JOIN patients_record p ON t.patients_id = p.patients_id
        WHERE t.test_id = ? AND t.final_medication IS NOT NULL
    ";

    if ($stmt = $conn->prepare($sql_info)) {
        $stmt->bind_param("i", $test_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $prescription_info = $result->fetch_assoc();
            
            if ($prescription_info['dispensed_status']) {
                $message = "This prescription has already been marked as fully dispensed.";
            }
        } else {
            $message = "Error: Prescription not found or is not yet finalized by the doctor.";
        }
        $stmt->close();
    } 

    // Fetch already dispensed items for this prescription
    $sql_items = "SELECT medicine_name, quantity FROM pharmacy_dispensing WHERE test_id = ?";
    if ($stmt = $conn->prepare($sql_items)) {
        $stmt->bind_param("i", $test_id);
        $stmt->execute();
        $dispensed_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
} else {
    $message = "Error: No Test ID provided. Please select a prescription from the list.";
}

// --- STEP 2: HANDLE ADDING A MEDICINE ITEM (POST REQUEST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_medicine_item'])) {
    $t_id = intval($_POST['test_id']); 
    $medicine = trim($_POST['medicine_name']); 
    $quantity = intval($_POST['quantity']); 

    if ($t_id > 0 && !empty($medicine) && $quantity > 0) {
        // Insert the medicine item into the new pharmacy_dispensing table
        $sql_insert = "INSERT INTO pharmacy_dispensing (test_id, medicine_name, quantity, dispensed_by_staff_id) VALUES (?, ?, ?, ?)";
        
        if ($stmt = $conn->prepare($sql_insert)) {
            $stmt->bind_param("isii", $t_id, $medicine, $quantity, $pharmacist_id);
            
            if ($stmt->execute()) {
                // Success: Redirect back to the form page to clear POST data and show the new item
                $_SESSION['form_message'] = "Medicine item '$medicine' added to dispensing list.";
                header("Location: pharmacy_dispensing_form.php?test_id=" . $t_id);
                exit; 
            } else {
                $message = "Error adding medicine: " . $stmt->error;
            }
            $stmt->close();
        } else {
             $message = "Database preparation error: " . $conn->error;
        }
    } else {
        $message = "Error: Medicine name and Quantity must be valid.";
    }
}

// Check for a one-time message after adding an item
if (isset($_SESSION['form_message'])) {
    $message = $_SESSION['form_message'];
    unset($_SESSION['form_message']); 
}


// --- STEP 3: HANDLE FINALIZING DISPENSING (Marking as COMPLETE) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['finalize_dispensing'])) {
    $t_id = intval($_POST['test_id']); 

    // Check if any items were actually added before finalizing
    if (count($dispensed_items) > 0) {
        // Update patient_test table to mark the dispensing as 100% complete
        $sql_finalize = "UPDATE patient_test SET dispensed_status = TRUE WHERE test_id = ?";
        
        if ($stmt = $conn->prepare($sql_finalize)) {
            $stmt->bind_param("i", $t_id);
            
            if ($stmt->execute()) {
                // Success: Redirect back to the main list
                $_SESSION['dispense_message'] = "Prescription for " . htmlspecialchars($prescription_info['patients_lastname']) . " is now fully dispensed and finalized.";
                header("Location: pharmacy_dispense_list.php"); 
                exit; 
            } else {
                $message = "Error finalizing dispensing: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $message = "Error: You must add at least one medicine item before finalizing.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PHARMACY: Record Dispensing</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dispensing-info, .dispensing-form { 
            max-width: 800px; margin: 20px auto; padding: 20px; border: 1px solid #17a2b8; border-radius: 5px; background-color: #f8f9fa; 
        }
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red; }
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        .list-table th, .list-table td { border: 1px solid #ccc; padding: 6px; }
        .list-table th { background-color: #e9ecef; }
        .finalize-btn { background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin-top: 15px; }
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
        <h2>Record Medicine Dispensing</h2>
        <a href="pharmacy_dispense_list.php">← Back to Pending Prescriptions</a>

        <?php 
        if (!empty($message)) {
            $alert_class = (strpos($message, 'Error') !== false) ? 'error-alert' : 'success-alert';
            echo '<div class="' . $alert_class . '">' . htmlspecialchars($message) . '</div>';
        }
        ?>

        <?php if ($prescription_info && !$prescription_info['dispensed_status']): ?>
            <div class="dispensing-info">
                <h3>Patient: <?php echo htmlspecialchars($prescription_info['patients_firstname'] . ' ' . $prescription_info['patients_lastname']); ?> (ID: <?php echo htmlspecialchars($prescription_info['patients_id']); ?>)</h3>
                <p><strong>Doctor's Prescription/Instructions:</strong></p>
                <div style="white-space: pre-wrap; border: 1px dashed #ccc; padding: 10px; background-color: #fff; margin-bottom: 15px;">
                    <?php echo htmlspecialchars($prescription_info['final_medication']); ?>
                </div>
            </div>

            <div class="dispensing-form">
                <h4>Add Medicine Item (Table: `pharmacy_dispensing`)</h4>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?test_id=' . htmlspecialchars($test_id); ?>" method="post">
                    <input type="hidden" name="add_medicine_item" value="1">
                    <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($test_id); ?>">
                    
                    <div class="form-group">
                        <label>Medicine Name/Description</label>
                        <input type="text" name="medicine_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <input type="submit" value="Add Item to Dispensing List">
                    </div>
                </form>

                <hr>

                <h4>Dispensed Items So Far (<?php echo count($dispensed_items); ?>)</h4>
                <?php if (empty($dispensed_items)): ?>
                    <p>No items have been added to this prescription yet.</p>
                <?php else: ?>
                    <table class="list-table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Medicine Name</th>
                                <th>Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dispensed_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['medicine_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                
                <hr>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?test_id=' . htmlspecialchars($test_id); ?>" method="post">
                    <input type="hidden" name="finalize_dispensing" value="1">
                    <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($test_id); ?>">
                    <button type="submit" class="finalize-btn">Mark Prescription as Fully DISPENSED</button>
                    <p style="margin-top: 5px; color: #dc3545;">**Click this only after ALL medicines are added.**</p>
                </form>

            </div>
        <?php elseif ($prescription_info && $prescription_info['dispensed_status']): ?>
             <div class="dispensing-info success-alert">
                 Prescription for <?php echo htmlspecialchars($prescription_info['patients_lastname']); ?> is already **fully dispensed** and finalized.
             </div>
        <?php endif; ?>
    </div>
</body>
</html>