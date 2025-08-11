<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

$message = '';
$error = '';

// Handle member role changes
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'change_role') {
        $user_id = (int)$_POST['user_id'];
        $new_role = $_POST['role'];
        
        if (in_array($new_role, ['admin', 'member'])) {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_role, $user_id);
            
            if ($stmt->execute()) {
                $message = "User role updated successfully!";
            } else {
                $error = "Error updating user role.";
            }
        }
    }
}

// Handle member deletion
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Check if user has active transactions
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = ? AND status = 'borrowed'");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        $error = "Cannot delete member with active borrowings.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role = 'member'");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $message = "Member deleted successfully!";
        } else {
            $error = "Error deleting member.";
        }
    }
}

// Get members
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';

$query = "SELECT u.*, COUNT(t.transaction_id) as total_borrowed 
          FROM users u 
          LEFT JOIN transactions t ON u.user_id = t.user_id 
          WHERE 1=1";
$params = [];
$types = "";

if ($search) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term]);
    $types .= "ss";
}

if ($role_filter) {
    $query .= " AND u.role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

$query .= " GROUP BY u.user_id ORDER BY u.join_date DESC";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$members = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Members - Library Management System</title>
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
                <h3>Admin Panel</h3>
                <p><?php echo htmlspecialchars($_SESSION['name']); ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="books.php">📚 Manage Books</a>
                <a href="members.php" class="active">👥 Manage Members</a>
                <a href="transactions.php">📝 Transactions</a>
                <a href="reports.php">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Manage Members</h2>
                <p>View and manage library members and their activities</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-container">
                    <form method="GET" action="" class="search-bar">
                        <input type="text" name="search" class="search-input" placeholder="Search members by name or email..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <select name="role" class="form-control" style="width: auto;">
                            <option value="">All Roles</option>
                            <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admins</option>
                            <option value="member" <?php echo $role_filter == 'member' ? 'selected' : ''; ?>>Members</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="members.php" class="btn btn-secondary">Clear</a>
                    </form>
                </div>
            </div>

            <!-- Members List -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Library Members</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Join Date</th>
                                <th>Total Borrowed</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($member = $members->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($member['name']); ?></td>
                                <td><?php echo htmlspecialchars($member['email']); ?></td>
                                <td>
                                    <span class="badge <?php echo $member['role'] == 'admin' ? 'badge-primary' : 'badge-secondary'; ?>">
                                        <?php echo ucfirst($member['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($member['join_date']); ?></td>
                                <td><?php echo $member['total_borrowed']; ?></td>
                                <td>
                                    <!-- Role Change Form -->
                                    <form method="POST" action="" style="display: inline-block; margin-right: 0.5rem;">
                                        <input type="hidden" name="action" value="change_role">
                                        <input type="hidden" name="user_id" value="<?php echo $member['user_id']; ?>">
                                        <select name="role" class="form-control" style="width: auto; display: inline-block; margin-right: 0.25rem;" onchange="this.form.submit()">
                                            <option value="member" <?php echo $member['role'] == 'member' ? 'selected' : ''; ?>>Member</option>
                                            <option value="admin" <?php echo $member['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </form>
                                    
                                    <?php if ($member['role'] == 'member'): ?>
                                        <a href="members.php?delete=<?php echo $member['user_id']; ?>" 
                                           class="btn btn-danger" style="padding: 0.25rem 0.5rem;" 
                                           onclick="return confirm('Are you sure you want to delete this member?')">Delete</a>
                                    <?php endif; ?>
                                    
                                    <a href="member_history.php?id=<?php echo $member['user_id']; ?>" 
                                       class="btn btn-primary" style="padding: 0.25rem 0.5rem;">History</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <style>
        .badge-primary {
            background: var(--navy-blue);
            color: var(--white);
        }
        
        .badge-secondary {
            background: var(--gray-medium);
            color: var(--white);
        }
    </style>
</body>
</html>