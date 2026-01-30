<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

// Check login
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

// Get request data
$data = json_decode(file_get_contents('php://input'), true);
$action = isset($data['action']) ? $data['action'] : '';

if ($action === 'update_profile') {
    // Update profile information
    $full_name = isset($data['full_name']) ? trim($data['full_name']) : '';
    $email = isset($data['email']) ? trim($data['email']) : '';
    $phone = isset($data['phone']) ? trim($data['phone']) : '';
    $password = isset($data['password']) ? $data['password'] : '';
    
    // Validate required fields
    if (empty($full_name) || empty($email) || empty($phone)) {
        echo json_encode([
            'success' => false,
            'error' => 'All fields are required'
        ]);
        exit();
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid email format'
        ]);
        exit();
    }
    
    // Check if password is provided for profile update
    if (empty($password)) {
        echo json_encode([
            'success' => false,
            'error' => 'Password is required to update profile'
        ]);
        exit();
    }
    
    // Verify current password
    $stmt = $db->prepare("SELECT password_hash FROM members WHERE member_id = ?");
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
    
    if (!password_verify($password, $member['password_hash'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Incorrect password'
        ]);
        exit();
    }
    
    // Check if email already exists for another member
    $stmt = $db->prepare("SELECT member_id FROM members WHERE email = ? AND member_id != ?");
    $stmt->bind_param("si", $email, $member_id);
    $stmt->execute();
    $email_check = $stmt->get_result();
    
    if ($email_check->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Email already in use by another account'
        ]);
        $stmt->close();
        exit();
    }
    $stmt->close();
    
    // Check if phone already exists for another member
    $stmt = $db->prepare("SELECT member_id FROM members WHERE phone_number = ? AND member_id != ?");
    $stmt->bind_param("si", $phone, $member_id);
    $stmt->execute();
    $phone_check = $stmt->get_result();
    
    if ($phone_check->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Phone number already in use by another account'
        ]);
        $stmt->close();
        exit();
    }
    $stmt->close();
    
    // Update profile
    $stmt = $db->prepare("UPDATE members SET full_name = ?, email = ?, phone_number = ? WHERE member_id = ?");
    $stmt->bind_param("sssi", $full_name, $email, $phone, $member_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to update profile'
        ]);
    }
    $stmt->close();
    
} elseif ($action === 'change_password') {
    // Change password
    $current_password = isset($data['current_password']) ? $data['current_password'] : '';
    $new_password = isset($data['new_password']) ? $data['new_password'] : '';
    $confirm_password = isset($data['confirm_password']) ? $data['confirm_password'] : '';
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        echo json_encode([
            'success' => false,
            'error' => 'All password fields are required'
        ]);
        exit();
    }
    
    if ($new_password !== $confirm_password) {
        echo json_encode([
            'success' => false,
            'error' => 'New passwords do not match'
        ]);
        exit();
    }
    
    // Password strength validation
    if (strlen($new_password) < 8) {
        echo json_encode([
            'success' => false,
            'error' => 'Password must be at least 8 characters long'
        ]);
        exit();
    }
    
    if (!preg_match('/[A-Za-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
        echo json_encode([
            'success' => false,
            'error' => 'Password must contain both letters and numbers'
        ]);
        exit();
    }
    
    // Verify current password
    $stmt = $db->prepare("SELECT password_hash FROM members WHERE member_id = ?");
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
    
    if (!password_verify($current_password, $member['password_hash'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Current password is incorrect'
        ]);
        exit();
    }
    
    // Check if new password is same as current
    if (password_verify($new_password, $member['password_hash'])) {
        echo json_encode([
            'success' => false,
            'error' => 'New password must be different from current password'
        ]);
        exit();
    }
    
    // Hash new password
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password
    $stmt = $db->prepare("UPDATE members SET password_hash = ? WHERE member_id = ?");
    $stmt->bind_param("si", $new_password_hash, $member_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to change password'
        ]);
    }
    $stmt->close();
    
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid action'
    ]);
}

$db->close();
?>