<?php
// reporting.php - Hospital Statistics and Reports Module
require_once 'config.php';

// Security check: Only ADMINISTRATOR can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'ADMINISTRATOR') {
    header("location: index.php");
    exit;
}

$designation = $_SESSION["designation"];
$stats = [
    'total_staff' => 0,
    'total_patients' => 0,
    'total_bills' => 0
];

// --- Fetch Statistics ---
try {
    // 1. Total Staff
    $result = $conn->query("SELECT COUNT(id) AS total FROM staff");
    $stats['total_staff'] = $result->fetch_assoc()['total'];
    
    // 2. Total Patients Registered (Table I)
    $result = $conn->query("SELECT COUNT(patients_id) AS total FROM patients_record");
    $stats['total_patients'] = $result->fetch_assoc()['total'];

    // 3. Total Bills Generated (Table VI) - Sum of the 'Bill' field
    $result = $conn->query("SELECT SUM(Bill) AS total FROM patients_bill");
    // Ensure the result is a number, not null if the table is empty
    $total_bills = $result->fetch_assoc()['total'];
    $stats['total_bills'] = $total_bills ?? 0;

} catch (mysqli_sql_exception $e) {
    echo "Database Error: Could not fetch statistics. Make sure all tables are populated.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin: Hospital Reports</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* 3 equal columns */
            gap: 20px;
            margin-top: 30px;
        }
        .stat-card {
            background: #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 2px 2px 5px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            margin-top: 0;
            color: #333;
        }
        .stat-card .value {
            font-size: 2.5em;
            font-weight: bold;
            color: #007bff;
        }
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
        <h2>Hospital Statistics & Reports</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <div class="stats-grid">
            
            <div class="stat-card">
                <h3>Total Staff</h3>
                <div class="value"><?php echo $stats['total_staff']; ?></div>
            </div>

            <div class="stat-card">
                <h3>Total Patients Registered (Table I)</h3>
                <div class="value"><?php echo $stats['total_patients']; ?></div>
            </div>

            

            </div>

    </div>
</body>
</html>