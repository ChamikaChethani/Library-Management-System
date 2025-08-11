<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/landing.css">
    <link rel="stylesheet" href="css/components.css">
</head>
<body>
    <div class="landing-page">
        <nav class="landing-navbar">
            <div class="landing-nav-container">
                <a href="index.php" class="landing-logo">📚 LibraryMS</a>
                <div class="landing-nav-links">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                            <a href="admin/dashboard.php" class="landing-nav-btn landing-nav-btn-primary">Admin Dashboard</a>
                        <?php else: ?>
                            <a href="member/dashboard.php" class="landing-nav-btn landing-nav-btn-primary">Member Dashboard</a>
                        <?php endif; ?>
                        <a href="logout.php" class="landing-nav-btn landing-nav-btn-secondary">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="landing-nav-btn landing-nav-btn-primary">Login</a>
                        <a href="register.php" class="landing-nav-btn landing-nav-btn-secondary">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

        <div class="landing-hero">
            <div class="landing-hero-content">
                <h1>Welcome to LibraryMS</h1>
                <p>Your comprehensive library management solution</p>
                <div class="landing-stats">
                    <div class="landing-stat-card">
                        <h3>📖</h3>
                        <p>Manage Books</p>
                    </div>
                    <div class="landing-stat-card">
                        <h3>👥</h3>
                        <p>Track Members</p>
                    </div>
                    <div class="landing-stat-card">
                        <h3>📊</h3>
                        <p>Generate Reports</p>
                    </div>
                </div>
                <?php if(!isset($_SESSION['user_id'])): ?>
                    <div class="landing-cta">
                        <a href="login.php" class="landing-btn landing-btn-primary">Get Started</a>
                        <a href="register.php" class="landing-btn landing-btn-outline">Join as Member</a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="landing-scroll-indicator">⬇</div>
        </div>

        <div class="landing-features">
            <div class="landing-features-container">
                <h2>System Features</h2>
                <div class="landing-features-grid">
                    <div class="landing-feature-card">
                        <div class="landing-feature-icon">🔐</div>
                        <h3>Secure Authentication</h3>
                        <p>Role-based access control for admins and members with secure login system</p>
                    </div>
                    <div class="landing-feature-card">
                        <div class="landing-feature-icon">📚</div>
                        <h3>Book Management</h3>
                        <p>Complete CRUD operations for library inventory with advanced search capabilities</p>
                    </div>
                    <div class="landing-feature-card">
                        <div class="landing-feature-icon">🔍</div>
                        <h3>Smart Search</h3>
                        <p>Advanced search and filtering capabilities to find books quickly and efficiently</p>
                    </div>
                    <div class="landing-feature-card">
                        <div class="landing-feature-icon">📈</div>
                        <h3>Detailed Reports</h3>
                        <p>Comprehensive analytics and reporting tools for library management insights</p>
                    </div>
                    <div class="landing-feature-card">
                        <div class="landing-feature-icon">📱</div>
                        <h3>Responsive Design</h3>
                        <p>Beautiful, mobile-friendly interface that works perfectly on all devices</p>
                    </div>
                    <div class="landing-feature-card">
                        <div class="landing-feature-icon">⚡</div>
                        <h3>Real-time Updates</h3>
                        <p>Live tracking of book availability, due dates, and member activities</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="landing-footer">
            <div class="landing-footer-content">
                <h3>LibraryMS</h3>
                <p>A comprehensive library management system built with modern web technologies for efficient library operations.</p>
                <div class="landing-footer-links">
                    <a href="#" class="landing-footer-link">About</a>
                    <a href="#" class="landing-footer-link">Features</a>
                    <a href="#" class="landing-footer-link">Support</a>
                    <a href="#" class="landing-footer-link">Contact</a>
                </div>
                <div class="landing-footer-bottom">
                    <p>&copy; 2024 LibraryMS. Built for educational purposes.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add scroll effect to navbar
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.landing-navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Smooth scrolling for scroll indicator
        document.querySelector('.landing-scroll-indicator').addEventListener('click', function() {
            document.querySelector('.landing-features').scrollIntoView({
                behavior: 'smooth'
            });
        });
    </script>
</body>
</html>