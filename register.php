<?php
session_start();
require_once 'includes/db_connection.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (!empty($name) && !empty($email) && !empty($password)) {
        if ($password === $confirm_password) {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 0) {
                // Insert new user (as member by default)
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, join_date) VALUES (?, ?, ?, 'member', NOW())");
                $stmt->bind_param("sss", $name, $email, $password);
                
                if ($stmt->execute()) {
                    $success = "Registration successful! You can now login.";
                } else {
                    $error = "Registration failed. Please try again.";
                }
            } else {
                $error = "Email already exists. Please use a different email.";
            }
            $stmt->close();
        } else {
            $error = "Passwords do not match";
        }
    } else {
        $error = "Please fill in all fields";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Library Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/components.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-header">
                <span class="auth-logo">📚</span>
                <h2 class="auth-title">Join Our Library</h2>
                <p class="auth-subtitle">Create your account to get started</p>
            </div>

            <div class="auth-form">
                <?php if ($error): ?>
                    <div class="auth-alert auth-alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="auth-alert auth-alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="auth-form-group">
                        <label for="name" class="auth-form-label">Full Name</label>
                        <input type="text" id="name" name="name" class="auth-form-control" required 
                               placeholder="Enter your full name"
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>

                    <div class="auth-form-group">
                        <label for="email" class="auth-form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="auth-form-control" required 
                               placeholder="Enter your email"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="auth-form-group">
                        <label for="password" class="auth-form-label">Password</label>
                        <input type="password" id="password" name="password" class="auth-form-control" required
                               placeholder="Create a password">
                    </div>

                    <div class="auth-form-group">
                        <label for="confirm_password" class="auth-form-label">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="auth-form-control" required
                               placeholder="Confirm your password">
                    </div>

                    <button type="submit" class="auth-btn auth-btn-gold">
                        Create Account
                    </button>
                </form>

                <div class="auth-links">
                    <p>Already have an account? <a href="login.php" class="auth-link">Login here</a></p>
                    <p><a href="index.php" class="auth-link">← Back to Home</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>