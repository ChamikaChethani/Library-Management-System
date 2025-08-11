<?php
session_start();
require_once 'includes/db_connection.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (!empty($email) && !empty($password)) {
        $stmt = $conn->prepare("SELECT user_id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Simple password check (not hashed as requested)
            if ($password === $user['password']) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                if ($user['role'] == 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: member/dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid email or password";
            }
        } else {
            $error = "Invalid email or password";
        }
        $stmt->close();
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
    <title>Login - Library Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/components.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-header">
                <span class="auth-logo">📚</span>
                <h2 class="auth-title">Welcome Back</h2>
                <p class="auth-subtitle">Access your library dashboard</p>
            </div>

            <div class="auth-form">
                <?php if ($error): ?>
                    <div class="auth-alert auth-alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="auth-form-group">
                        <label for="email" class="auth-form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="auth-form-control" required 
                               placeholder="Enter your email"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="auth-form-group">
                        <label for="password" class="auth-form-label">Password</label>
                        <input type="password" id="password" name="password" class="auth-form-control" required
                               placeholder="Enter your password">
                    </div>

                    <button type="submit" class="auth-btn auth-btn-gold">
                        Sign In
                    </button>
                </form>

                <div class="auth-links">
                    <p>Don't have an account? <a href="register.php" class="auth-link">Register here</a></p>
                    <p><a href="index.php" class="auth-link">← Back to Home</a></p>
                </div>

                <div class="auth-demo">
                    <h4>Demo Accounts</h4>
                    <div class="auth-demo-account">
                        <span class="auth-demo-label">Admin:</span>
                        <span class="auth-demo-credentials">admin@library.com / admin123</span>
                    </div>
                    <div class="auth-demo-account">
                        <span class="auth-demo-label">Member:</span>
                        <span class="auth-demo-credentials">member@library.com / member123</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>