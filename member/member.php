<?php require_once '../check_session.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Savings & Loan Cooperative - Member Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script>
        // Store member data for JavaScript use
        window.memberData = {
            member_id: '<?php echo $_SESSION["member_id"] ?? ""; ?>',
            full_name: '<?php echo $_SESSION["full_name"] ?? ""; ?>',
            phone: '<?php echo $_SESSION["phone"] ?? ""; ?>',
            account: '<?php echo $_SESSION['account_number'] ?? 'N/A'; ?>',
            email: '<?php echo $_SESSION["email"] ?? ""; ?>'
        };
    </script>


</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-top">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="logo-section">
                <div class="logo-icon">
                    <i class="fas fa-handshake"></i>
                </div>
                <div class="logo-text">
                    Online Savings Cooperative<br>
                    <div class="welcome-text">
                         Welcome <span class="welcome-name" id="memberName">...</span>
                    </div>
                </div>
            </div>
            
            <div class="header-actions">
                <button class="notification-btn">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationCount">0</span>
                </button>
                <button class="profile-btn" id="profileToggle">
                    <i class="fas fa-user-circle"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="main-layout">
        <!-- Left Sidebar -->
        <aside class="sidebar" id="sidebar">
            <button class="sidebar-close" id="sidebarClose">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="nav-title">Main Menu</div>
            <nav>
                <button type="button" class="nav-item active"
                    data-page="pages/dashboard-home.html"
                    aria-label="Open Dashboard"
                    aria-current="page"
                    title="Dashboard">
                    <i class="fas fa-chart-line nav-icon" aria-hidden="true"></i>
                    <span class="nav-text">Dashboard</span>
                </button>

                <button type="button" class="nav-item" data-page="pages/save.html">
                    <i class="fas fa-piggy-bank nav-icon"></i>
                    <span>Savings Account</span>
                </button>

                <button type="button" class="nav-item" data-page="pages/transactions.html">
                    <i class="fas fa-exchange-alt nav-icon"></i>
                    <span>Transactions</span>
                </button>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content" id="mainContent">
            <!-- Content will be loaded here -->
            <div class="loading-placeholder">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading dashboard...</p>
            </div>
        </main>
    </div>

    <!-- Profile Panel -->
    <div class="profile-overlay" id="profileOverlay"></div>
    <aside class="profile-panel" id="profilePanel">
        <div class="profile-header">
            <div class="profile-title">My Profile</div>
            <button class="profile-close" id="profileClose">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="profile-content">
            <div class="profile-card">
                <div class="profile-avatar">
                    <i class="fas fa-user-circle fa-3x"></i>
                </div>
                <div class="profile-name" id="profileFullName">Loading...</div>
                <div class="profile-email" id="profileEmail">Loading...</div>
                <div class="profile-phone" id="profilePhone">Loading...</div>
            </div>
            
            <div class="info-section">
                <div class="info-title">Account Information</div>
                <div class="info-item">
                    <span class="info-label">Member ID</span>
                    <span class="info-value" id="profileMemberId">Loading...</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Account Number</span>
                    <span class="info-value" id="profileAccountNumber">Loading...</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status</span>
                    <span class="info-value status-completed" id="profileStatus">Active</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Member Since</span>
                    <span class="info-value" id="profileMemberSince">Loading...</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Last Login</span>
                    <span class="info-value" id="profileLastLogin">Loading...</span>
                </div>
            </div>
            
            <form action="logout.php" method="POST" id="logoutForm">
                <button type="submit" class="logout-btn" id="logoutBtn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </form>
        </div>
    </aside>

    <script src="script.js"></script>
    <script src="pages/over.js" ></script>
    <script src="display.js" ></script>
</body>
</html>