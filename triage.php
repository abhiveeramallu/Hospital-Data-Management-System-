<?php
// triage.php - Patient Triage Module (Nurse Duty)
require_once 'config.php';

// Check if session has not been started yet (Safety measure)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only NURSE can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'NURSE') {
    header("location: staff.php");
    exit;
}

$designation = $_SESSION["designation"];
$triage_message = "";

// Check for a one-time message after a successful redirect (Post/Redirect/Get pattern)
if (isset($_SESSION['triage_message'])) {
    $triage_message = $_SESSION['triage_message'];
    unset($_SESSION['triage_message']); // Clear the message so it only shows once
}

$patients = []; // Array to hold registered patients

// --- HANDLE TRIAGE DELETION ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['triage_id'])) {
    $triage_id_to_delete = intval($_GET['triage_id']);
    
    if ($triage_id_to_delete > 0) {
        // Using 'triage_id' as the likely primary key name
        $sql_delete = "DELETE FROM patients_triage WHERE triage_id = ?"; 
        if ($stmt = $conn->prepare($sql_delete)) {
            $stmt->bind_param("i", $triage_id_to_delete);
            if ($stmt->execute()) {
                $_SESSION['triage_message'] = "Triage record ID {$triage_id_to_delete} deleted successfully!";
            } else {
                $_SESSION['triage_message'] = "Error deleting triage record: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $_SESSION['triage_message'] = "Invalid Triage ID for deletion.";
    }
    header("Location: triage.php"); // Redirect after delete
    exit;
}

// --- Fetch ALL REGISTERED PATIENTS for the dropdown (from Table I) ---
$sql_fetch_patients = "SELECT patients_id, patients_firstname, patients_lastname FROM patients_record ORDER BY patients_id DESC";
if ($result = $conn->query($sql_fetch_patients)) {
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
    $result->free();
}

// --- HANDLE PATIENT TRIAGE FORM SUBMISSION (Table II Insertion) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['record_triage'])) {

    // 1. Collect and sanitize input
    $p_id = intval($_POST['patients_id']); 
    $blood_pressure = trim($_POST['blood_pressure']);
    $heart_beat = (int)$_POST['heart_beat'];
    $sugar_level = trim($_POST['sugar_level']);
    $height = trim($_POST['Height']);
    $weight = trim($_POST['Weight']);
    $comment = trim($_POST['Comment']);
    $fee = floatval($_POST['Fee']); 
    
    $nurse_id = $_SESSION['id']; 
    $time_of_reg = date('Y-m-d H:i:s');
    
    // 2. Prepare the INSERT statement
    $sql = "INSERT INTO patients_triage (patients_id, nurse_id, blood_pressure, heart_beat, sugar_level, Height, Weight, time_of_reg, Comment, Fee) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        // Bind parameters: i i s i s s s s s d (Assuming patients_id and nurse_id are INT, Fee is DECIMAL/DOUBLE)
        $stmt->bind_param("iisssssssd", 
            $p_id, $nurse_id, $blood_pressure, $heart_beat, $sugar_level, $height, $weight, $time_of_reg, $comment, $fee
        );
        
        // 3. Execute
        if ($stmt->execute()) {
            $_SESSION['triage_message'] = "Triage record saved for Patient ID: {$p_id}.";
            header("Location: triage.php"); // Redirect to prevent duplicates on refresh
            exit; 
        } else {
            $triage_message = "Error recording triage: " . $stmt->error;
        }
        $stmt->close();
    } else {
         $triage_message = "Database preparation error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Nurse: Patient Triage</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .triage-form { max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; }
        .form-row { display: flex; gap: 20px; margin-bottom: 15px; }
        .form-group.half { flex: 1; }
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #e6ffe6; border: 1px solid green;}
        .error-alert { color: red; font-weight: bold; margin-bottom: 15px; padding: 10px; background-color: #ffe6e6; border: 1px solid red;}

        /* IMPROVED TABLE STYLES for better visibility */
        .triage-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .triage-table th, .triage-table td { border: 1px solid #333; /* Darker border */ padding: 10px; text-align: left; }
        .triage-table th { background-color: #28a745; /* Green header for Nurse Module */ color: white; }
        .triage-table tr:nth-child(even) { background-color: #f2f2f2; } /* Light gray alternate rows */
        .triage-table tr:hover { background-color: #ddd; }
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
        <h2>Record Patient Triage (Table II)</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php if (!empty($triage_message)) : ?>
            <div class="<?php echo (strpos($triage_message, 'Error') === false ? 'success-alert' : 'error-alert'); ?>">
                <?php echo $triage_message; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($patients)): ?>
            <div class="error-alert">No patients registered yet. Please register a patient first using the Receptionist Module.</div>
        <?php else: ?>
            <div class="triage-form">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <input type="hidden" name="record_triage" value="1">
                    
                    <h3>Select Patient and Record Vitals</h3>
                    
                    <div class="form-group">
                        <label>Select Patient</label>
                        <select name="patients_id" required>
                            <option value="">-- Select Patient --</option>
                            <?php foreach ($patients as $patient) : ?>
                                <option value="<?php echo htmlspecialchars($patient['patients_id']); ?>">
                                    <?php echo htmlspecialchars($patient['patients_firstname'] . ' ' . $patient['patients_lastname'] . ' (ID: ' . $patient['patients_id'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group half"><label>Blood Pressure</label><input type="text" name="blood_pressure" placeholder="e.g., 120/80" required></div>
                        <div class="form-group half"><label>Heart Beat (bpm)</label><input type="number" name="heart_beat" required></div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half"><label>Sugar Level</label><input type="text" name="sugar_level" required></div>
                        <div class="form-group half"><label>Fee Charged (Table II)</label><input type="number" name="Fee" step="0.01" required></div>
                    </div>

                    <div class="form-row">
                        <div class="form-group half"><label>Height</label><input type="text" name="Height" placeholder="e.g., 175cm" required></div>
                        <div class="form-group half"><label>Weight</label><input type="text" name="Weight" placeholder="e.g., 70kg" required></div>
                    </div>
                    
                    <div class="form-group"><label>Nurse Comment (Table II)</label><textarea name="Comment" rows="3" required></textarea></div>

                    <div class="form-group">
                        <input type="submit" value="Record Triage Data">
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
        <hr>

        ## Triage Records (Table II)

        <table class="triage-table">
            <thead>
                <tr>
                    <th>Triage ID</th>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>BP</th>
                    <th>HR</th>
                    <th>Height/Weight</th>
                    <th>Fee</th>
                    <th>Time</th>
                    <th>Comment</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php
            // Query to join Triage (Table II) and Patient (Table I) records
            $sql_triage = "SELECT 
                            t.triage_id, 
                            t.patients_id, 
                            p.patients_firstname, 
                            p.patients_lastname, 
                            t.blood_pressure, 
                            t.heart_beat, 
                            t.Height, 
                            t.Weight,
                            t.Fee,
                            t.time_of_reg,
                            t.Comment
                           FROM patients_triage t
                           JOIN patients_record p ON t.patients_id = p.patients_id
                           ORDER BY t.time_of_reg DESC";
            
            if ($result_triage = $conn->query($sql_triage)) {
                $col_span = 10;
                
                if ($result_triage->num_rows > 0) {
                    while ($row = $result_triage->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['triage_id']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['patients_id']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['patients_firstname'] . ' ' . $row['patients_lastname']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['blood_pressure']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['heart_beat']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Height'] . ' / ' . $row['Weight']) . "</td>";
                        echo "<td>$" . htmlspecialchars(number_format($row['Fee'], 2)) . "</td>";
                        echo "<td>" . htmlspecialchars(date('M d, Y h:i a', strtotime($row['time_of_reg']))) . "</td>";
                        echo "<td>" . htmlspecialchars(substr($row['Comment'], 0, 30)) . (strlen($row['Comment']) > 30 ? '...' : '') . "</td>";

                        // Delete link
                        echo "<td>";
                        echo "<a href='triage.php?action=delete&triage_id=" . $row['triage_id'] . "' class='delete-link' onclick=\"return confirm('Are you sure you want to delete Triage Record ID " . $row['triage_id'] . "?');\">Delete</a>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='{$col_span}'>No triage records found.</td></tr>";
                }
                $result_triage->free();
            } else {
                echo "<tr><td colspan='{$col_span}'>Error querying triage records: " . $conn->error . "</td></tr>";
            }
            ?>
            </tbody>
        </table>

    </div>
</body>
</html>