<?php
// index.php - Staff Login Page

// 1. Include the configuration and start session
require_once "config.php";

// Initialize variables
$username = $password = "";
$username_err = $password_err = $login_err = "";

// Check if the user is already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    // Redirect to the dashboard
    header("location: staff.php");
    exit;
}

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){

    // Validate email (used as username)
    if(empty(trim($_POST["email"]))){
        $username_err = "Please enter email.";
    } else{
        $username = trim($_POST["email"]);
    }

    // Validate password
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
    } else{
        $password = trim($_POST["password"]);
    }

    // Check input errors before querying the database
    if(empty($username_err) && empty($password_err)){
        
        // --- START OF CRITICAL FIX ---
        // SQL query updated to use YOUR table's column names: id, password, and role
        $sql = "SELECT id, email, password, role FROM staff WHERE email = ?";
        // --- END OF CRITICAL FIX ---

        if($stmt = $conn->prepare($sql)){
            $stmt->bind_param("s", $param_username);
            
            // Set parameters
            $param_username = $username;
            
            // Attempt to execute the prepared statement
            if($stmt->execute()){
                $stmt->store_result();
                
                // Check if username exists, if yes then verify password
                if($stmt->num_rows == 1){

                    // --- START OF CRITICAL FIX ---
                    // Bind the results to local variables. password maps to $hashed_password, role maps to $designation.
                    $stmt->bind_result($id, $email, $hashed_password, $designation);
                    // --- END OF CRITICAL FIX ---
                    
                    if($stmt->fetch()){
                        
                        // Verify the password using the secure hash
                        if(password_verify($password, $hashed_password)){
                            // Password is correct, start a new session
                            session_start();
                            
                            // Store data in session variables
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["email"] = $email;
                            $_SESSION["designation"] = $designation; // Role is stored as designation
                            
                            // Redirect user to staff dashboard page
                            header("location: staff.php");
                        } else{
                            // Password is not valid, display a generic error message
                            $login_err = "Invalid email or password.";
                        }
                    }
                } else{
                    // Username doesn't exist, display a generic error message
                    $login_err = "Invalid email or password.";
                }
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            $stmt->close();
        }
    }
    
    // Close connection
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HDMS Staff Login</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="hdms-login-container">
        <div class="hdms-login-card">
            <div class="hdms-login-header">
                <div class="hdms-logo">
                    <i class="fas fa-user-md"></i>
                </div>
                <h1 class="text-primary">HDMS</h1>
                <p class="text-muted">Hospital Data Management System</p>
                <p class="text-muted">Please enter your credentials to access the system</p>
            </div>

            <?php 
            if(!empty($login_err)){
                echo '<div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>'. $login_err .'
                      </div>';
            }        
            ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group mb-3">
                    <label class="form-label" for="email">
                        <i class="fas fa-envelope me-2"></i>Email (Username)
                    </label>
                    <input type="email" 
                           id="email"
                           name="email" 
                           class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                           value="<?php echo $username; ?>" 
                           placeholder="Enter your email address"
                           required>
                    <?php if(!empty($username_err)): ?>
                        <div class="invalid-feedback">
                            <?php echo $username_err; ?>
                        </div>
                    <?php endif; ?>
                </div>    
                
                <div class="form-group mb-4">
                    <label class="form-label" for="password">
                        <i class="fas fa-lock me-2"></i>Password
                    </label>
                    <input type="password" 
                           id="password"
                           name="password" 
                           class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                           placeholder="Enter your password"
                           required>
                    <?php if(!empty($password_err)): ?>
                        <div class="invalid-feedback">
                            <?php echo $password_err; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i>Login to HDMS
                    </button>
                </div>
            </form>
            
            <div class="text-center mt-4">
                <small class="text-muted">
                    <i class="fas fa-shield-alt me-1"></i>
                    Secure Hospital Management System
                </small>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>