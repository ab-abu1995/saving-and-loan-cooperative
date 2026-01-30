<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ============================
   1. CHECK LOGIN
============================ */
if (!isset($_SESSION['member_id'])) {
    header("Location: index.html?show=login");
    exit();
}

/* ============================
   2. LOAD ACCOUNT INFO (ONCE)
============================ */
if (!isset($_SESSION['account_number'])) {

    $db = getDBConnection();
    if ($db->connect_error) {
        die("Database connection failed");
    }

    $stmt = $db->prepare("
        SELECT 
            a.account_id,
            a.account_number,
            a.account_type,
            a.current_balance,
            a.account_status
        FROM accounts a
        WHERE a.member_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("i", $_SESSION['member_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $account = $result->fetch_assoc();

        $_SESSION['account_id']     = $account['account_id'];
        $_SESSION['account_number'] = $account['account_number'];
        $_SESSION['account_type']   = $account['account_type'];
        $_SESSION['balance']        = $account['current_balance'];
        $_SESSION['account_status'] = $account['account_status'];
    } else {
        // Member exists but no account yet
        $_SESSION['account_number'] = null;
        $_SESSION['account_status'] = 'inactive';
    }

    $stmt->close();
    $db->close();
}

/* ============================
   3. OPTIONAL AJAX MEMBER INFO
============================ */
if (isset($_GET['ajax']) && $_GET['ajax'] === 'true') {
    header('Content-Type: application/json');
    echo json_encode([
        'member_id' => $_SESSION['member_id'],
        'full_name' => $_SESSION['full_name'] ?? null,
        'email'     => $_SESSION['email'] ?? null,
        'phone'     => $_SESSION['phone'] ?? null,
        'account' => [
            'account_number' => $_SESSION['account_number'],
            'account_type'   => $_SESSION['account_type'] ?? null,
            'balance'        => $_SESSION['balance'] ?? 0,
            'account_status' => $_SESSION['account_status']
        ]
    ]);
    exit();
}
