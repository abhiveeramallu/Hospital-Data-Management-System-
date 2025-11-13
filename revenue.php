<?php
// revenue.php - Displays the total revenue generated from patient bills
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


// Security Check: Only ADMIN or ACCOUNTS staff should access this page
// Assuming 'ADMIN' or 'ACCOUNTS' can view financial reports.
if (!isset($_SESSION["loggedin"]) || ($_SESSION["designation"] !== 'ADMIN' && $_SESSION["designation"] !== 'ACCOUNTS')) {
    header("location: staff.php");
    exit;
}

$total_revenue = 0;
$error_message = null;

if (isset($conn)) {
    // SQL to calculate the sum of all final bill amounts (total_amount)
    // This is the core revenue calculation.
    $sql = "SELECT SUM(total_amount) AS total_revenue FROM patients_bill";

    if ($result = $conn->query($sql)) {
        $row = $result->fetch_assoc();
        $total_revenue = $row['total_revenue'] ?? 0;
    } else {
        $error_message = "Error calculating revenue: " . $conn->error;
    }
} else {
    $error_message = "Database connection failed.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HDMS: Revenue Generated</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .revenue-box {
            background-color: #e6ffe6;
            border: 2px solid #28a745;
            border-radius: 10px;
            padding: 30px;
            margin: 50px auto;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .revenue-box h2 {
            color: #28a745;
            margin-bottom: 20px;
            font-size: 1.5em;
        }
        .revenue-amount {
            font-size: 3.5em;
            font-weight: 700;
            color: #008000;
        }
        .error-message {
            color: red;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <header>
        <h1>HDMS - Revenue Dashboard</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION["email"]); ?>!</span>
            <a href="logout.php">Logout</a> 
        </div>
    </header>

    <div class="container">
        <a href="staff.php">← Back to Dashboard</a>

        <div class="revenue-box">
            <h2>TOTAL CUMULATIVE REVENUE GENERATED</h2>
            <?php if ($error_message): ?>
                <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
            <?php else: ?>
                <div class="revenue-amount">
                    <?php echo 'INR ' . number_format($total_revenue, 2); ?>
                </div>
                <p>This is the sum of all finalized `total_amount` entries in the `patients_bill` table.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>