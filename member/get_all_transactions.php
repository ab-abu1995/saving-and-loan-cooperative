<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Check login
if (!isset($_SESSION['member_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$member_id = $_SESSION['member_id'];
$db = getDBConnection();

if ($db->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

// Get pagination parameters
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$offset = ($page - 1) * $limit;

// Get filter parameters
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';

// Base query
$where_conditions = ["t.account_id IN (SELECT account_id FROM accounts WHERE member_id = ?)"];
$params = ["i", $member_id];
$param_values = [$member_id];

// Add type filter
if ($type_filter && in_array($type_filter, ['deposit', 'withdrawal', 'transfer', 'loan', 'interest'])) {
    $where_conditions[] = "t.transaction_type = ?";
    $params[0] .= "s";
    $param_values[] = $type_filter;
}

// Add search filter
if ($search) {
    $where_conditions[] = "(t.description LIKE ? OR t.transaction_type LIKE ?)";
    $params[0] .= "ss";
    $search_term = "%$search%";
    $param_values[] = $search_term;
    $param_values[] = $search_term;
}

// Add status filter (assuming all are completed for now)
// In real scenario, you might have a status column in transactions table
if ($status_filter) {
    // This is a placeholder - adjust based on your actual database structure
    $where_conditions[] = "1=1"; // Placeholder
}

// Add date filter
$current_date = date('Y-m-d');
switch($date_filter) {
    case 'today':
        $where_conditions[] = "DATE(t.transaction_date) = ?";
        $params[0] .= "s";
        $param_values[] = $current_date;
        break;
    case 'week':
        $where_conditions[] = "t.transaction_date >= DATE_SUB(?, INTERVAL 7 DAY)";
        $params[0] .= "s";
        $param_values[] = $current_date;
        break;
    case 'month':
        $where_conditions[] = "t.transaction_date >= DATE_SUB(?, INTERVAL 30 DAY)";
        $params[0] .= "s";
        $param_values[] = $current_date;
        break;
    case 'year':
        $where_conditions[] = "YEAR(t.transaction_date) = YEAR(?)";
        $params[0] .= "s";
        $param_values[] = $current_date;
        break;
    // 'all' shows all transactions
}

// Build WHERE clause
$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM transactions t $where_clause";
$count_stmt = $db->prepare($count_sql);

if ($params[0]) {
    $count_stmt->bind_param($params[0], ...$param_values);
}

$count_stmt->execute();
$count_result = $count_stmt->get_result()->fetch_assoc();
$total_transactions = $count_result['total'];
$total_pages = ceil($total_transactions / $limit);
$count_stmt->close();

// Get transactions with account info
$sql = "
    SELECT 
        t.transaction_id,
        t.transaction_type,
        t.amount,
        t.description,
        t.transaction_date,
        DATE_FORMAT(t.transaction_date, '%b %d, %Y') as formatted_date,
        DATE_FORMAT(t.transaction_date, '%h:%i %p') as formatted_time,
        a.account_number,
        a.account_type,
        CONCAT('TRX-', LPAD(t.transaction_id, 6, '0')) as reference_number,
        CASE 
            WHEN t.transaction_type IN ('deposit', 'credit', 'interest') THEN 'deposit'
            WHEN t.transaction_type IN ('withdrawal', 'debit', 'payment') THEN 'withdrawal'
            ELSE 'transfer'
        END as display_type
    FROM transactions t
    JOIN accounts a ON t.account_id = a.account_id
    $where_clause
    ORDER BY t.transaction_date DESC
    LIMIT ? OFFSET ?
";

// Add limit and offset to params
$params[0] .= "ii";
$param_values[] = $limit;
$param_values[] = $offset;

$stmt = $db->prepare($sql);
$stmt->bind_param($params[0], ...$param_values);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = [
        'id' => $row['transaction_id'],
        'type' => $row['transaction_type'],
        'display_type' => $row['display_type'],
        'amount' => floatval($row['amount']),
        'description' => $row['description'],
        'date' => $row['transaction_date'],
        'formatted_date' => $row['formatted_date'],
        'formatted_time' => $row['formatted_time'],
        'account_number' => $row['account_number'],
        'account_type' => $row['account_type'],
        'reference' => $row['reference_number'],
        'status' => 'completed' // Default status
    ];
}
$stmt->close();

// Get summary statistics
$summary_sql = "
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN t.transaction_type IN ('deposit', 'credit', 'interest') THEN 1 ELSE 0 END) as deposit_count,
        SUM(CASE WHEN t.transaction_type IN ('withdrawal', 'debit', 'payment') THEN 1 ELSE 0 END) as withdrawal_count,
        SUM(CASE WHEN t.transaction_type IN ('deposit', 'credit', 'interest') THEN t.amount ELSE 0 END) as total_deposits,
        SUM(CASE WHEN t.transaction_type IN ('withdrawal', 'debit', 'payment') THEN ABS(t.amount) ELSE 0 END) as total_withdrawals
    FROM transactions t
    JOIN accounts a ON t.account_id = a.account_id
    WHERE a.member_id = ?
    AND YEAR(t.transaction_date) = YEAR(NOW())
";

$summary_stmt = $db->prepare($summary_sql);
$summary_stmt->bind_param("i", $member_id);
$summary_stmt->execute();
$summary_result = $summary_stmt->get_result()->fetch_assoc();
$summary_stmt->close();

$db->close();

// Response
echo json_encode([
    'success' => true,
    'transactions' => $transactions,
    'pagination' => [
        'current_page' => $page,
        'total_pages' => $total_pages,
        'total_items' => $total_transactions,
        'items_per_page' => $limit,
        'has_prev' => $page > 1,
        'has_next' => $page < $total_pages
    ],
    'summary' => [
        'total_transactions' => intval($summary_result['total_count'] ?? 0),
        'total_deposits' => floatval($summary_result['total_deposits'] ?? 0),
        'total_withdrawals' => floatval($summary_result['total_withdrawals'] ?? 0),
        'deposit_count' => intval($summary_result['deposit_count'] ?? 0),
        'withdrawal_count' => intval($summary_result['withdrawal_count'] ?? 0)
    ],
    'filters' => [
        'type' => $type_filter,
        'search' => $search,
        'status' => $status_filter,
        'date' => $date_filter
    ]
]);
?>