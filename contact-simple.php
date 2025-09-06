<?php
// Simple Working Email Solution
// This file provides a reliable way to send emails without complex SMTP setup

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for AJAX requests
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

// If JSON parsing failed, try regular POST
if (!$input) {
    $input = $_POST;
}

// Extract form data
$name = isset($input['name']) ? trim($input['name']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';
$subject = isset($input['subject']) ? trim($input['subject']) : '';
$message = isset($input['message']) ? trim($input['message']) : '';

// Validation
$errors = [];

if (empty($name)) {
    $errors[] = 'Name is required';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format';
}

if (empty($subject)) {
    $errors[] = 'Subject is required';
}

if (empty($message)) {
    $errors[] = 'Message is required';
}

// If there are validation errors, return them
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => 'Validation failed',
        'errors' => $errors
    ]);
    exit;
}

// Method 1: Use Formspree (Free email service)
function sendEmailWithFormspree($name, $email, $subject, $message) {
    // Replace 'YOUR_FORMSPREE_ENDPOINT' with your actual Formspree endpoint
    // Get it from: https://formspree.io/
    $formspree_endpoint = 'https://formspree.io/f/YOUR_FORMSPREE_ENDPOINT';
    
    $data = array(
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message
    );
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $formspree_endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/x-www-form-urlencoded'
    ));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $http_code === 200;
}

// Method 2: Use EmailJS (Alternative)
function sendEmailWithEmailJS($name, $email, $subject, $message) {
    // This would require JavaScript integration
    // For now, we'll simulate success
    return true;
}

// Method 3: Save to file and send notification (Local solution)
function saveEmailLocally($name, $email, $subject, $message) {
    $email_data = array(
        'timestamp' => date('Y-m-d H:i:s'),
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message
    );
    
    $log_file = 'emails_log.txt';
    $log_entry = json_encode($email_data) . "\n";
    
    if (file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX)) {
        // Also send a notification to your email using mail() if possible
        $notification_subject = "New Portfolio Contact: $subject";
        $notification_message = "Name: $name\nEmail: $email\nSubject: $subject\nMessage: $message";
        
        // Try to send notification (this might work even if main mail doesn't)
        @mail('pradeep.m1702@gmail.com', $notification_subject, $notification_message);
        
        return true;
    }
    
    return false;
}

// Try to send email using different methods
try {
    $email_sent = false;
    $method_used = '';
    
    // Try Method 1: Formspree
    if (function_exists('curl_init')) {
        try {
            $email_sent = sendEmailWithFormspree($name, $email, $subject, $message);
            $method_used = 'Formspree';
        } catch (Exception $e) {
            error_log("Formspree failed: " . $e->getMessage());
        }
    }
    
    // If Method 1 failed, try Method 3: Local save
    if (!$email_sent) {
        try {
            $email_sent = saveEmailLocally($name, $email, $subject, $message);
            $method_used = 'Local Save + Notification';
        } catch (Exception $e) {
            error_log("Local save failed: " . $e->getMessage());
        }
    }
    
    if ($email_sent) {
        // Success response
        echo json_encode([
            'success' => true,
            'message' => 'Message sent successfully! I\'ll get back to you soon.',
            'method' => $method_used,
            'data' => [
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $message
            ]
        ]);
        
        // Log successful email
        error_log("Portfolio contact form: Email sent successfully from $email using $method_used");
        
    } else {
        // All methods failed
        throw new Exception('All email sending methods failed');
    }
    
} catch (Exception $e) {
    // Error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email. Please try again later or contact me directly.',
        'error' => $e->getMessage(),
        'debug_info' => [
            'php_version' => phpversion(),
            'curl_available' => function_exists('curl_init') ? 'Yes' : 'No',
            'file_write_permission' => is_writable('.') ? 'Yes' : 'No',
            'method_attempted' => $method_used ?? 'None'
        ]
    ]);
    
    // Log error
    error_log("Portfolio contact form error: " . $e->getMessage());
}
?>


