<?php
session_start();
require_once '../../config.php';

if (!isset($_SESSION['member_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = $_SESSION['member_id'];
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $reason = $_POST['reason'] ?? '';
    
    // Validate amount
    if ($amount < 10) {
        echo json_encode(['success' => false, 'error' => 'Minimum withdrawal is ETB 10']);
        exit();
    }
    
    $db = getDBConnection();
    
    // Start transaction
    $db->begin_transaction();
    
    try {
        // 1. Get account info with balance check
        $stmt = $db->prepare("
            SELECT account_id, current_balance 
            FROM accounts 
            WHERE member_id = ? 
            FOR UPDATE
        ");
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Account not found');
        }
        
        $account = $result->fetch_assoc();
        $account_id = $account['account_id'];
        $current_balance = floatval($account['current_balance']);
        $stmt->close();
        
        // 2. Check sufficient balance
        if ($amount > $current_balance) {
            throw new Exception('Insufficient balance. Available: ETB ' . $current_balance);
        }
        
        // 3. Record withdrawal transaction
        $stmt = $db->prepare("
            INSERT INTO transactions (account_id, transaction_type, amount, description) 
            VALUES (?, 'withdrawal', ?, ?)
        ");
        $description = "Withdrawal via " . ucfirst(str_replace('_', ' ', $method));
        if (!empty($reason)) {
            $description .= " - Reason: $reason";
        }
        $stmt->bind_param("ids", $account_id, $amount, $description);
        $stmt->execute();
        $stmt->close();
        
        // 4. Update account balance
        $stmt = $db->prepare("
            UPDATE accounts 
            SET current_balance = current_balance - ? 
            WHERE account_id = ?
        ");
        $stmt->bind_param("di", $amount, $account_id);
        $stmt->execute();
        $stmt->close();
        
        // 5. Commit transaction
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Withdrawal request submitted!',
            'new_balance' => getCurrentBalance($account_id, $db)
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    
    $db->close();
}
?>