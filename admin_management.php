<?php
// admin_management.php - Staff Creation and Management Module
require_once 'config.php';

// Security check: Only ADMINISTRATOR can access this page
if (!isset($_SESSION["loggedin"]) || $_SESSION["designation"] !== 'ADMINISTRATOR') {
    header("location: index.php");
    exit;
}

$designation = $_SESSION["designation"];
$staff_id_err = $email_err = $password_err = "";
$success_message = "";

// --- 1. HANDLE NEW STAFF REGISTRATION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_staff'])) {
    
    // a. Validate and prepare inputs
    $input_email = trim($_POST["email"]);
    $input_password = trim($_POST["password"]);
    $input_role = trim($_POST["role"]);
    $input_username = trim($_POST["username"]);

    // Basic server-side validation for email
    if (empty($input_email)) {
        $email_err = "Please enter an email.";
    } elseif (!filter_var($input_email, FILTER_VALIDATE_EMAIL)) {
         $email_err = "Invalid email format.";
    }

    // Validation for password
    if (empty($input_password) || strlen($input_password) < 6) {
        $password_err = "Password must be at least 6 characters.";
    }

    if (empty($email_err) && empty($password_err)) {
        
        // b. Hash the password before insertion
        $hashed_password = password_hash($input_password, PASSWORD_DEFAULT);
        
        // c. Prepare the INSERT statement
        // The query uses your table's column names: id, username, password, email, role
        $sql = "INSERT INTO staff (username, password, email, role) VALUES (?, ?, ?, ?)";
        
        if ($stmt = $conn->prepare($sql)) {
            // Bind parameters to the prepared statement
            $stmt->bind_param("ssss", $param_username, $param_password, $param_email, $param_role);
            
            // Set parameter values
            $param_username = $input_username;
            $param_password = $hashed_password;
            $param_email = $input_email;
            $param_role = $input_role;
            
            // d. Execute
            if ($stmt->execute()) {
                $success_message = "New staff member ({$input_email}) registered successfully as a {$input_role}.";
            } else {
                // Check for duplicate entry error (e.g., duplicate email)
                if ($conn->errno == 1062) {
                     $email_err = "This email is already registered.";
                } else {
                     echo "Error: " . $stmt->error;
                }
            }
            $stmt->close();
        }
    }
}

// --- 2. HANDLE STAFF DELETION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_staff'])) {
    $staff_id_to_delete = $_POST['staff_id_to_delete'];
    
    // Prevent accidental deletion of the currently logged-in admin
    if ($staff_id_to_delete != $_SESSION['id']) {
        $sql = "DELETE FROM staff WHERE id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $staff_id_to_delete);
            if ($stmt->execute()) {
                $success_message = "Staff member (ID: {$staff_id_to_delete}) deleted successfully.";
            } else {
                echo "Error deleting record: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $success_message = "ERROR: Cannot delete the currently logged-in administrator!";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin: Staff Management</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Basic styling for this module to make it readable */
        .staff-form, .staff-list { margin-bottom: 30px; padding: 20px; border: 1px solid #ccc; border-radius: 5px; }
        .staff-list table { width: 100%; border-collapse: collapse; }
        .staff-list th, .staff-list td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .error-alert { color: red; }
        .success-alert { color: green; font-weight: bold; margin-bottom: 15px; }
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
        <h2>Admin Management: Staff & User Creation</h2>
        <a href="staff.php">← Back to Dashboard</a>

        <?php if (!empty($success_message)) : ?>
            <div class="success-alert"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <div class="staff-form">
            <h3>Register New Staff Member</h3>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="register_staff" value="1">
                <div class="form-group">
                    <label>Full Name/Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Email (Login)</label>
                    <input type="email" name="email" required>
                    <span class="error-alert"><?php echo $email_err; ?></span>
                </div>
                <div class="form-group">
                    <label>Temporary Password</label>
                    <input type="password" name="password" required>
                    <span class="error-alert"><?php echo $password_err; ?></span>
                </div>
                <div class="form-group">
                    <label>Role/Designation</label>
                    <select name="role" required>
                        <option value="DOCTOR">Doctor</option>
                        <option value="NURSE">Nurse</option>
                        <option value="RECEPTIONIST">Receptionist</option>
                        <option value="LAB-TECH">Lab Technologist</option>
                        <option value="PHARMARCY">Pharmacy</option>
                        <option value="ACCOUNTS">Accounts</option>
                    </select>
                </div>
                <div class="form-group">
                    <input type="submit" value="Register Staff">
                </div>
            </form>
        </div>

        <div class="staff-list">
            <h3>Existing Staff List</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch all staff members
                    $sql = "SELECT id, username, email, role FROM staff ORDER BY id DESC";
                    if ($result = $conn->query($sql)) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['role']) . "</td>";
                            echo "<td>";
                            // Only allow deletion of other users
                            if ($row['id'] != $_SESSION['id']) {
                                echo "<form method='post' style='display:inline;' onsubmit='return confirm(\"Are you sure you want to delete this staff member?\");'>";
                                echo "<input type='hidden' name='staff_id_to_delete' value='" . $row['id'] . "'>";
                                echo "<input type='submit' name='delete_staff' value='Delete' class='delete-btn'>";
                                echo "</form>";
                            } else {
                                echo "ADMIN";
                            }
                            echo "</td>";
                            echo "</tr>";
                        }
                        $result->free();
                    } else {
                        echo "<tr><td colspan='5'>Error loading staff records.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>