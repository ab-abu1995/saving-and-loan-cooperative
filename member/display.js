
(function() {
    'use strict';
    
    // Cache for dashboard data with timestamp
    let cachedData = null;
    let cacheTimestamp = 0;
    const CACHE_DURATION = 60000; // 1 minute cache
    
    // Main function - runs immediately when script loads
    function initDashboardCards() {
        
        updateDashboardCards();
        
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                updateDashboardCards();
            }
        });
        
        // Global refresh function
        window.refreshDashboardData = function(force = false) {
            if (force) {
                cachedData = null; // Clear cache
                cacheTimestamp = 0;
            }
            updateDashboardCards();
        };
    }
    
    // Smart update function with caching
    async function updateDashboardCards() {
        // Get DOM elements fresh each time
        const totalBalanceEl = document.getElementById('total-balance');
        const totalSavingsEl = document.getElementById('total-saving');
        const totalLoansEl = document.getElementById('total-loans');
        const loanCountSpan = document.querySelector('.card-change.negative span');
        
        // Exit if not on dashboard page
        if (!totalBalanceEl || !totalSavingsEl || !totalLoansEl) {
            return;
        }
        
        // Check cache first
        const now = Date.now();
        const isCacheValid = cachedData && (now - cacheTimestamp) < CACHE_DURATION;
        
        if (isCacheValid) {
            console.log('Using cached data');
            displayData(cachedData, totalBalanceEl, totalSavingsEl, totalLoansEl, loanCountSpan);
            return;
        }
        
        try {
            // Show loading state only if no cached data
            if (!cachedData) {
                totalBalanceEl.textContent = 'Loading...';
                totalSavingsEl.textContent = 'Loading...';
                totalLoansEl.textContent = 'Loading...';
            }
            
            // Fetch fresh data
            const response = await fetch('get_member_info.php');
            
            if (!response.ok) throw new Error(`HTTP error: ${response.status}`);
            
            const data = await response.json();
            
            if (!data.success) {
                return;
            }
            
            // Cache the data
            cachedData = data;
            cacheTimestamp = now;
            
            // Display the data
            displayData(data, totalBalanceEl, totalSavingsEl, totalLoansEl, loanCountSpan);
            
            
        } catch (error) {
            // If we have cached data, show it even on error
            if (cachedData) {
                displayData(cachedData, totalBalanceEl, totalSavingsEl, totalLoansEl, loanCountSpan);
            } else {
                totalBalanceEl.textContent = 'Error';
                totalSavingsEl.textContent = 'Error';
                totalLoansEl.textContent = 'Error';
            }
        }
    }
    
    // Display data on cards
    function displayData(data, balanceEl, savingsEl, loansEl, countSpan) {
        // Update Total Balance Card
        if (data.account?.current_balance !== undefined) {
            const balance = parseFloat(data.account.current_balance) || 0;
            balanceEl.textContent = balance.toFixed(2) + 'ETB';
        }
        
        // Update Total Savings Card
        if (data.savings?.total_savings_balance !== undefined) {
            const savings = parseFloat(data.savings.total_savings_balance) || 0;
            savingsEl.textContent = savings.toFixed(2) + 'ETB';
        }
        
        // Update Active Loans Card
        if (data.loans?.total_due !== undefined) {
            const loanAmount = parseFloat(data.loans.total_due) || 0;
            loansEl.textContent = loanAmount.toFixed(2) + 'ETB';
            
            // Update loan count text
            if (countSpan) {
                const activeLoans = data.loans.active || 0;
                const pendingLoans = data.loans.pending || 0;
                const totalLoans = activeLoans + pendingLoans;
                
                if (totalLoans > 0) {
                    countSpan.textContent = `${totalLoans} ${totalLoans === 1 ? 'loan' : 'loans'} active`;
                } else {
                    countSpan.textContent = 'No active loans';
                }
            }
        }
    }
    
    // Observer to detect when dashboard cards appear
    function setupObserver() {
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                if (mutation.addedNodes.length) {
                    // Check if any added nodes contain dashboard cards
                    for (const node of mutation.addedNodes) {
                        if (node.nodeType === 1) { // Element node
                            const hasCards = node.querySelector && (
                                node.querySelector('#total-balance') ||
                                node.matches && node.matches('#total-balance')
                            );
                            
                            if (hasCards) {
                                console.log('Dashboard cards detected in added nodes');
                                updateDashboardCards();
                                break;
                            }
                        }
                    }
                }
            }
        });
        
        // Start observing the main content area
        const mainContent = document.getElementById('mainContent') || document.body;
        observer.observe(mainContent, {
            childList: true,
            subtree: true
        });
    }
    
    // Start everything
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initDashboardCards();
            setupObserver();
        });
    } else {
        // DOM already loaded
        initDashboardCards();
        setupObserver();
    }
    
})();
// savings-display.js - Display savings data only
(function() {
    'use strict';
    
    // Cache for savings data
    let cachedSavingsData = null;
    let lastFetchTime = 0;
    const CACHE_TIME = 60000; // 1 minute
    
    // Fetch savings data from PHP
    async function fetchSavingsData() {
        const now = Date.now();
        
        // Use cache if available and fresh
        if (cachedSavingsData && (now - lastFetchTime) < CACHE_TIME) {
            return cachedSavingsData;
        }
        
        try {
            const response = await fetch('get_member_info.php');
            
            if (!response.ok) throw new Error(`HTTP error: ${response.status}`);
            
            const data = await response.json();
            
            if (!data.success) throw new Error(data.error || 'API error');
            
            // Cache the data
            cachedSavingsData = data;
            lastFetchTime = now;
            
            return data;
            
        } catch (error) {
            return cachedSavingsData; // Return cached data on error
        }
    }
    
    // Update savings cards display
    function updateSavingsDisplay(data) {
        // 1. Update Total Savings Balance
        const totalSavingsEl = document.getElementById('total-savings-balance');
        if (totalSavingsEl && data.savings?.total_savings_balance !== undefined) {
            const savings = parseFloat(data.savings.total_savings_balance) || 0;
            totalSavingsEl.textContent = savings.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + 'ETB';
        }
        
        // 2. Calculate and display interest (frontend calculation)
        calculateAndDisplayInterest(data);
    }
    
    // Calculate interest based on savings balance
    function calculateAndDisplayInterest(data) {
        const interestEl = document.getElementById('interest-earned');
        const subtitleEl = document.querySelector('.interest-card .card-subtitle');
        
        if (!interestEl) return;
        
        const savingsBalance = parseFloat(data.savings?.total_savings_balance) || 0;
        const ANNUAL_RATE = 3.5; // 3.5% annual interest rate
        
        if (savingsBalance > 0) {
            // Calculate interest for current day
            const dailyInterest = (savingsBalance * (ANNUAL_RATE / 100)) / 365;
            
            // Get today's date to track daily interest
            const today = new Date().toDateString();
            const storedDate = localStorage.getItem('interest_calc_date');
            
            // Initialize interest if first time or new day
            let totalInterest = parseFloat(localStorage.getItem('total_interest')) || 0;
            
            if (storedDate !== today) {
                // It's a new day, add today's interest
                totalInterest += dailyInterest;
                localStorage.setItem('total_interest', totalInterest.toFixed(4));
                localStorage.setItem('interest_calc_date', today);
                console.log(`Added daily interest: ETB ${dailyInterest.toFixed(4)}`);
            }
            
            // Display total interest
            interestEl.textContent = totalInterest.toFixed(2) + 'ETB';
            
            // Update subtitle with daily rate info
            if (subtitleEl) {
                // Calculate for 50ETB example
                const exampleDaily = ((50 * (ANNUAL_RATE / 100)) / 365).toFixed(4);
                subtitleEl.textContent = `${exampleDaily}ETB/day per 50ETB at ${ANNUAL_RATE}%`;
            }
            
        } else {
            // No savings balance
            interestEl.textContent = '0.00ETB';
            if (subtitleEl) {
                subtitleEl.textContent = 'Start saving to earn interest!';
            }
            // Reset interest tracking
            localStorage.removeItem('total_interest');
            localStorage.removeItem('interest_calc_date');
        }
    }
    
    // Main function to update savings area
    async function updateSavingsArea() {
        // Check if savings elements exist on page
        const hasSavingsArea = document.getElementById('total-savings-balance') || 
                              document.querySelector('.summary-cards');
        
        if (!hasSavingsArea) {
            console.log('Savings area not found on this page');
            return;
        }
        
        // Fetch data
        const data = await fetchSavingsData();
        if (!data) {
            return;
        }
        
        // Update display
        updateSavingsDisplay(data);
        
        console.log('Savings area updated successfully');
    }
    
    // Initialize everything
    function initSavings() {
        
        // Update immediately
        updateSavingsArea();
        
        // Auto-refresh every minute
        setInterval(updateSavingsArea, 60000);
        
        // Update when page becomes visible
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                updateSavingsArea();
            }
        });
        
        // Global refresh function
        window.refreshSavings = function() {
            cachedSavingsData = null;
            lastFetchTime = 0;
            updateSavingsArea();
        };
    }
    
    // Start when page is ready
    function startSavingsWhenReady() {
        // Check if savings section exists
        const savingsSection = document.querySelector('.summary-cards');
        
        if (savingsSection) {
            initSavings();
        } else {
            // Retry after 1 second if dynamically loaded
            setTimeout(startSavingsWhenReady, 1000);
        }
    }
    
    // Start the process
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startSavingsWhenReady);
    } else {
        startSavingsWhenReady();
    }
    
    // Optional: Add mutation observer for dynamic content
    if ('MutationObserver' in window) {
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                if (mutation.addedNodes.length) {
                    const hasSavings = Array.from(mutation.addedNodes).some(node => {
                        return node.nodeType === 1 && 
                              (node.querySelector('.summary-cards') || 
                               node.matches && node.matches('.summary-cards'));
                    });
                    
                    if (hasSavings) {
                        console.log('Savings section dynamically added');
                        setTimeout(initSavings, 100);
                        break;
                    }
                }
            }
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
})();
// transactions.js - 
(function() {
    'use strict';
    
    let transactionCache = null;
    let cacheTime = 0;
    const CACHE_DURATION = 30000; // 30 seconds
    
    // Function to update transactions when element appears
    function updateTransactions() {
        const transactionsBody = document.getElementById('dashboard-transactions-body');
        
        if (!transactionsBody) {
            console.log('Transaction table not found yet');
            return;
        }
        
        // Check cache
        const now = Date.now();
        if (transactionCache && (now - cacheTime) < CACHE_DURATION) {
            displayTransactions(transactionCache, transactionsBody);
            return;
        }
        
        // Load transactions
        loadTransactions(transactionsBody);
    }
    
    async function loadTransactions(transactionsBody) {
        try {
            // Show loading
            transactionsBody.innerHTML = `
                <tr>
                    <td colspan="5">
                        <i class="fas fa-spinner fa-spin"></i> Loading...
                    </td>
                </tr>
            `;
            
            const response = await fetch('get_member_info.php');
            const data = await response.json();
            
            if (!data.success) throw new Error('Failed to load');
            
            const transactions = data.transactions?.recent_list || [];
            
            // Cache the data
            transactionCache = transactions;
            cacheTime = Date.now();
            
            displayTransactions(transactions, transactionsBody);
            
        } catch (error) {
            transactionsBody.innerHTML = `
                <tr>
                    <td colspan="5">Error loading transactions</td>
                </tr>
            `;
        }
    }
    
    function displayTransactions(transactions, transactionsBody) {
        if (transactions.length === 0) {
            transactionsBody.innerHTML = `
                <tr>
                    <td colspan="5">No transactions found</td>
                </tr>
            `;
            return;
        }
        
        let html = '';
        let count = 0;
        
        transactions.forEach(trans => {
            const type = trans.type?.toLowerCase() || '';
            const desc = trans.description?.toLowerCase() || '';
            
            if (type.includes('transfer') || 
                (type.includes('deposit') && 
                 (desc.includes('external') || desc.includes('outside') || desc.includes('from')))) {
                
                if (count >= 5) return;
                
                const amountClass = trans.amount >= 0 ? 'positive' : 'negative';
                const amountSign = trans.amount >= 0 ? '+' : '';
                
                html += `
                    <tr>
                        <td>${trans.formatted_date || 'N/A'}</td>
                        <td>
                            <span class="type-${type.includes('transfer') ? 'transfer' : 'deposit'}">
                                ${type.includes('transfer') ? 'Transfer' : 'Deposit'}
                            </span>
                        </td>
                        <td>${trans.description || 'Transaction'}</td>
                        <td class="amount ${amountClass}">
                            ${amountSign}${trans.amount.toFixed(2)} ETB
                        </td>
                        <td><span class="status">Completed</span></td>
                    </tr>
                `;
                
                count++;
            }
        });
        
        if (html === '') {
            html = `<tr><td colspan="5">No external transactions</td></tr>`;
        }
        
        transactionsBody.innerHTML = html;
    }
    
    // Setup MutationObserver like your dashboard script
    function setupTransactionObserver() {
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                if (mutation.addedNodes.length) {
                    for (const node of mutation.addedNodes) {
                        if (node.nodeType === 1) {
                            const hasTransactions = node.querySelector && 
                                node.querySelector('#dashboard-transactions-body');
                            
                            if (hasTransactions) {
                                console.log('Transaction table detected');
                                updateTransactions();
                                break;
                            }
                        }
                    }
                }
            }
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
        
        // Also check immediately
        updateTransactions();
        
        // Auto-refresh
        setInterval(() => updateTransactions(), 60000);
    }
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupTransactionObserver);
    } else {
        setupTransactionObserver();
    }
    
})();

