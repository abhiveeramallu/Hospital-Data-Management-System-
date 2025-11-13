<?php
// record_results.php - Lab Scientist records test results (Updates Table III)
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only LAB-TECH can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'LAB-TECH') {
    header("location: staff.php");
    exit;
}

$lab_scientist_id = $_SESSION['id'];
$message = "";
$pending_tests = []; 

// Check for a one-time message after a successful redirect
if (isset($_SESSION['results_message'])) {
    $message = $_SESSION['results_message'];
    unset($_SESSION['results_message']); 
}

// --- HANDLE RESULTS SUBMISSION (UPDATE Table III) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['record_result'])) {
    
    // 1. Collect and sanitize input
    $test_id = intval($_POST['test_id']); 
    $test_result = trim($_POST['Test_Result']); // Maps to 'test_result' column
    $comment = trim($_POST['Comment']);         // Maps to 'comment' column
    $return_date = date('Y-m-d H:i:s'); // Time of result completion

    // 2. Prepare the UPDATE statement for patient_test (Table III)
    $sql = "UPDATE patient_test SET 
                test_result = ?, 
                comment = ?, 
                lab_scientist_id = ?, 
                return_date = ? 
            WHERE test_id = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        // Bind parameters: s s i s i (VARCHAR, VARCHAR, INT, DATETIME, INT)
        $stmt->bind_param("ssisi", 
            $test_result,      
            $comment,          
            $lab_scientist_id, 
            $return_date,
            $test_id
        );
        
        // 3. Execute
        if ($stmt->execute()) {
            $_SESSION['results_message'] = "Test results recorded and finalized for Test ID: {$test_id}.";
            header("Location: record_results.php"); 
            exit; 
        } else {
            $message = "Error recording results: " . $stmt->error;
        }
        $stmt->close();
    } else {
         $message = "Database preparation error: " . $conn->error;
    }
}

// --- FETCH PENDING TESTS ---
// Select all records from patient_test where test_result is NULL (pending)
$sql_pending = "
    SELECT 
        t.test_id, t.test_description, t.date_time, t.fee,
        p.patients_firstname, p.patients_lastname, p.patients_id
    FROM patient_test t
    JOIN patients_record p ON t.patients_id = p.patients_id
    WHERE t.test_result IS NULL
    ORDER BY t.date_time ASC
";

if ($result = $conn->query($sql_pending)) {
    while ($row = $result->fetch_assoc()) {
        $pending_tests[] = $row;
    }
    $result->free();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lab Scientist: Record Results</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .result-form { max-width: 800px; margin: 20px auto; padding: 20px; border: 1px solid #ffc107; border-radius: 5px; background-color: #fff8e1; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { border: 1px solid #333; padding: 8px; text-align: left; }
        .data-table th { background-color: #ffc107; color: #333; }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - LAB SCIENTIST Module</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION["designation"]); ?> <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <h2>Record Test Results (Table III Update)</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php if (!empty($message)) : ?>
            <div class="<?php echo (strpos($message, 'Error') === false ? 'success-alert' : 'error-alert'); ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <h3>Pending Test Orders</h3>
        <?php if (empty($pending_tests)): ?>
            <p>No tests are currently pending results.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Test ID</th>
                        <th>Patient Name</th>
                        <th>Test Ordered</th>
                        <th>Order Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_tests as $test): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($test['test_id']); ?></td>
                        <td><?php echo htmlspecialchars($test['patients_firstname'] . ' ' . $test['patients_lastname']); ?></td>
                        <td><?php echo htmlspecialchars($test['test_description']); ?></td>
                        <td><?php echo htmlspecialchars($test['date_time']); ?></td>
                        <td>
                            <button onclick="document.getElementById('form-<?php echo $test['test_id']; ?>').style.display='block'">
                                Record Results
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <hr>
            
            <?php foreach ($pending_tests as $test): ?>
            <div id="form-<?php echo $test['test_id']; ?>" class="result-form" style="display:none;">
                <h4>Record Results for Test ID: <?php echo $test['test_id'] . ' (' . $test['test_description'] . ')'; ?></h4>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <input type="hidden" name="record_result" value="1">
                    <input type="hidden" name="test_id" value="<?php echo $test['test_id']; ?>">
                    
                    <div class="form-group">
                        <label>Test Result (Saved to 'test_result')</label>
                        <textarea name="Test_Result" rows="5" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Lab Comment (Saved to 'comment')</label>
                        <textarea name="Comment" rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <input type="submit" value="Finalize & Save Lab Results">
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>