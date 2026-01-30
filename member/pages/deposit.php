<?php
// deposit.php - Phase 1 (Database only)
require_once '../../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check login
if (!isset($_SESSION['member_id'])) {
    echo "<script>alert('Please login first'); window.location.href='index.html';</script>";
    exit();
}

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request");
}

// Get data
$amount = floatval($_POST['amount'] ?? 0);
$method = trim($_POST['method'] ?? '');

// Validation
if ($amount < 10) {
    die("<script>alert('Minimum deposit is ETB 10.00'); history.back();</script>");
}

if (!in_array($method, ['telebirr', 'cbe', 'mobile_money'])) {
    die("<script>alert('Invalid payment method'); history.back();</script>");
}

$member_id = $_SESSION['member_id'];

try {
    $db = getDBConnection();
    
    // 1. Get account
    $stmt = $db->prepare("SELECT account_id, current_balance FROM accounts WHERE member_id = ? LIMIT 1");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $account = $result->fetch_assoc();
    
    if (!$account) {
        die("<script>alert('Account not found'); history.back();</script>");
    }
    
    $old_balance = $account['current_balance'];
    $new_balance = $old_balance + $amount;
    
    // 2. Update balance
    $stmt = $db->prepare("UPDATE accounts SET current_balance = ? WHERE account_id = ?");
    $stmt->bind_param("di", $new_balance, $account['account_id']);
    $stmt->execute();
    
    // 3. Record transaction
    $description = "Deposit via " . ucfirst($method);
    $stmt = $db->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description) VALUES (?, 'deposit', ?, ?)");
    $stmt->bind_param("ids", $account['account_id'], $amount, $description);
    $stmt->execute();
    
    // 4. Update session
    $_SESSION['balance'] = $new_balance;
    
// Replace your deposit.php success alert with this:
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Successful</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        
        body {
            background: #0f172a;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .success-card {
            background: #1e293b;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            text-align: center;
            border: 1px solid #334155;
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 20px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        
        .success-icon i {
            font-size: 48px;
            color: white;
        }
        
        h1 {
            color: #f1f5f9;
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 700;
        }
        
        .subtitle {
            color: #94a3b8;
            font-size: 16px;
            margin-bottom: 30px;
        }
        
        .deposit-details {
            background: #0f172a;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: left;
            border: 1px solid #334155;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }
        
        .detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
            font-weight: 700;
            color: #10b981;
        }
        
        .detail-label {
            color: #cbd5e1;
            font-weight: 500;
        }
        
        .detail-value {
            color: #f8fafc;
            font-weight: 600;
        }
        
        .amount-highlight {
            font-size: 28px;
            color: #10b981;
            font-weight: 700;
            margin: 10px 0;
        }
        
        .countdown {
            background: rgba(59, 130, 246, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin: 30px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .countdown i {
            color: #60a5fa;
            font-size: 20px;
        }
        
        .countdown-text {
            color: #93c5fd;
            font-weight: 500;
        }
        
        #timer {
            font-weight: 700;
            color: #60a5fa;
            font-size: 18px;
            min-width: 25px;
        }
        
        .buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }
        
        .btn-secondary {
            background: #334155;
            color: #cbd5e1;
            border: 1px solid #475569;
        }
        
        .btn-secondary:hover {
            background: #475569;
            color: #f1f5f9;
        }
        
        .receipt-note {
            color: #94a3b8;
            font-size: 14px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed #475569;
        }
        
        .method-badge {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(59, 130, 246, 0.2);
            color: #60a5fa;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            margin-left: 8px;
        }
        
        @media (max-width: 480px) {
            .success-card {
                padding: 25px;
            }
            
            .buttons {
                flex-direction: column;
            }
            
            h1 {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1>Deposit Successful!</h1>
        <p class="subtitle">Funds added to your account</p>
        
        <div class="amount-highlight">
            ETB <?php echo number_format($amount, 2); ?>
        </div>
        
        <div class="deposit-details">
            <div class="detail-item">
                <span class="detail-label">Payment Method:</span>
                <span class="detail-value"><?php echo ucfirst($method); ?><span class="method-badge"><?php echo strtoupper($method); ?></span></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Previous Balance:</span>
                <span class="detail-value">ETB <?php echo number_format($old_balance, 2); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Deposit Amount:</span>
                <span class="detail-value" style="color: #10b981;">+ ETB <?php echo number_format($amount, 2); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">New Balance:</span>
                <span class="detail-value">ETB <?php echo number_format($new_balance, 2); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Transaction Time:</span>
                <span class="detail-value"><?php echo date('F j, Y g:i A'); ?></span>
            </div>
        </div>
        
        <div class="countdown">
            <i class="fas fa-clock"></i>
            <span class="countdown-text">Redirecting to dashboard in</span>
            <span id="timer">10</span>
            <span class="countdown-text">seconds</span>
        </div>
        
        <div class="buttons">
            <a href="../member.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Go to Dashboard
            </a>
        </div>
        
        <p class="receipt-note">
            <i class="fas fa-shield-alt"></i> This transaction is secured and recorded in your account history.
        </p>
    </div>
    
    <script>
        // Countdown timer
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
        
        // Option to cancel auto-redirect
        document.addEventListener('click', () => {
            clearInterval(countdown);
            timerElement.textContent = 'Stopped';
        });
        
        // Keyboard shortcut: Enter to go to dashboard
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                window.location.href = '../member.php';
            }
        });
        
        // Auto-print if needed
        if (window.location.search.includes('print=true')) {
            window.print();
        }
    </script>
</body>
</html>
<?php
$stmt->close();
$db->close();
exit();
    
    $stmt->close();
    $db->close();
    
} catch (Exception $e) {
    die("<script>alert('Error: " . addslashes($e->getMessage()) . "'); history.back();</script>");
}
?>