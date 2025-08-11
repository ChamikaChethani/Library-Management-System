<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireLogin();

if (!isMember()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (!empty($name) && !empty($email)) {
        // Check if email is already used by another user
        $email_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $email_check->bind_param("si", $email, $user_id);
        $email_check->execute();
        
        if ($email_check->get_result()->num_rows == 0) {
            // Update basic info
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE user_id = ?");
            $stmt->bind_param("ssssi", $name, $email, $phone, $address, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                
                // Handle password change if requested
                if (!empty($new_password)) {
                    if ($new_password === $confirm_password) {
                        // Get current password from database for verification
                        $pass_check = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
                        $pass_check->bind_param("i", $user_id);
                        $pass_check->execute();
                        $current_db_password = $pass_check->get_result()->fetch_assoc()['password'];
                        
                        if ($current_password === $current_db_password) {
                            // Update password
                            $pass_update = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                            $pass_update->bind_param("si", $new_password, $user_id);
                            
                            if ($pass_update->execute()) {
                                $message = "Profile and password updated successfully!";
                            } else {
                                $message = "Profile updated, but password change failed.";
                            }
                        } else {
                            $error = "Current password is incorrect.";
                        }
                    } else {
                        $error = "New passwords do not match.";
                    }
                } else {
                    $message = "Profile updated successfully!";
                }
            } else {
                $error = "Error updating profile. Please try again.";
            }
        } else {
            $error = "Email address is already in use by another account.";
        }
    } else {
        $error = "Name and email are required fields.";
    }
}

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get user activity statistics
$activity_stats = $conn->prepare("
    SELECT 
        COUNT(*) as total_transactions,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as current_borrowed,
        SUM(CASE WHEN status = 'returned' AND actual_return_date > return_date THEN 1 ELSE 0 END) as late_returns
    FROM transactions 
    WHERE user_id = ?
");
$activity_stats->bind_param("i", $user_id);
$activity_stats->execute();
$stats = $activity_stats->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Library Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="../index.php" class="logo">📚 LibraryMS</a>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
                <a href="../logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>Member Panel</h3>
                <p><?php echo htmlspecialchars($_SESSION['name']); ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="browse_books.php">🔍 Browse Books</a>
                <a href="my_books.php">📚 My Books</a>
                <a href="history.php">📋 Borrowing History</a>
                <a href="profile.php" class="active">👤 My Profile</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">My Profile</h2>
                <p>Manage your account information and view your library activity</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                <!-- Profile Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">👤 Account Information</h3>
                    </div>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" required 
                                   value="<?php echo htmlspecialchars($user['name']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" required 
                                   value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                   placeholder="+1-555-0123">
                        </div>

                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" class="form-control" rows="3" 
                                      placeholder="Your address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>

                        <hr style="margin: 2rem 0;">

                        <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">🔒 Change Password</h4>
                        <p style="color: var(--gray-medium); margin-bottom: 1rem; font-size: 0.9rem;">
                            Leave password fields empty if you don't want to change your password.
                        </p>

                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-gold btn-large">
                            Update Profile
                        </button>
                    </form>
                </div>

                <!-- Profile Info Sidebar -->
                <div>
                    <!-- Account Stats -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📊 Account Statistics</h3>
                        </div>
                        <div class="profile-stats">
                            <div class="profile-stat-item">
                                <div class="stat-icon">📚</div>
                                <div class="stat-info">
                                    <div class="stat-value"><?php echo $stats['total_transactions'] ?: 0; ?></div>
                                    <div class="stat-description">Total Books Borrowed</div>
                                </div>
                            </div>
                            <div class="profile-stat-item">
                                <div class="stat-icon">📖</div>
                                <div class="stat-info">
                                    <div class="stat-value"><?php echo $stats['current_borrowed'] ?: 0; ?></div>
                                    <div class="stat-description">Currently Borrowed</div>
                                </div>
                            </div>
                            <div class="profile-stat-item">
                                <div class="stat-icon">⏰</div>
                                <div class="stat-info">
                                    <div class="stat-value"><?php echo $stats['late_returns'] ?: 0; ?></div>
                                    <div class="stat-description">Late Returns</div>
                                </div>
                            </div>
                            <div class="profile-stat-item">
                                <div class="stat-icon">📅</div>
                                <div class="stat-info">
                                    <div class="stat-value"><?php echo formatDate($user['join_date']); ?></div>
                                    <div class="stat-description">Member Since</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Account Status -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">✅ Account Status</h3>
                        </div>
                        <div class="account-status">
                            <div class="status-item">
                                <span class="status-badge active">✅ Active Member</span>
                            </div>
                            <div class="status-item">
                                <span class="status-badge good">📧 Email Verified</span>
                            </div>
                            <?php if ($stats['current_borrowed'] > 0): ?>
                                <div class="status-item">
                                    <span class="status-badge warning">📚 Has Borrowed Books</span>
                                </div>
                            <?php endif; ?>
                            <?php if ($stats['late_returns'] == 0): ?>
                                <div class="status-item">
                                    <span class="status-badge good">⭐ No Late Returns</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">🚀 Quick Actions</h3>
                        </div>
                        <div class="quick-actions">
                            <a href="browse_books.php" class="quick-action-btn">
                                <span class="action-icon">🔍</span>
                                Browse Books
                            </a>
                            <a href="my_books.php" class="quick-action-btn">
                                <span class="action-icon">📚</span>
                                My Books
                            </a>
                            <a href="history.php" class="quick-action-btn">
                                <span class="action-icon">📋</span>
                                View History
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .profile-stats {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .profile-stat-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--gray-light);
            border-radius: 8px;
        }

        .stat-icon {
            font-size: 1.5rem;
            width: 40px;
            text-align: center;
        }

        .stat-value {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--navy-blue);
        }

        .stat-description {
            font-size: 0.875rem;
            color: var(--gray-medium);
        }

        .account-status {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .status-item {
            display: flex;
            align-items: center;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .status-badge.active {
            background: var(--success);
            color: var(--white);
        }

        .status-badge.good {
            background: var(--light-blue);
            color: var(--navy-blue);
        }

        .status-badge.warning {
            background: var(--warning);
            color: #333;
        }

        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .quick-action-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: var(--gray-light);
            color: var(--navy-blue);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .quick-action-btn:hover {
            background: var(--light-blue);
            transform: translateX(5px);
        }

        .action-icon {
            font-size: 1.2rem;
        }

        @media (max-width: 768px) {
            main > div {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</body>
</html>