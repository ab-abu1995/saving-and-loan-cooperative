<?php
// deposit_to_savings.php
require_once '../../config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check login
if (!isset($_SESSION['member_id'])) {
    die("<script>alert('Please login first'); window.location.href='index.html';</script>");
}

// Only process POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("<script>alert('Invalid request'); window.location.href='savings.php';</script>");
}

// Get form data
$amount = floatval($_POST['amount'] ?? 0);
$member_id = $_SESSION['member_id'];

// Validation
if ($amount < 10) {
    die("<script>alert('Minimum deposit to savings is ETB 10.00'); history.back();</script>");
}

try {
    $db = getDBConnection();
    $db->begin_transaction();
    
    // 1. Get member's account info
    $stmt = $db->prepare("
        SELECT a.account_id, a.current_balance 
        FROM accounts a 
        WHERE a.member_id = ? 
        LIMIT 1
    ");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $account = $result->fetch_assoc();
    
    if (!$account) {
        throw new Exception('Account not found');
    }
    
    $account_id = $account['account_id'];
    $old_account_balance = $account['current_balance'];
    
    // 2. Check if has enough balance
    if ($old_account_balance < $amount) {
        throw new Exception("Insufficient account balance. Available: ETB " . number_format($old_account_balance, 2));
    }
    
    // 3. Get or create savings account (first savings goal)
    $stmt = $db->prepare("
        SELECT savings_id, savings_name, current_amount 
        FROM savings 
        WHERE account_id = ? 
        AND status = 'active'
        ORDER BY created_at 
        LIMIT 1
    ");
    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $savings = $result->fetch_assoc();
    
    $savings_id = null;
    $old_savings_balance = 0;
    $savings_name = "General Savings";
    
    if (!$savings) {
        // Create default savings if doesn't exist
        $stmt = $db->prepare("
            INSERT INTO savings (account_id, savings_name, target_amount, start_date, status) 
            VALUES (?, 'General Savings', 1000000.00, CURDATE(), 'active')
        ");
        // FIX: Removed extra parameter 'General Savings' - it's already in the SQL
        $stmt->bind_param("i", $account_id);
        $stmt->execute();
        $savings_id = $stmt->insert_id;
    } else {
        $savings_id = $savings['savings_id'];
        $old_savings_balance = $savings['current_amount'];
        $savings_name = $savings['savings_name'];
    }
    
    // 4. Update account balance (deduct)
    $new_account_balance = $old_account_balance - $amount;
    
    $stmt = $db->prepare("
        UPDATE accounts 
        SET current_balance = ? 
        WHERE account_id = ?
    ");
    $stmt->bind_param("di", $new_account_balance, $account_id);
    $stmt->execute();
    
    // 5. Update savings balance (add)
    $new_savings_balance = $old_savings_balance + $amount;
    
    $stmt = $db->prepare("
        UPDATE savings 
        SET current_amount = ? 
        WHERE savings_id = ?
    ");
    $stmt->bind_param("di", $new_savings_balance, $savings_id);
    $stmt->execute();
    
    // 6. Record transaction (from account to savings)
    $description = "Deposit to savings: " . $savings_name;
    $stmt = $db->prepare("
        INSERT INTO transactions (account_id, transaction_type, amount, description) 
        VALUES (?, 'savings_deposit', ?, ?)
    ");
    $stmt->bind_param("ids", $account_id, $amount, $description);
    $stmt->execute();
    
    // 7. Update session balance
    $_SESSION['balance'] = $new_account_balance;
    
    // 8. Commit transaction
    $db->commit();
    
    // Display success page
    showSuccessPage($amount, $old_account_balance, $new_account_balance, 
                   $old_savings_balance, $new_savings_balance, $savings_name);
    
    $stmt->close();
    $db->close();
    
} catch (Exception $e) {
    // Rollback on error
    if (isset($db) && method_exists($db, 'rollback')) {
        @$db->rollback();
    }
    
    // Show error
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Deposit Failed</title>
        <style>
            body { font-family: Arial; background: #fff5f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
            .error-box { background: white; padding: 40px; border-radius: 10px; text-align: center; max-width: 400px; border-left: 5px solid red; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
            .error-icon { color: red; font-size: 60px; margin-bottom: 20px; }
            h2 { color: #333; margin-bottom: 15px; }
            .error-detail { color: #666; margin: 20px 0; padding: 15px; background: #fef2f2; border-radius: 5px; }
            .back-btn { background: red; color: white; border: none; padding: 12px 30px; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 10px; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <div class="error-icon">✗</div>
            <h2>Deposit Failed</h2>
            <div class="error-detail"><?php echo htmlspecialchars($e->getMessage()); ?></div>
            <button class="back-btn" onclick="history.back()">Go Back & Try Again</button>
        </div>
    </body>
    </html>
    <?php
    exit();
}

function showSuccessPage($amount, $old_account_balance, $new_account_balance, 
                        $old_savings_balance, $new_savings_balance, $savings_name) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Deposit Successful</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
            body { background: linear-gradient(135deg, #05070eff 0%, #764ba2 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
            .success-card { background: white; border-radius: 20px; padding: 40px; max-width: 500px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); text-align: center; }
            .success-icon { width: 100px; height: 100px; background: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 30px; }
            .success-icon i { font-size: 48px; color: white; }
            h1 { color: #1f2937; font-size: 32px; margin-bottom: 10px; }
            .subtitle { color: #6b7280; font-size: 16px; margin-bottom: 30px; }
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
            
            <h1>Deposit to Savings Successful!</h1>
            <p class="subtitle">Funds transferred from your account to savings</p>
            
            <div class="transfer-details">
                <div class="detail-item">
                    <span>To Savings:</span>
                    <span><?php echo htmlspecialchars($savings_name); ?></span>
                </div>
                <div class="detail-item">
                    <span>Amount Transferred:</span>
                    <span>ETB <?php echo number_format($amount, 2); ?></span>
                </div>
                <div class="detail-item">
                    <span>Old Account Balance:</span>
                    <span>ETB <?php echo number_format($old_account_balance, 2); ?></span>
                </div>
                <div class="detail-item">
                    <span>New Account Balance:</span>
                    <span>ETB <?php echo number_format($new_account_balance, 2); ?></span>
                </div>
                <div class="detail-item">
                    <span>Old Savings Balance:</span>
                    <span>ETB <?php echo number_format($old_savings_balance, 2); ?></span>
                </div>
                <div class="detail-item">
                    <span>New Savings Balance:</span>
                    <span>ETB <?php echo number_format($new_savings_balance, 2); ?></span>
                </div>
                <div class="detail-item">
                    <span>Transaction Date:</span>
                    <span><?php echo date('F j, Y g:i A'); ?></span>
                </div>
            </div>
            
            <div class="countdown">
                Redirecting to savings page in <span id="timer">10</span> seconds...
            </div>
            
            <div class="buttons">
                <a href="../member.php" class="btn btn-primary">
                    <i class="fas fa-piggy-bank"></i> Go to Savings Page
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
}
?>