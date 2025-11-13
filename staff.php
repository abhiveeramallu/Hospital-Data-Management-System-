<?php
// staff.php - Role-Based Dashboard (Final Operational Links)
require_once 'config.php';

// Check if session has not been started yet
if (session_status() == PHP_SESSION_NONE) { // CORRECTED CONSTANT
    session_start();
}

// Security check: If the user is not logged in, redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: index.php");
    exit;
}

// Define $designation from the session variable
$designation = $_SESSION["designation"];

// Create the welcome message using the role and email
$welcome_message = "Welcome, " . htmlspecialchars($designation) . " " . htmlspecialchars($_SESSION["email"]) . "!"; 

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($designation); ?> Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .module-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 20px;
            margin-top: 20px;
        }
        .module-links a {
            display: block;
            padding: 20px;
            text-align: center;
            font-size: 1.1em;
            font-weight: bold;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            background-color: #007bff; 
            transition: background-color 0.3s;
        }
        .module-links a:hover {
            opacity: 0.9;
        }
        /* Color mapping for visual consistency */
        .receptionist-link { background-color: #007bff; } 
        .nurse-link { background-color: #28a745; }      
        .doctor-link { background-color: #dc3545; }     
        .lab-tech-link { background-color: #ffc107; color: #333;} /* Yellow/Amber for Lab */
        .admin-link { background-color: #5a5a5a; }      
    </style>
</head>
<body>
    <header>
        <h1>HDMS - <?php echo htmlspecialchars($designation); ?> Module</h1>
        <div class="user-info">
            <span><?php echo $welcome_message; ?></span>
            <a href="logout.php">Logout</a> </div>
    </header>

    <div class="container">
        <h2>Your Assigned Duties</h2>

        <nav class="module-links">
            <?php
            // --- ADMINISTRATOR MODULE ---
            if ($designation === 'ADMINISTRATOR') {
                echo '<a href="admin_management.php" class="admin-link">Manage Staff & Users</a>'; 
                echo '<a href="reporting.php" class="admin-link">Hospital Statistics & Reports</a>';
            }

            // --- DOCTOR MODULE (New: Order Test & View Final Data) ---
            if ($designation === 'DOCTOR') {
                // 1. Initial diagnosis and ordering the lab test
                echo '<a href="order_test.php" class="doctor-link">Initial Diagnosis & Order Patient Test (Table III)</a>'; 
                
                // 2. Reviewing results, prescribing, and finalizing
                echo '<a href="final_review.php" class="doctor-link">Review Lab Results</a>';
            }
            // --- RECEPTIONIST MODULE ---
            if ($designation === 'RECEPTIONIST') {
                echo '<a href="patients.php" class="receptionist-link">Patient Registration (Table I)</a>'; 
            }

            // --- NURSE MODULE ---
            if ($designation === 'NURSE') {
                echo '<a href="triage.php" class="nurse-link">Record Patient Triage (Table II)</a>'; 
            }

            // --- LAB TECHNOLOGIST MODULE (New: Record Results) ---
            if ($designation === 'LAB-TECH') {
                // Lab-Techs record the results (Completes/Updates Table III record with results)
                echo '<a href="record_results.php" class="lab-tech-link">Record Test Results (Update Table III)</a>';
               
            }
            if ($designation === 'PHARMARCY') { 
                // Links to the list of prescriptions awaiting dispensing

            echo '<a href="pharmacy_dispence_list.php" class="pharmacy-link">View Prescriptions to Dispense</a>';            }
            
            // --- ACCOUNTS / PHARMACY MODULE ---
            if ($designation == 'ACCOUNTS') {
                echo '<a href="billing.php" class="admin-link">Generate/View Patient Bills (Table VI)</a>';
                
            }
            ?>
        </nav>
    </div>
</body>
</html>