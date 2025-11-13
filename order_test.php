<?php
// order_test.php - Doctor orders a test (Initiates Table III record)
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
$patients_awaiting_test_order = []; 
$pending_orders = []; // New array to hold pending tests

// Check for a one-time message after a successful redirect
if (isset($_SESSION['order_message'])) {
    $message = $_SESSION['order_message'];
    unset($_SESSION['order_message']); 
}

// --- HANDLE TEST ORDER FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['order_test'])) {

    // 1. Collect and sanitize input
    $p_id = intval($_POST['patients_id']); 
    $test_ordered = trim($_POST['Test_Ordered']); 
    $fee = floatval($_POST['Fee']); 
    
    // Auto-fill fields
    $doctor_id = $_SESSION['id']; 
    $date_time = date('Y-m-d H:i:s');
    
    // 2. Prepare the INSERT statement for patient_test (Table III)
    // IMPORTANT: Assuming 'lab_scientist_id', 'return_date', 'test_result', and 'comment'
    // are now set to allow NULL in your database structure.
    $sql = "INSERT INTO patient_test (patients_id, doctor_id, test_name, test_description, fee, date_time) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        // Bind parameters: i i s s d s 
        $stmt->bind_param("iissds", 
            $p_id, 
            $doctor_id, 
            $test_ordered,      
            $test_ordered,      
            $fee,
            $date_time
        );
        
        // 3. Execute
        if ($stmt->execute()) {
            $_SESSION['order_message'] = "Test ordered successfully for Patient ID: {$p_id}. Awaiting Lab Results.";
            header("Location: order_test.php"); 
            exit; 
        } else {
            $message = "Error ordering test: " . $stmt->error;
        }
        $stmt->close();
    } else {
         $message = "Database preparation error: " . $conn->error;
    }
}

// --- FETCH PATIENTS AWAITING INITIAL TEST ORDER (For the dropdown) ---
$sql_patients = "
    SELECT 
        p.patients_id, p.patients_firstname, p.patients_lastname, p.symptom_sickness, t.time_of_reg
    FROM patients_record p
    JOIN patients_triage t ON p.patients_id = t.patients_id
    LEFT JOIN patient_test d ON p.patients_id = d.patients_id 
    WHERE d.test_result IS NULL
    ORDER BY t.time_of_reg ASC
";

if ($result = $conn->query($sql_patients)) {
    while ($row = $result->fetch_assoc()) {
        $patients_awaiting_test_order[] = $row;
    }
    $result->free();
}

// --- FETCH PENDING TEST ORDERS (For the list below the form) ---
$sql_pending_orders = "
    SELECT 
        p.patients_firstname, p.patients_lastname, p.symptom_sickness,
        t.test_id, t.test_name, t.date_time
    FROM patient_test t
    JOIN patients_record p ON t.patients_id = p.patients_id
    WHERE t.test_result IS NULL
    ORDER BY t.date_time DESC
";

if ($result = $conn->query($sql_pending_orders)) {
    while ($row = $result->fetch_assoc()) {
        $pending_orders[] = $row;
    }
    $result->free();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor: Order Test</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .test-form { max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { border: 1px solid #333; padding: 8px; text-align: left; }
        .data-table th { background-color: #dc3545; color: white; }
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
        <h2>Order Test for Patient</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php if (!empty($message)) : ?>
            <div class="<?php echo (strpos($message, 'Error') === false ? 'success-alert' : 'error-alert'); ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="test-form">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="order_test" value="1">
                
                <h3>Patient Selection</h3>
                
                <div class="form-group">
                    <label>Select Patient (Awaiting Test Order)</label>
                    <select name="patients_id" required>
                        <option value="">-- Select Patient --</option>
                        <?php foreach ($patients_awaiting_test_order as $patient) : ?>
                            <option value="<?php echo htmlspecialchars($patient['patients_id']); ?>">
                                <?php echo htmlspecialchars($patient['patients_firstname'] . ' ' . $patient['patients_lastname'] . ' (Complaint: ' . $patient['symptom_sickness'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <hr>
                
                <h3>Test Order Details (Table III)</h3>

                <div class="form-group">
                    <label>Test Ordered (Saved to 'test_name' AND 'test_description')</label>
                    <input type="text" name="Test_Ordered" required>
                </div>

                <div class="form-group">
                    <label>Fee Charged for Test (Saved to 'fee')</label>
                    <input type="number" name="Fee" step="0.01" required>
                </div>

                <div class="form-group">
                    <input type="submit" value="Order Test & Send to Lab">
                </div>
            </form>
        </div>

        <hr>
        <h3>Tests Pending Lab Results</h3>
        <?php if (empty($pending_orders)): ?>
            <p>No tests are currently pending lab results from the Lab Scientist.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Patient Name</th>
                        <th>Complaint</th>
                        <th>Test Ordered</th>
                        <th>Order Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_orders as $order): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['test_id']); ?></td>
                        <td><?php echo htmlspecialchars($order['patients_firstname'] . ' ' . $order['patients_lastname']); ?></td>
                        <td><?php echo htmlspecialchars($order['symptom_sickness']); ?></td>
                        <td><?php echo htmlspecialchars($order['test_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['date_time']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>