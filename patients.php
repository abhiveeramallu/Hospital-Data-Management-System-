<?php
// patients.php - Patient Registration Module & Viewing
require_once 'config.php';

// Check if session has not been started yet (Safety measure)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only RECEPTIONIST and DOCTOR can access this page
if (!isset($_SESSION["loggedin"]) || ($_SESSION["designation"] !== 'RECEPTIONIST' && $_SESSION["designation"] !== 'DOCTOR')) {
    header("location: staff.php");
    exit;
}

$designation = $_SESSION["designation"];
$action = $_GET['action'] ?? 'register'; // Default action is register
$registration_message = "";

// --- HANDLE PATIENT DELETION (RECEPTIONIST/ADMIN DUTY) ---
if ($action == 'delete' && $designation == 'RECEPTIONIST' && isset($_GET['id'])) {
    $patient_id = intval($_GET['id']);
    $triage_delete_success = true; // Flag to track success of the first step
    
    // Check if the ID is valid
    if ($patient_id > 0) {
        
        // --- STEP 1: Delete DEPENDENT (Child) records first (patients_triage) ---
        // This MUST be done first due to the Foreign Key Constraint
        $sql_delete_triage = "DELETE FROM patients_triage WHERE patients_id = ?";
        $stmt_triage = null; // Initialize to null
        
        if ($stmt_triage = $conn->prepare($sql_delete_triage)) {
            $stmt_triage->bind_param("i", $patient_id);
            
            if (!$stmt_triage->execute()) {
                // Triage deletion failed
                $registration_message = "Error deleting related triage records: " . $stmt_triage->error;
                $triage_delete_success = false;
            }
            $stmt_triage->close(); // Always close the statement
        } else {
            // Triage preparation failed
            $registration_message = "Database preparation error (Triage Delete): " . $conn->error;
            $triage_delete_success = false;
        }

        // --- STEP 2: Delete PARENT record (patients_record) only if Step 1 succeeded ---
        if ($triage_delete_success) {
            $sql_delete_patient = "DELETE FROM patients_record WHERE patients_id = ?";
            $stmt_patient = null; // Initialize to null
            
            if ($stmt_patient = $conn->prepare($sql_delete_patient)) {
                $stmt_patient->bind_param("i", $patient_id);
                
                if ($stmt_patient->execute()) {
                    // Final Success message
                    $registration_message = "Patient ID {$patient_id} and related records deleted successfully!";
                } else {
                    // Patient delete failed
                    $registration_message = "Error deleting patient record: " . $stmt_patient->error;
                }
                $stmt_patient->close(); // Always close the statement
            } else {
                // Patient delete preparation failed
                $registration_message = "Database preparation error (Patient Delete): " . $conn->error;
            }
        }
    } else {
        $registration_message = "Invalid patient ID for deletion.";
    }
    // Change action back to register/view after delete
    $action = 'register'; 
}


// --- HANDLE PATIENT REGISTRATION FORM SUBMISSION (RECEPTIONIST DUTY) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_patient'])) {

    // 1. Collect and sanitize input
    $p_firstname = trim($_POST['patients_firstname']);
    $p_lastname = trim($_POST['patients_lastname']);
    $p_age = (int)$_POST['Age'];
    $p_marital_status = trim($_POST['marital_status']);
    $p_gender = trim($_POST['Gender']);
    $p_lga = trim($_POST['Lga']);
    $p_state = trim($_POST['State']);
    $p_home_address = trim($_POST['home_address']);
    $p_resident_address = trim($_POST['resident_address']);
    $p_phone_no = trim($_POST['phone_no']);
    $p_email = trim($_POST['Email']);
    
    // Input variables (data sourced from form)
    $p_symptom = trim($_POST['Symptom']); 
    $p_comment = trim($_POST['Comment']);
    $p_type = trim($_POST['Patint_type']); // PHP variable name matching HTML form input name
    
    // Auto-fill fields
    $admin_id = $_SESSION['id']; 
    $time_of_reg = date('Y-m-d H:i:s');
    
    // 2. Prepare the INSERT statement
    // Using confirmed column names: patient_type, symptom_sickness, comment
    // Ensure all 16 placeholders are mapped correctly.
    $sql = "INSERT INTO patients_record (patients_firstname, patients_lastname, Age, marital_status, Gender, Lga, State, home_address, resident_address, phone_no, Email, symptom_sickness, comment, patient_type, Admin, time_of_reg) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        // Bind parameters (16 parameters in total)
        // Correct binding types (ssisssssssssssss) based on typical string/integer types
        $stmt->bind_param("ssisssssssssssss", 
            $p_firstname, $p_lastname, $p_age, $p_marital_status, $p_gender, $p_lga, $p_state, $p_home_address, $p_resident_address, $p_phone_no, $p_email, $p_symptom, $p_comment, $p_type, $admin_id, $time_of_reg
        );
        
        // 3. Execute
        if ($stmt->execute()) {
            $registration_message = "Patient {$p_firstname} {$p_lastname} registered successfully! Patient ID: " . $conn->insert_id;
        } else {
            $registration_message = "Error registering patient: " . $stmt->error;
        }
        $stmt->close();
    } else {
         $registration_message = "Database preparation error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Module: <?php echo ucfirst(str_replace('_', ' ', $action)); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .registration-form { max-width: 800px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; }
        .form-row { display: flex; gap: 20px; margin-bottom: 15px; }
        .form-group.half { flex: 1; }
        textarea { resize: vertical; }
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red;}
        
        /* IMPROVED TABLE STYLES for better visibility */
        .patient-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .patient-table th, .patient-table td { border: 1px solid #333; /* Darker border */ padding: 10px; text-align: left; }
        .patient-table th { background-color: #007bff; /* Blue header */ color: white; }
        .patient-table tr:nth-child(even) { background-color: #f2f2f2; } /* Light gray alternate rows */
        .patient-table tr:hover { background-color: #ddd; }
        .delete-link { color: red; text-decoration: none; font-weight: bold; }
        .delete-link:hover { text-decoration: underline; }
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
        <h2><?php echo ($action == 'register' ? 'Patient Registration (Table I)' : 'View Patients & Diagnose'); ?></h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php if (!empty($registration_message)) : ?>
            <div class="<?php echo (strpos($registration_message, 'Error') === false ? 'success-alert' : 'error-alert'); ?>">
                <?php echo $registration_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($action == 'register' && $designation == 'RECEPTIONIST'): ?>
            <div class="registration-form">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>?action=register" method="post">
                    <input type="hidden" name="register_patient" value="1">
                    
                    <h3>Patient Personal Details</h3>
                    
                    <div class="form-row">
                        <div class="form-group half"><label>First Name</label><input type="text" name="patients_firstname" required></div>
                        <div class="form-group half"><label>Last Name</label><input type="text" name="patients_lastname" required></div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half"><label>Age</label><input type="number" name="Age" min="0" required></div>
                        <div class="form-group half"><label>Marital Status</label><input type="text" name="marital_status" required></div>
                    </div>

                    <div class="form-row">
                        <div class="form-group half"><label>Gender</label>
                            <select name="Gender" required><option value="Male">Male</option><option value="Female">Female</option></select>
                        </div>
                        <div class="form-group half"><label>Patient Type</label>
                            <select name="Patint_type" required><option value="In-Patient">In-Patient</option><option value="Out-Patient">Out-Patient</option></select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half"><label>LGA</label><input type="text" name="Lga" required></div>
                        <div class="form-group half"><label>State</label><input type="text" name="State" required></div>
                    </div>

                    <h3>Contact & Medical Details</h3>
                    
                    <div class="form-group"><label>Home Address</label><input type="text" name="home_address" required></div>
                    <div class="form-group"><label>Resident Address</label><input type="text" name="resident_address" required></div>
                    
                    <div class="form-row">
                        <div class="form-group half"><label>Phone Number</label><input type="text" name="phone_no" required></div>
                        <div class="form-group half"><label>Email</label><input type="email" name="Email"></div>
                    </div>
                    
                    <div class="form-group"><label>Chief Complaint/Symptom (Table I)</label><textarea name="Symptom" rows="3" required></textarea></div>
                    <div class="form-group"><label>Receptionist Comment (Table I)</label><textarea name="Comment" rows="2"></textarea></div>

                    <div class="form-group">
                        <input type="submit" value="Register Patient">
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
        <hr>

        ## Patient List (Table I Records)

        <table class="patient-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Type</th>
                    <th>Symptom</th>
                    <th>Reg. Time</th>
                    <th>Registered By</th>
                    <?php 
                    // Only show the Action column if the user is a RECEPTIONIST
                    if ($designation == 'RECEPTIONIST'): 
                    ?>
                        <th>Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php
            // Query the database to retrieve all patient records
            $sql_select = "SELECT 
                            patients_id, patients_firstname, patients_lastname, Age, patient_type, symptom_sickness, time_of_reg, Admin 
                           FROM patients_record 
                           ORDER BY time_of_reg DESC";
            
            if ($result = $conn->query($sql_select)) {
                $col_span = $designation == 'RECEPTIONIST' ? 8 : 7; // Determine colspan based on presence of Action column
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['patients_id']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['patients_firstname'] . ' ' . $row['patients_lastname']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Age']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['patient_type']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['symptom_sickness']) . "</td>";
                        echo "<td>" . htmlspecialchars(date('M d, Y h:i a', strtotime($row['time_of_reg']))) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Admin']) . "</td>";
                        
                        // Add Delete link only for RECEPTIONIST
                        if ($designation == 'RECEPTIONIST') {
                            echo "<td>";
                            echo "<a href='patients.php?action=delete&id=" . $row['patients_id'] . "' class='delete-link' onclick=\"return confirm('WARNING! Deleting Patient ID " . $row['patients_id'] . " will also delete all related Triage records. Are you sure you want to proceed?');\">Delete</a>";
                            echo "</td>";
                        }
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='{$col_span}'>No patient records found.</td></tr>";
                }
                $result->free();
            } else {
                echo "<tr><td colspan='{$col_span}'>Error querying records: " . $conn->error . "</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</body>
</html>