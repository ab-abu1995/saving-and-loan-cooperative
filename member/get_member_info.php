<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// 1. CHECK LOGIN
if (!isset($_SESSION['member_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Not logged in',
        'redirect' => '../index.html?show=login'
    ]);
    exit();
}

$member_id = $_SESSION['member_id'];
$db = getDBConnection();

if ($db->connect_error) {
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed'
    ]);
    exit();
}

/* ============================
   2. FETCH MEMBER INFORMATION
============================ */
$stmt = $db->prepare("
    SELECT 
        member_id,
        full_name,
        email,
        phone_number,
        created_at,
        account_status,
        last_login
    FROM members
    WHERE member_id = ?
");

$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Member not found'
    ]);
    exit();
}

$member = $result->fetch_assoc();
$stmt->close();

$member_since = date('F j, Y', strtotime($member['created_at']));
$last_login = $member['last_login']
    ? date('F j, Y, g:i a', strtotime($member['last_login']))
    : 'First login';

/* ============================
   3. FETCH ACCOUNT INFORMATION
============================ */
$account = [
    'account_id' => null,
    'account_number' => null,
    'account_type' => 'savings',
    'current_balance' => 0.00,
    'account_status' => 'inactive',
    'recent_transactions' => 0
];

$stmt = $db->prepare("
    SELECT 
        account_id,
        account_number,
        account_type,
        current_balance,
        account_status
    FROM accounts
    WHERE member_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $member_id);
$stmt->execute();
$acc_result = $stmt->get_result();

if ($acc_result->num_rows > 0) {
    $row = $acc_result->fetch_assoc();
    $account['account_id'] = $row['account_id'];
    $account['account_number'] = $row['account_number'];
    $account['account_type'] = $row['account_type'];
    $account['current_balance'] = floatval($row['current_balance']);
    $account['account_status'] = $row['account_status'];
    $account_id = $row['account_id'];
}
$stmt->close();

/* ============================
   4. FETCH SAVINGS INFORMATION
============================ */
$savings = [
    'total_savings_balance' => 0.00,
    'savings_goals_count' => 0,
    'active_savings' => 0,
    'completed_savings' => 0,
    'total_target_amount' => 0.00,
    'savings_goals' => []
];

if (isset($account_id)) {
    // Get total savings balance and summary
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_goals,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_goals,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_goals,
            SUM(current_amount) as total_savings_balance,
            SUM(target_amount) as total_target_amount
        FROM savings
        WHERE account_id = ?
    ");
    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $savings_summary = $stmt->get_result()->fetch_assoc();
    
    if ($savings_summary) {
        $savings['total_savings_balance'] = floatval($savings_summary['total_savings_balance']) ?: 0.00;
        $savings['savings_goals_count'] = intval($savings_summary['total_goals']) ?: 0;
        $savings['active_savings'] = intval($savings_summary['active_goals']) ?: 0;
        $savings['completed_savings'] = intval($savings_summary['completed_goals']) ?: 0;
        $savings['total_target_amount'] = floatval($savings_summary['total_target_amount']) ?: 0.00;
    }
    $stmt->close();
    
    // Get individual savings goals
    $stmt = $db->prepare("
        SELECT 
            savings_id,
            savings_name,
            target_amount,
            current_amount,
            start_date,
            target_date,
            status,
            ROUND((current_amount / target_amount) * 100, 2) as progress_percent,
            DATEDIFF(target_date, CURDATE()) as days_remaining
        FROM savings
        WHERE account_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $savings_result = $stmt->get_result();
    
    while ($savings_goal = $savings_result->fetch_assoc()) {
        $savings['savings_goals'][] = [
            'savings_id' => $savings_goal['savings_id'],
            'savings_name' => $savings_goal['savings_name'],
            'target_amount' => floatval($savings_goal['target_amount']),
            'current_amount' => floatval($savings_goal['current_amount']),
            'start_date' => $savings_goal['start_date'],
            'target_date' => $savings_goal['target_date'],
            'status' => $savings_goal['status'],
            'progress_percent' => floatval($savings_goal['progress_percent']),
            'days_remaining' => $savings_goal['days_remaining'] > 0 ? $savings_goal['days_remaining'] : 0
        ];
    }
    $stmt->close();
}

/* ============================
   5. RECENT TRANSACTIONS (7 DAYS)
============================ */
$recent_transactions = [];

if (isset($account_id)) {
    // Count recent transactions
    $stmt = $db->prepare("
        SELECT COUNT(*) AS count
        FROM transactions
        WHERE account_id = ?
        AND transaction_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $trx = $stmt->get_result()->fetch_assoc();
    $account['recent_transactions'] = intval($trx['count']);
    $stmt->close();
    
    // Get recent transaction details
    $stmt = $db->prepare("
        SELECT 
            transaction_id,
            transaction_type,
            amount,
            description,
            transaction_date,
            DATE_FORMAT(transaction_date, '%b %d, %Y') as formatted_date,
            DATE_FORMAT(transaction_date, '%h:%i %p') as formatted_time
        FROM transactions
        WHERE account_id = ?
        ORDER BY transaction_date DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $transactions_result = $stmt->get_result();
    
    while ($transaction = $transactions_result->fetch_assoc()) {
        $recent_transactions[] = [
            'transaction_id' => $transaction['transaction_id'],
            'type' => $transaction['transaction_type'],
            'amount' => floatval($transaction['amount']),
            'description' => $transaction['description'],
            'date' => $transaction['transaction_date'],
            'formatted_date' => $transaction['formatted_date'],
            'formatted_time' => $transaction['formatted_time']
        ];
    }
    $stmt->close();
}

/* ============================
   6. LOAN INFORMATION - UPDATED TO MATCH DATABASE
============================ */
$loans = [
    'active' => 0,
    'pending' => 0,
    'total_borrowed' => 0.00,
    'total_paid' => 0.00,
    'total_due' => 0.00,
    'loan_details' => []
];

$stmt = $db->prepare("
    SELECT
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_loans,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_loans,
        SUM(loan_amount) AS total_borrowed,
        SUM(amount_paid) AS total_paid,
        SUM(amount_due) AS total_due
    FROM loans
    WHERE member_id = ?
");

$stmt->bind_param("i", $member_id);
$stmt->execute();
$loan_data = $stmt->get_result()->fetch_assoc();

if ($loan_data) {
    $loans['active'] = intval($loan_data['active_loans']);
    $loans['pending'] = intval($loan_data['pending_loans']);
    $loans['total_borrowed'] = floatval($loan_data['total_borrowed']) ?: 0.00;
    $loans['total_paid'] = floatval($loan_data['total_paid']) ?: 0.00;
    $loans['total_due'] = floatval($loan_data['total_due']) ?: 0.00;
}
$stmt->close();

// Get active loan details - REMOVED 'purpose' COLUMN
$stmt = $db->prepare("
    SELECT 
        loan_id,
        loan_amount,
        interest_rate,
        total_amount,
        amount_paid,
        amount_due,
        status,
        date_applied,
        date_approved
    FROM loans
    WHERE member_id = ?
    AND status IN ('active', 'pending')
    ORDER BY date_applied DESC
    LIMIT 3
");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$loan_details_result = $stmt->get_result();

while ($loan = $loan_details_result->fetch_assoc()) {
    $loans['loan_details'][] = [
        'loan_id' => $loan['loan_id'],
        'loan_amount' => floatval($loan['loan_amount']),
        'interest_rate' => floatval($loan['interest_rate']),
        'total_amount' => floatval($loan['total_amount']),
        'amount_paid' => floatval($loan['amount_paid']),
        'amount_due' => floatval($loan['amount_due']),
        'status' => $loan['status'],
        'date_applied' => $loan['date_applied'],
        'date_approved' => $loan['date_approved'],
        'progress_percent' => $loan['total_amount'] > 0 ? round(($loan['amount_paid'] / $loan['total_amount']) * 100, 2) : 0
    ];
}
$stmt->close();

/* ============================
   7. FINANCIAL SUMMARY
============================ */
$financial_summary = [
    'total_assets' => ($account['current_balance'] + $savings['total_savings_balance']),
    'total_liabilities' => $loans['total_due'],
    'net_worth' => (($account['current_balance'] + $savings['total_savings_balance']) - $loans['total_due']),
    'available_funds' => $account['current_balance'],
    'saved_funds' => $savings['total_savings_balance']
];

/* ============================
   8. UPDATE LAST LOGIN
============================ */
$stmt = $db->prepare("UPDATE members SET last_login = NOW() WHERE member_id = ?");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$stmt->close();

$db->close();

/* ============================
   9. RESPONSE
============================ */
echo json_encode([
    'success' => true,
    'timestamp' => date('Y-m-d H:i:s'),
    
    'member' => [
        'member_id' => $member['member_id'],
        'full_name' => $member['full_name'],
        'email' => $member['email'],
        'phone' => $member['phone_number'],
        'member_since' => $member_since,
        'account_status' => $member['account_status'],
        'last_login' => $last_login
    ],
    
    'account' => [
        'account_id' => $account['account_id'],
        'account_number' => $account['account_number'],
        'account_type' => $account['account_type'],
        'current_balance' => $account['current_balance'],
        'balance_formatted' => 'ETB ' . number_format($account['current_balance'], 2),
        'account_status' => $account['account_status'],
        'recent_transactions' => $account['recent_transactions']
    ],
    
    'savings' => [
        'total_savings_balance' => $savings['total_savings_balance'],
        'total_savings_formatted' => 'ETB ' . number_format($savings['total_savings_balance'], 2),
        'savings_goals_count' => $savings['savings_goals_count'],
        'active_savings' => $savings['active_savings'],
        'completed_savings' => $savings['completed_savings'],
        'total_target_amount' => $savings['total_target_amount'],
        'overall_progress' => $savings['total_target_amount'] > 0 ? 
            round(($savings['total_savings_balance'] / $savings['total_target_amount']) * 100, 2) : 0,
        'savings_goals' => $savings['savings_goals']
    ],
    
    'loans' => $loans,
    
    'transactions' => [
        'recent_count' => $account['recent_transactions'],
        'recent_list' => $recent_transactions
    ],
    
    'financial_summary' => [
        'total_assets' => $financial_summary['total_assets'],
        'total_assets_formatted' => 'ETB ' . number_format($financial_summary['total_assets'], 2),
        'total_liabilities' => $financial_summary['total_liabilities'],
        'total_liabilities_formatted' => 'ETB ' . number_format($financial_summary['total_liabilities'], 2),
        'net_worth' => $financial_summary['net_worth'],
        'net_worth_formatted' => 'ETB ' . number_format($financial_summary['net_worth'], 2),
        'available_funds' => $financial_summary['available_funds'],
        'available_funds_formatted' => 'ETB ' . number_format($financial_summary['available_funds'], 2),
        'saved_funds' => $financial_summary['saved_funds'],
        'saved_funds_formatted' => 'ETB ' . number_format($financial_summary['saved_funds'], 2)
    ]
]);
?>