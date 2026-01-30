<?php
require_once 'config.php';

// Start session at the beginning
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Simple validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email address is required";
    }
    
    if (empty($phone) || strlen($phone) < 10) {
        $errors[] = "Valid phone number is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    if (!empty($confirm_password) && $password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($errors)) {
        $db = getDBConnection();
        
        // Check if phone already exists
        $check_stmt = $db->prepare("SELECT member_id FROM members WHERE phone_number = ?");
        $check_stmt->bind_param("s", $phone);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $errors[] = "Phone number already registered";
            $check_stmt->close();
            $db->close();
        } else {
            $check_stmt->close();
            
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new member
            $insert_stmt = $db->prepare("INSERT INTO members (full_name, email, phone_number, password_hash) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("ssss", $full_name, $email, $phone, $password_hash);
            
            if ($insert_stmt->execute()) {
                // Get the new member ID
                $member_id = $insert_stmt->insert_id;
                $insert_stmt->close();
                
                // Generate account number
                require_once 'member/pages/account_functions.php';
                $account_number = generateAccountNumber($member_id, $db);
                
                // Create savings account for new member
                $account_stmt = $db->prepare("INSERT INTO accounts (member_id, account_number, account_type, current_balance) VALUES (?, ?, 'savings', 0.00)");
                $account_stmt->bind_param("is", $member_id, $account_number);
                
                if ($account_stmt->execute()) {
                    // Account created successfully
                    $account_stmt->close();
                    
                    // Set session variables
                    $_SESSION['member_id'] = $member_id;
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['phone'] = $phone;
                    $_SESSION['email'] = $email;
                    $_SESSION['account_number'] = $account_number;
                    
                    $db->close();
                    
                    // Redirect to member page
                    header("Location: member/member.php");
                    exit();
                } else {
                    $account_stmt->close();
                    $errors[] = "Account creation failed. Please contact support.";
                }
            } else {
                $insert_stmt->close();
                $errors[] = "Registration failed. Please try again.";
            }
            
            $db->close();
        }
    }
    
    // If there are errors, redirect back with error messages
    if (!empty($errors)) {
        $error_string = implode(', ', $errors);
        header("Location: index.html?signup_error=" . urlencode($error_string) . "&show=signup");
        exit();
    }
} else {
    // If not POST request, redirect to home
    header("Location: index.html");
    exit();
}
?>