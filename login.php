<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $phone = trim($_POST['memberId'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Simple validation
    $errors = [];
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    if (empty($errors)) {
        $db = getDBConnection();
        
        // Get user by phone number
        $stmt = $db->prepare("SELECT member_id, full_name, phone_number, email, password_hash FROM members WHERE phone_number = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $stmt->store_result();
        
        // Check if user exists
        if ($stmt->num_rows === 1) {
            // Bind results
            $stmt->bind_result($member_id, $full_name, $phone_number, $email, $password_hash);
            $stmt->fetch();
            
            // Verify password
            if ($password_hash && password_verify($password, $password_hash)) {
                // Login successful
                $_SESSION['member_id'] = $member_id;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['phone'] = $phone_number;
                $_SESSION['email'] = $email;
                
                // Close statement and connection
                $stmt->close();
                $db->close();
                
                // Redirect to member page
                header("Location: member/member.php");
                exit();
            } else {
                $errors[] = "Invalid password";
            }
        } else {
            $errors[] = "Phone number not found";
        }
        
        $stmt->close();
        $db->close();
    }
    
    // If there are errors, redirect back with error messages
    if (!empty($errors)) {
        $error_string = implode(', ', $errors);
        header("Location: index.html?login_error=" . urlencode($error_string) . "&show=login");
        exit();
    }
} else {
    // If not POST request, redirect to home
    header("Location: index.html");
    exit();
}
?>