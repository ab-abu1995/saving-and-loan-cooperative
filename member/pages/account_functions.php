<?php
function generateAccountNumber($member_id, $db) {
    // Generate 8-digit number: Member ID + Random digits
    $base = str_pad($member_id, 4, '0', STR_PAD_LEFT); // First 4 digits from member_id
    $random = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT); // Last 4 random digits
    $account_number = $base . $random;
    
    // Check if it already exists (very unlikely but safe)
    $stmt = $db->prepare("SELECT account_id FROM accounts WHERE account_id = ?");
    $stmt->bind_param("s", $account_number);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        // If exists, generate new one recursively
        $stmt->close();
        return generateAccountNumber($member_id, $db);
    }
    
    $stmt->close();
    return $account_number;
}
?>