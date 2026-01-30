<?php
// transfer.php - Traditional form submission
require_once '../../config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check login
if (!isset($_SESSION['member_id'])) {
    echo "<script>alert('Please login first'); window.location.href='index.html';</script>";
    exit();
}

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("<script>alert('Invalid request'); window.location.href='dashboard.php';</script>");
}

// Get form data
$to_account_number = trim($_POST['account_number'] ?? '');
$amount = floatval($_POST['amount'] ?? 0);
$member_id = $_SESSION['member_id'];

// Validation
if (strlen($to_account_number) !== 8 || !is_numeric($to_account_number)) {
    die("<script>alert('Account number must be 8 digits'); history.back();</script>");
}

if ($amount < 10) {
    die("<script>alert('Minimum transfer amount is ETB 10.00'); history.back();</script>");
}

// Check if user is trying to transfer to themselves
if ($to_account_number === ($_SESSION['account_number'] ?? '')) {
    die("<script>alert('Cannot transfer to your own account'); history.back();</script>");
}

try {
    $db = getDBConnection();
    
    // Start transaction
    $db->begin_transaction();
    
    // 1. Get sender's account info
    $stmt = $db->prepare("
        SELECT a.account_id, a.current_balance, a.account_number 
        FROM accounts a 
        WHERE a.member_id = ? 
        LIMIT 1
    ");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $sender_account = $result->fetch_assoc();
    
    if (!$sender_account) {
        throw new Exception('Your account not found');
    }
    
    // 2. Check if sender has enough balance
    if ($sender_account['current_balance'] < $amount) {
        $available = number_format($sender_account['current_balance'], 2);
        throw new Exception("Insufficient balance. Available: ETB $available");
    }
    
    // 3. Find recipient account
    $stmt = $db->prepare("
        SELECT a.account_id, a.member_id, a.current_balance, m.full_name 
        FROM accounts a 
        JOIN members m ON a.member_id = m.member_id 
        WHERE a.account_number = ? 
        AND a.account_status = 'active'
        LIMIT 1
    ");
    $stmt->bind_param("s", $to_account_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $recipient_account = $result->fetch_assoc();
    
    if (!$recipient_account) {
        throw new Exception('Recipient account not found or inactive');
    }
    
    // 4. Calculate new balances
    $sender_new_balance = $sender_account['current_balance'] - $amount;
    $recipient_new_balance = $recipient_account['current_balance'] + $amount;
    
    // 5. Update sender's balance
    $stmt = $db->prepare("
        UPDATE accounts 
        SET current_balance = ? 
        WHERE account_id = ?
    ");
    $stmt->bind_param("di", $sender_new_balance, $sender_account['account_id']);
    $stmt->execute();
    
    // 6. Update recipient's balance
    $stmt = $db->prepare("
        UPDATE accounts 
        SET current_balance = ? 
        WHERE account_id = ?
    ");
    $stmt->bind_param("di", $recipient_new_balance, $recipient_account['account_id']);
    $stmt->execute();
    
    // 7. Record sender's transaction (outgoing)
    $sender_desc = "Transfer to " . $recipient_account['full_name'] . " (Acct: " . $to_account_number . ")";
    $stmt = $db->prepare("
        INSERT INTO transactions (account_id, transaction_type, amount, description) 
        VALUES (?, 'transfer_out', ?, ?)
    ");
    $stmt->bind_param("ids", $sender_account['account_id'], $amount, $sender_desc);
    $stmt->execute();
    
    // 8. Record recipient's transaction (incoming)
    $recipient_desc = "Transfer from " . ($_SESSION['full_name'] ?? 'Member') . " (Acct: " . $sender_account['account_number'] . ")";
    $stmt = $db->prepare("
        INSERT INTO transactions (account_id, transaction_type, amount, description) 
        VALUES (?, 'transfer_in', ?, ?)
    ");
    $stmt->bind_param("ids", $recipient_account['account_id'], $amount, $recipient_desc);
    $stmt->execute();
    
    // 9. Update session balance
    $_SESSION['balance'] = $sender_new_balance;
    
    // Commit transaction
    $db->commit();
    
// Display beautiful success page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Successful</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: linear-gradient(135deg, #09050cff 0%, #764ba2 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .success-card { background: white; border-radius: 20px; padding: 40px; max-width: 500px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); text-align: center; }
        .success-icon { width: 100px; height: 100px; background: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 30px; }
        .success-icon i { font-size: 48px; color: white; }
        h1 { color: #1f2937; font-size: 32px; margin-bottom: 10px; }
        .transfer-details { background: #f8fafc; border-radius: 12px; padding: 25px; margin: 30px 0; text-align: left; }
        .detail-item { display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #e5e7eb; }
        .detail-item:last-child { border-bottom: none; font-weight: 700; color: #059669; }
        .countdown { background: #f0f9ff; border-radius: 10px; padding: 15px; margin: 30px 0; }
        .buttons { display: flex; gap: 15px; margin-top: 20px; }
        .btn { flex: 1; padding: 15px; border: none; border-radius: 10px; font-size: 16px; cursor: pointer; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-primary:hover { background: #2563eb; }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1>Transfer Successful!</h1>
        <p>Your funds have been transferred securely</p>
        
        <div class="transfer-details">
            <div class="detail-item">
                <span>To Account:</span>
                <span><?php echo htmlspecialchars($to_account_number); ?></span>
            </div>
            <div class="detail-item">
                <span>Recipient Name:</span>
                <span><?php echo htmlspecialchars($recipient_account['full_name']); ?></span>
            </div>
            <div class="detail-item">
                <span>Amount:</span>
                <span>ETB <?php echo number_format($amount, 2); ?></span>
            </div>
            <div class="detail-item">
                <span>New Balance:</span>
                <span>ETB <?php echo number_format($sender_new_balance, 2); ?></span>
            </div>
        </div>
        
        <div class="countdown">
            Redirecting to dashboard in <span id="timer">10</span> seconds...
        </div>
        
        <div class="buttons">
            <a href="../member.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Go to Dashboard Now
            </a>
        </div>
    </div>
    
    <script>
        let seconds = 10;
        const timerElement = document.getElementById('timer');
        
        const countdown = setInterval(() => {
            seconds--;
            timerElement.textContent = seconds;
            
            if (seconds <= 0) {
                clearInterval(countdown);
                window.location.href = '../member.php';
            }
        }, 1000);
    </script>
</body>
</html>
<?php

    
    $stmt->close();
    $db->close();
    
} catch (Exception $e) {
    // Rollback on error
    if (isset($db) && method_exists($db, 'rollback')) {
        $db->rollback();
    }
    
// Display error page
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Transfer Failed</title>
    <style>
        body { font-family: Arial; background: #fff5f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .error-box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center; max-width: 400px; border-left: 5px solid red; }
        .error-icon { color: red; font-size: 50px; margin-bottom: 20px; }
        h2 { color: #333; margin-bottom: 10px; }
        .error-detail { color: #666; margin: 20px 0; padding: 15px; background: #fef2f2; border-radius: 5px; }
        .back-btn { background: red; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="error-box">
        <div class="error-icon">✗</div>
        <h2>Transfer Failed</h2>
        <div class="error-detail"><?php echo htmlspecialchars($e->getMessage()); ?></div>
        <button class="back-btn" onclick="history.back()">Go Back & Try Again</button>
    </div>
</body>
</html>
<?php
exit();
}

exit();
?>