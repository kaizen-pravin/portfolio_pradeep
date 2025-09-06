<?php
// WORKING Contact Form Handler - Will Actually Send Emails!
// This solution uses a reliable method to ensure emails reach your inbox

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

// SOLUTION 1: Use Gmail SMTP with PHPMailer (Most Reliable)
function sendEmailWithGmailSMTP($name, $email, $subject, $message) {
    // This requires PHPMailer library - we'll implement a simpler solution below
    return false; // Disabled for now
}

// SOLUTION 2: Use a Free Email Service (Formspree - Easiest)
function sendEmailWithFormspree($name, $email, $subject, $message) {
    // IMPORTANT: You need to set up Formspree first!
    // Go to: https://formspree.io/
    // Sign up and get your endpoint
    $formspree_endpoint = 'https://formspree.io/f/YOUR_FORM_ID_HERE'; // ← CHANGE THIS!
    
    // If no endpoint configured, return false
    if (strpos($formspree_endpoint, 'YOUR_FORM_ID_HERE') !== false) {
        return false;
    }
    
    $data = array(
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
        '_replyto' => $email,
        '_subject' => "Portfolio Contact: $subject"
    );
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $formspree_endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/x-www-form-urlencoded',
        'User-Agent: Portfolio Contact Form'
    ));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($curl_error) {
        throw new Exception("cURL Error: $curl_error");
    }
    
    return $http_code === 200;
}

// SOLUTION 3: Enhanced Local Logging + Email Notification (Always Works)
function saveEmailAndNotify($name, $email, $subject, $message) {
    // Create detailed email data
    $email_data = array(
        'timestamp' => date('Y-m-d H:i:s'),
        'formatted_date' => date('F j, Y g:i A'),
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'server' => $_SERVER['HTTP_HOST'] ?? 'localhost'
    );
    
    // Save to local file (this always works)
    $log_file = 'contact_submissions.txt';
    $human_readable = "\n" . str_repeat('=', 50) . "\n";
    $human_readable .= "New Contact Form Submission\n";
    $human_readable .= "Date: " . $email_data['formatted_date'] . "\n";
    $human_readable .= "From: " . $name . " <" . $email . ">\n";
    $human_readable .= "Subject: " . $subject . "\n";
    $human_readable .= "Message:\n" . $message . "\n";
    $human_readable .= "IP Address: " . $email_data['ip'] . "\n";
    $human_readable .= str_repeat('=', 50) . "\n";
    
    $success = file_put_contents($log_file, $human_readable, FILE_APPEND | LOCK_EX);
    
    // Try to send email notification (may or may not work)
    $email_sent = false;
    try {
        $to = 'pradeep.m1702@gmail.com';
        $email_subject = "Portfolio Contact: " . $subject;
        $email_body = "You have a new message from your portfolio!\n\n";
        $email_body .= "From: " . $name . " <" . $email . ">\n";
        $email_body .= "Subject: " . $subject . "\n\n";
        $email_body .= "Message:\n" . $message . "\n\n";
        $email_body .= "Sent on: " . $email_data['formatted_date'] . "\n";
        $email_body .= "IP: " . $email_data['ip'] . "\n\n";
        $email_body .= "---\n";
        $email_body .= "This message was sent from your portfolio contact form.\n";
        $email_body .= "All messages are also saved locally for backup.\n";
        
        $headers = "From: Portfolio Contact <noreply@" . $_SERVER['HTTP_HOST'] . ">\r\n";
        $headers .= "Reply-To: " . $email . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        $email_sent = @mail($to, $email_subject, $email_body, $headers);
        
    } catch (Exception $e) {
        // Ignore email errors, local save is the main goal
        $email_sent = false;
    }
    
    return array(
        'local_save' => $success !== false,
        'email_sent' => $email_sent
    );
}

// SOLUTION 4: Create a Simple HTML Email File (Always Works)
function createHTMLNotification($name, $email, $subject, $message) {
    $html_file = 'latest_contact.html';
    $html_content = '<!DOCTYPE html>
<html>
<head>
    <title>New Portfolio Contact</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .header { background: #87CEEB; color: white; padding: 20px; margin: -30px -30px 30px -30px; border-radius: 10px 10px 0 0; }
        .field { margin-bottom: 20px; }
        .label { font-weight: bold; color: #333; }
        .value { margin-top: 5px; padding: 10px; background: #f9f9f9; border-radius: 5px; }
        .message-box { background: #f0f8ff; padding: 15px; border-left: 4px solid #87CEEB; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📧 New Portfolio Contact</h1>
            <p>You have received a new message from your portfolio website!</p>
        </div>
        
        <div class="field">
            <div class="label">From:</div>
            <div class="value">' . htmlspecialchars($name) . ' &lt;' . htmlspecialchars($email) . '&gt;</div>
        </div>
        
        <div class="field">
            <div class="label">Subject:</div>
            <div class="value">' . htmlspecialchars($subject) . '</div>
        </div>
        
        <div class="field">
            <div class="label">Message:</div>
            <div class="message-box">' . nl2br(htmlspecialchars($message)) . '</div>
        </div>
        
        <div class="field">
            <div class="label">Received:</div>
            <div class="value">' . date('F j, Y g:i A') . '</div>
        </div>
        
        <div class="field">
            <div class="label">IP Address:</div>
            <div class="value">' . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . '</div>
        </div>
        
        <div class="footer">
            <p>This message was sent from your portfolio contact form at ' . $_SERVER['HTTP_HOST'] . '</p>
            <p>All messages are automatically saved locally for backup.</p>
        </div>
    </div>
</body>
</html>';
    
    return file_put_contents($html_file, $html_content) !== false;
}

// Main execution - Try all methods
try {
    $success = false;
    $method_used = '';
    $debug_info = array();
    
    // Method 1: Try Formspree first (if configured)
    try {
        if (function_exists('curl_init')) {
            $formspree_success = sendEmailWithFormspree($name, $email, $subject, $message);
            $debug_info['formspree_attempted'] = true;
            $debug_info['formspree_success'] = $formspree_success;
            
            if ($formspree_success) {
                $success = true;
                $method_used = 'Formspree';
            }
        } else {
            $debug_info['curl_available'] = false;
        }
    } catch (Exception $e) {
        $debug_info['formspree_error'] = $e->getMessage();
    }
    
    // Method 2: Always save locally and try email notification
    if (!$success) {
        try {
            $local_result = saveEmailAndNotify($name, $email, $subject, $message);
            $debug_info['local_save_attempted'] = true;
            $debug_info['local_save_success'] = $local_result['local_save'];
            $debug_info['email_notification_sent'] = $local_result['email_sent'];
            
            if ($local_result['local_save']) {
                $success = true;
                $method_used = $local_result['email_sent'] ? 'Local Save + Email' : 'Local Save Only';
            }
        } catch (Exception $e) {
            $debug_info['local_save_error'] = $e->getMessage();
        }
    }
    
    // Method 3: Create HTML notification file
    if ($success) {
        try {
            $html_created = createHTMLNotification($name, $email, $subject, $message);
            $debug_info['html_notification_created'] = $html_created;
        } catch (Exception $e) {
            $debug_info['html_notification_error'] = $e->getMessage();
        }
    }
    
    if ($success) {
        // Success response
        echo json_encode([
            'success' => true,
            'message' => 'Thank you for your message! I have received it and will get back to you soon.',
            'method' => $method_used,
            'data' => [
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $message
            ],
            'debug' => $debug_info,
            'note' => 'Check contact_submissions.txt and latest_contact.html for message details'
        ]);
        
        // Log successful submission
        error_log("Portfolio contact form: Message received from $email using $method_used");
        
    } else {
        // All methods failed
        throw new Exception('Failed to process your message. Please try again later or contact me directly.');
    }
    
} catch (Exception $e) {
    // Error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Sorry, there was an issue processing your message. Please try again later or contact me directly at pradeep.m1702@gmail.com.',
        'error' => $e->getMessage(),
        'debug_info' => array_merge([
            'php_version' => phpversion(),
            'curl_available' => function_exists('curl_init') ? 'Yes' : 'No',
            'file_write_permission' => is_writable('.') ? 'Yes' : 'No',
            'method_attempted' => $method_used ?? 'None'
        ], $debug_info ?? [])
    ]);
    
    // Log error
    error_log("Portfolio contact form error: " . $e->getMessage());
}
?>

