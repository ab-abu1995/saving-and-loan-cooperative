// Wait for DOM to be fully loaded before executing any JavaScript
document.addEventListener('DOMContentLoaded', function () {
    console.log('Dashboard initialized - Loading member data...');

    /* =======================
       DOM ELEMENTS - Store references to all HTML elements we'll use
    ======================== */
    const menuToggle = document.getElementById('menuToggle');         // Mobile menu toggle button
    const welcomeName = document.getElementById('memberName');         
    const sidebar = document.getElementById('sidebar');               // Left navigation sidebar
    const sidebarClose = document.getElementById('sidebarClose');     // Close sidebar button (mobile)
    const profileToggle = document.getElementById('profileToggle');   // Profile panel toggle button
    const profilePanel = document.getElementById('profilePanel');     // Right profile panel
    const profileClose = document.getElementById('profileClose');     // Close profile panel button
    const profileOverlay = document.getElementById('profileOverlay'); // Overlay behind profile panel
    const logoutBtn = document.getElementById('logoutBtn');           // Logout button
    const logoutForm = document.getElementById('logoutForm');         // Logout form
    const notificationBtn = document.querySelector('.notification-btn'); // Notification bell button
    const navItems = document.querySelectorAll('.nav-item');          // All navigation menu items
    const mainContent = document.getElementById('mainContent');       // Main content area where pages load
    const filterBtns = document.querySelectorAll('.filter-btn');      // Filter buttons (if any)

    
    /* =======================
       LOAD AND UPDATE PROFILE ONLY
    ======================== */
    async function loadMemberData() {
        try {
            const response = await fetch('get_member_info.php');
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const responseText = await response.text();
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                return;
            }
            
            if (!data.success || data.error) {
                return;
            }
            
            
            // Update welcome text in header
            if (welcomeName && data.member && data.member.full_name) {
                welcomeName.textContent = data.member.full_name;
            }
            
            // Update profile panel
            updateProfilePanel(data);
            updateDashboardCards(data);
            
            // Store data globally for other uses
            window.currentMember = data;
            
        } catch (error) {
        }
    }
    
    function updateProfilePanel(data) {
        const member = data.member;
        const account = data.account;
        
        if (!member) {
            console.error('No member data found');
            return;
        }
        
        
        // Get profile elements
        const profileFullName = document.getElementById('profileFullName');
        const profileEmail = document.getElementById('profileEmail');
        const profilePhone = document.getElementById('profilePhone');
        const profileMemberId = document.getElementById('profileMemberId');
        const profileAccountNumber = document.getElementById('profileAccountNumber');
        const profileMemberSince = document.getElementById('profileMemberSince');
        const profileStatus = document.getElementById('profileStatus');
        const profileLastLogin = document.getElementById('profileLastLogin');
        
        // Update each element if it exists
        if (profileFullName && member.full_name) {
            profileFullName.textContent = member.full_name;
        }
        
        if (profileEmail && member.email) {
            profileEmail.textContent = member.email;
        }
        
        if (profilePhone && member.phone) {
            profilePhone.textContent = member.phone;
        }
        
        if (profileMemberId && member.member_id) {
            profileMemberId.textContent = `#${member.member_id}`;
        }
        
        if (profileAccountNumber && account && account.account_number) {
            profileAccountNumber.textContent = account.account_number;
        } else if (profileAccountNumber) {
            profileAccountNumber.textContent = 'Not assigned';
        }
        
        if (profileMemberSince && member.member_since) {
            profileMemberSince.textContent = member.member_since;
        }
        
        if (profileStatus && member.account_status) {
            profileStatus.textContent = member.account_status || 'Active';
            // Add appropriate class based on status
            if (profileStatus.classList) {
                profileStatus.classList.remove('status-completed', 'status-pending', 'status-active');
                const statusClass = member.account_status === 'active' ? 'status-active' : 
                                   member.account_status === 'inactive' ? 'status-pending' : 'status-completed';
                profileStatus.classList.add(statusClass);
            }
        }
        
        if (profileLastLogin && member.last_login) {
            profileLastLogin.textContent = member.last_login;
        }
        
    }
    // INSERT THIS CODE RIGHT AFTER updateProfilePanel() function:

    /* =======================
       UPDATE DASHBOARD CARDS
    ======================== */
    function updateDashboardCards(data) {
        const cardValues = document.querySelectorAll('.card-value');
        const TotalBalance = document.getElementById('total-balance').textContent="300";
        
        if (cardValues.length >= 3) {
            // Card 1: Total Balance
            if (data.account && data.account.current_balance !== undefined) {
                const balance = parseFloat(data.account.current_balance) || 0;
                // Format with comma separators
                cardValues[0].textContent = balance.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + 'ETB';
            }
            
            // Card 2: Total Savings
            if (data.savings && data.savings.total_savings_balance !== undefined) {
                const savings = parseFloat(data.savings.total_savings_balance) || 0;
                cardValues[1].textContent = savings.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + 'ETB';
            }
            
            // Card 3: Active Loans
            if (data.loans && data.loans.total_due !== undefined) {
                const loanAmount = parseFloat(data.loans.total_due) || 0;
                cardValues[2].textContent = loanAmount.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + 'ETB';
                
                // Update loan count text (the span inside .card-change.negative)
                const loanCard = cardValues[2].closest('.card');
                if (loanCard) {
                    const loanSpan = loanCard.querySelector('.card-change.negative span');
                    if (loanSpan) {
                        const activeLoans = data.loans.active || 0;
                        const pendingLoans = data.loans.pending || 0;
                        const totalLoans = activeLoans + pendingLoans;
                        
                        if (totalLoans > 0) {
                            loanSpan.textContent = `${totalLoans} ${totalLoans === 1 ? 'loan' : 'loans'} active`;
                        } else {
                            loanSpan.textContent = 'No active loans';
                        }
                    }
                }
            }
        }
    }

    async function loadNotifications() {
        try {
            // In a real application, this would fetch notifications from an API
            // For now, we simulate with mock data
            const notificationCount = document.getElementById('notificationCount');
            if (notificationCount) {
                // Mock: Generate random number of notifications between 0-5
                const count = Math.floor(Math.random() * 6);
                notificationCount.textContent = count;
                // Only show badge if there are notifications
                notificationCount.style.display = count > 0 ? 'flex' : 'none';
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }

    /* =======================
       MOBILE RESPONSIVENESS - Functions for handling mobile vs desktop layout
    ======================== */
    function isMobile() {
        // Check if screen width is mobile size (768px or less)
        return window.innerWidth <= 768;
    }

    /* =======================
       SIDEBAR MANAGEMENT - Handle sidebar show/hide for mobile and desktop
    ======================== */
    function initSidebar() {
        if (isMobile()) {
            // On mobile: sidebar starts hidden
            sidebar.style.left = '-250px';
            sidebar.classList.remove('active');
            document.body.classList.remove('sidebar-open');
            menuToggle.style.display = 'flex'; // Show menu toggle button
        } else {
            // On desktop: sidebar always visible
            sidebar.style.left = '0';
            sidebar.classList.add('active');
            menuToggle.style.display = 'none'; // Hide menu toggle button
            document.body.classList.remove('sidebar-open');
        }
    }

    /* =======================
       SIDEBAR TOGGLE (MOBILE) - Handle opening/closing sidebar on mobile
    ======================== */
    if (menuToggle) {
        menuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            if (!isMobile()) return; // Only work on mobile

            if (sidebar.classList.contains('active')) {
                // Close sidebar
                sidebar.classList.remove('active');
                sidebar.style.left = '-250px';
                document.body.classList.remove('sidebar-open');
            } else {
                // Open sidebar
                sidebar.classList.add('active');
                sidebar.style.left = '0';
                document.body.classList.add('sidebar-open');
                closeProfilePanel(); // Close profile panel if open
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function () {
            if (isMobile()) {
                // Close sidebar when X button is clicked (mobile only)
                sidebar.classList.remove('active');
                sidebar.style.left = '-250px';
                document.body.classList.remove('sidebar-open');
            }
        });
    }

    /* =======================
       PAGE LOADER - Dynamic content loading for dashboard pages
    ======================== */
    function loadPage(page) {
        if (!mainContent) {
            console.error('mainContent element not found');
            return;
        }

        // Show loading state
        mainContent.classList.add('loading');
        mainContent.innerHTML = `
            <div class="loading-placeholder">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading page...</p>
            </div>
        `;

        // Fetch the HTML content for the requested page
        fetch(page)
            .then(res => {
                if (!res.ok) {
                    throw new Error(`Failed to load page: ${res.status}`);
                }
                return res.text();
            })
            .then(html => {
                setTimeout(() => {
                    // Insert the loaded HTML into main content area
                    mainContent.innerHTML = html;
                    mainContent.classList.remove('loading');
                    
                    // Update page title with member name if needed
                    if (window.currentMember && window.currentMember.full_name) {
                        const pageTitle = document.querySelector('.page-title, h1, h2');
                        if (pageTitle && pageTitle.textContent.includes('Welcome')) {
                            pageTitle.textContent = `Welcome, ${window.currentMember.full_name}`;
                        }
                    }
                    
                    // Initialize any JavaScript needed for the loaded page
                    initLoadedPage();
                }, 200); // Small delay for better UX
            })
            .catch(err => {
                console.error('Error loading page:', err);
                // Show error message if page fails to load
                mainContent.innerHTML = 
                    `<div class="error-message" style="padding: 2rem; text-align: center;">
                        <h3 style="color: var(--danger); margin-bottom: 1rem;">Network Error</h3>
                        <p>Unable to load the page. Please check your connection.</p>
                        <button onclick="loadDefaultPage()" class="btn btn-primary" style="margin-top: 1rem;">
                            <i class="fas fa-redo"></i> Retry
                        </button>
                    </div>`;
                mainContent.classList.remove('loading');
            });
    }

    function initLoadedPage() {
        console.log('Page loaded - initializing...');
        
        // Initialize page-specific functionality based on which page was loaded
        const currentPage = window.location.hash.substring(1) || 'pages/dashboard-home.html';
        
        // Update balance in dashboard if available
        if (currentPage.includes('dashboard') && window.currentMember) {
            const balanceElement = document.querySelector('.balance-amount, .account-balance');
            if (balanceElement && window.currentMember.total_balance !== undefined) {
                balanceElement.textContent = `ETB ${parseFloat(window.currentMember.total_balance).toFixed(2)}`;
            }
            
            // Update member info in dashboard
            const memberInfoElements = document.querySelectorAll('.member-info');
            memberInfoElements.forEach(el => {
                if (el.textContent.includes('Member ID:')) {
                    el.textContent = `Member ID: #${window.currentMember.member_id}`;
                }
                if (el.textContent.includes('Since:')) {
                    el.textContent = `Member Since: ${window.currentMember.member_since}`;
                }
            });
        }
        
        // Add event listeners for interactive elements in the loaded page
        const actionButtons = mainContent.querySelectorAll('[data-action], .btn-action');
        actionButtons.forEach(button => {
            button.addEventListener('click', function() {
                const action = this.getAttribute('data-action');
                // Call the function if it exists globally
                if (action && typeof window[action] === 'function') {
                    window[action]();
                }
            });
        });
    }

    /* =======================
       NAVIGATION CLICK - Handle menu item clicks
    ======================== */
    navItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();

            // Update active state - highlight clicked item
            navItems.forEach(nav => nav.classList.remove('active'));
            this.classList.add('active');

            // Load the page associated with this menu item
            const page = this.getAttribute('data-page');
            if (page) {
                loadPage(page);
                
                // Update browser history for back/forward navigation
                history.pushState({ page: page }, '', `#${page}`);
            }

            // Close sidebar on mobile after clicking a menu item
            if (isMobile()) {
                setTimeout(() => {
                    sidebar.classList.remove('active');
                    sidebar.style.left = '-250px';
                    document.body.classList.remove('sidebar-open');
                }, 300);
            }
        });
    });

    /* =======================
       BROWSER HISTORY SUPPORT - Handle browser back/forward buttons
    ======================== */
    window.addEventListener('popstate', function(event) {
        // When user clicks back/forward, load the appropriate page
        if (event.state && event.state.page) {
            loadPage(event.state.page);
            
            // Update active nav item to match the loaded page
            navItems.forEach(item => {
                item.classList.remove('active');
                if (item.getAttribute('data-page') === event.state.page) {
                    item.classList.add('active');
                }
            });
        }
    });

    /* =======================
       NOTIFICATIONS - Handle notification bell click
    ======================== */
    if (notificationBtn) {
        notificationBtn.addEventListener('click', function () {
            // Create notification dropdown panel
            const notificationPanel = document.createElement('div');
            notificationPanel.className = 'notification-panel';
            notificationPanel.innerHTML = `
                <div class="notification-header">
                    <h3>Notifications</h3>
                    <button class="close-notifications">&times;</button>
                </div>
                <div class="notification-list">
                    <div class="notification-item">
                        <i class="fas fa-check-circle" style="color: var(--success);"></i>
                        <div class="notification-text">
                            <strong>Welcome ${window.currentMember?.full_name || 'Member'}!</strong>
                            <p>You've successfully logged into your account.</p>
                            <small>Just now</small>
                        </div>
                    </div>
                    <div class="notification-item">
                        <i class="fas fa-info-circle" style="color: var(--primary-blue);"></i>
                        <div class="notification-text">
                            <strong>Account Verified</strong>
                            <p>Your member account is active and verified.</p>
                            <small>Today</small>
                        </div>
                    </div>
                    ${window.currentMember?.total_balance ? `
                    <div class="notification-item">
                        <i class="fas fa-coins" style="color: var(--warning);"></i>
                        <div class="notification-text">
                            <strong>Account Balance</strong>
                            <p>Current balance: ETB ${parseFloat(window.currentMember.total_balance).toFixed(2)}</p>
                            <small>Updated</small>
                        </div>
                    </div>
                    ` : ''}
                </div>
                <div class="notification-footer">
                    <a href="#" class="view-all">View All Notifications</a>
                </div>
            `;
            
            // Position and show the notification panel below the bell icon
            const rect = notificationBtn.getBoundingClientRect();
            notificationPanel.style.position = 'fixed';
            notificationPanel.style.top = rect.bottom + 'px';
            notificationPanel.style.right = '20px';
            notificationPanel.style.background = 'white';
            notificationPanel.style.border = '1px solid var(--gray-200)';
            notificationPanel.style.borderRadius = '8px';
            notificationPanel.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
            notificationPanel.style.zIndex = '1000';
            notificationPanel.style.width = '320px';
            notificationPanel.style.maxHeight = '400px';
            notificationPanel.style.overflow = 'auto';
            
            document.body.appendChild(notificationPanel);
            
            // Close button functionality
            notificationPanel.querySelector('.close-notifications').addEventListener('click', function() {
                document.body.removeChild(notificationPanel);
            });
            
            // Close when clicking outside the notification panel
            setTimeout(() => {
                const closeOnClickOutside = function(e) {
                    if (!notificationPanel.contains(e.target) && e.target !== notificationBtn) {
                        document.body.removeChild(notificationPanel);
                        document.removeEventListener('click', closeOnClickOutside);
                    }
                };
                document.addEventListener('click', closeOnClickOutside);
            }, 100);
        });
    }

    /* =======================
       PROFILE PANEL - Handle opening/closing profile panel
    ======================== */
    function openProfilePanel() {
        if (profilePanel) profilePanel.classList.add('active');
        if (profileOverlay) profileOverlay.classList.add('active');

        // Close sidebar on mobile when opening profile panel
        if (isMobile() && sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
            sidebar.style.left = '-250px';
            document.body.classList.remove('sidebar-open');
        }
    }

    function closeProfilePanel() {
        if (profilePanel) profilePanel.classList.remove('active');
        if (profileOverlay) profileOverlay.classList.remove('active');
    }

    // Event listeners for profile panel
    if (profileToggle) {
        profileToggle.addEventListener('click', openProfilePanel);
    }
    
    if (profileClose) {
        profileClose.addEventListener('click', closeProfilePanel);
    }
    
    if (profileOverlay) {
        profileOverlay.addEventListener('click', closeProfilePanel);
    }

    /* =======================
       LOGOUT - Handle logout confirmation and process
    ======================== */
    if (logoutForm) {
        logoutForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Confirm logout with user
            if (confirm('Are you sure you want to logout?')) {
                const logoutBtn = this.querySelector('#logoutBtn');
                if (logoutBtn) {
                    // Show loading state on logout button
                    const logoutBtnText = logoutBtn.innerHTML;
                    logoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging out...';
                    logoutBtn.disabled = true;
                    
                    // Submit form after short delay for better UX
                    setTimeout(() => {
                        this.submit();
                    }, 800);
                } else {
                    this.submit();
                }
            }
        });
    }

    /* =======================
       OUTSIDE CLICK (MOBILE) - Close sidebar when clicking outside on mobile
    ======================== */
    document.addEventListener('click', function (e) {
        if (
            isMobile() &&
            sidebar.classList.contains('active') &&
            !sidebar.contains(e.target) &&
            menuToggle && !menuToggle.contains(e.target)
        ) {
            sidebar.classList.remove('active');
            sidebar.style.left = '-250px';
            document.body.classList.remove('sidebar-open');
        }
    });

    /* =======================
       WINDOW RESIZE - Handle layout changes when window is resized
    ======================== */
    let resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        // Debounce resize events to avoid excessive function calls
        resizeTimer = setTimeout(function () {
            initSidebar();
            closeProfilePanel();
        }, 250);
    });

    /* =======================
       KEYBOARD SHORTCUTS - Keyboard navigation support
    ======================== */
    document.addEventListener('keydown', function (e) {
        // ESC key closes sidebar and profile panel
        if (e.key === 'Escape') {
            if (isMobile() && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                sidebar.style.left = '-250px';
                document.body.classList.remove('sidebar-open');
            }
            closeProfilePanel();
            
            // Also close any open notification panels
            const notificationPanel = document.querySelector('.notification-panel');
            if (notificationPanel) {
                document.body.removeChild(notificationPanel);
            }
        }
    });

    /* =======================
       INITIALIZATION - Main function that starts everything
    ======================== */
    async function initializeDashboard() {
        // Initialize sidebar (show/hide based on screen size)
        initSidebar();
        
        // Load member data from database
        await loadMemberData();
        
        // Load notifications
        await loadNotifications();
        
        // Load default dashboard page
        const defaultPage = 'pages/dashboard-home.html';
        const activeNavItem = document.querySelector('.nav-item.active');
        
        // Load either the active page or default dashboard
        if (activeNavItem && activeNavItem.getAttribute('data-page')) {
            loadPage(activeNavItem.getAttribute('data-page'));
        } else {
            loadPage(defaultPage);
        }
        
        // Handle URL hash (for bookmarking or direct links)
        if (window.location.hash) {
            const pageFromHash = window.location.hash.substring(1);
            if (pageFromHash) {
                const navItemForHash = document.querySelector(`.nav-item[data-page="${pageFromHash}"]`);
                if (navItemForHash) {
                    navItemForHash.click();
                }
            }
        }
    }

    /* =======================
       GLOBAL FUNCTIONS - Functions exposed to other scripts/pages
    ======================== */
    window.loadDefaultPage = function() {
        const defaultPage = 'pages/dashboard-home.html';
        const defaultNavItem = document.querySelector(`.nav-item[data-page="${defaultPage}"]`);
        
        if (defaultNavItem) {
            defaultNavItem.click();
        } else {
            loadPage(defaultPage);
        }
    };
    
    window.refreshMemberData = async function() {
        await loadMemberData();
        await loadNotifications();
    };

    // Start the dashboard initialization
    initializeDashboard();
    // Temporary test function - add this anywhere in your script


    console.log('Dashboard initialized successfully');
});