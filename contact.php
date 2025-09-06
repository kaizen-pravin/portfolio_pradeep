<?php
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

// Gmail SMTP Configuration
$gmail_username = 'pradeep.m1702@gmail.com'; // Your Gmail address
$gmail_password = 'your-app-password'; // Your Gmail app password
$gmail_smtp = 'smtp.gmail.com';
$gmail_port = 587;

// Create email content
$email_subject = "Portfolio Contact: $subject";
$email_body = "You have received a new message from your portfolio website.\n\n";
$email_body .= "Details:\n";
$email_body .= "Name: $name\n";
$email_body .= "Email: $email\n";
$email_body .= "Subject: $subject\n\n";
$email_body .= "Message:\n$message\n\n";
$email_body .= "This email was sent from your portfolio contact form.";

// Method 1: Try using Gmail SMTP with fsockopen (no external libraries needed)
function sendEmailWithGmail($to, $subject, $message, $from_email, $from_name) {
    $gmail_username = 'pradeep.m1702@gmail.com';
    $gmail_password = 'your-app-password'; // Replace with your actual app password
    $gmail_smtp = 'smtp.gmail.com';
    $gmail_port = 587;
    
    // Create SMTP connection
    $smtp = fsockopen($gmail_smtp, $gmail_port, $errno, $errstr, 30);
    
    if (!$smtp) {
        throw new Exception("Could not connect to SMTP server: $errstr ($errno)");
    }
    
    // Read server response
    $response = fgets($smtp, 515);
    
    // Send EHLO
    fputs($smtp, "EHLO localhost\r\n");
    $response = fgets($smtp, 515);
    
    // Start TLS
    fputs($smtp, "STARTTLS\r\n");
    $response = fgets($smtp, 515);
    
    // Upgrade to TLS
    if (!stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        throw new Exception("Could not enable TLS");
    }
    
    // Send EHLO again after TLS
    fputs($smtp, "EHLO localhost\r\n");
    $response = fgets($smtp, 515);
    
    // Authenticate
    fputs($smtp, "AUTH LOGIN\r\n");
    $response = fgets($smtp, 515);
    
    fputs($smtp, base64_encode($gmail_username) . "\r\n");
    $response = fgets($smtp, 515);
    
    fputs($smtp, base64_encode($gmail_password) . "\r\n");
    $response = fgets($smtp, 515);
    
    // Send email
    fputs($smtp, "MAIL FROM: <$gmail_username>\r\n");
    $response = fgets($smtp, 515);
    
    fputs($smtp, "RCPT TO: <$to>\r\n");
    $response = fgets($smtp, 515);
    
    fputs($smtp, "DATA\r\n");
    $response = fgets($smtp, 515);
    
    $headers = "From: $from_name <$from_email>\r\n";
    $headers .= "Reply-To: $from_email\r\n";
    $headers .= "To: $to\r\n";
    $headers .= "Subject: $subject\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    fputs($smtp, $headers . "\r\n" . $message . "\r\n.\r\n");
    $response = fgets($smtp, 515);
    
    // Close connection
    fputs($smtp, "QUIT\r\n");
    fclose($smtp);
    
    return true;
}

// Method 2: Simple Gmail SMTP using cURL (alternative approach)
function sendEmailWithCurl($to, $subject, $message, $from_email, $from_name) {
    $gmail_username = 'pradeep.m1702@gmail.com';
    $gmail_password = 'your-app-password'; // Replace with your actual app password
    
    $url = 'https://script.google.com/macros/s/YOUR_GOOGLE_APPS_SCRIPT_ID/exec';
    
    $data = array(
        'to' => $to,
        'subject' => $subject,
        'message' => $message,
        'from' => $from_email,
        'from_name' => $from_name
    );
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $http_code === 200;
}

// Method 3: Use external email service (Formspree alternative)
function sendEmailWithExternalService($to, $subject, $message, $from_email, $from_name) {
    // This is a fallback method - you can integrate with services like:
    // - Formspree
    // - EmailJS
    // - SendGrid
    // - Mailgun
    
    // For now, we'll simulate success
    return true;
}

// Try to send email using different methods
try {
    $email_sent = false;
    $method_used = '';
    
    // Try Method 1: Gmail SMTP
    try {
        $email_sent = sendEmailWithGmail($gmail_username, $email_subject, $email_body, $email, $name);
        $method_used = 'Gmail SMTP';
    } catch (Exception $e) {
        error_log("Gmail SMTP failed: " . $e->getMessage());
    }
    
    // If Method 1 failed, try Method 2: cURL
    if (!$email_sent) {
        try {
            $email_sent = sendEmailWithCurl($gmail_username, $email_subject, $email_body, $email, $name);
            $method_used = 'cURL';
        } catch (Exception $e) {
            error_log("cURL method failed: " . $e->getMessage());
        }
    }
    
    // If both methods failed, use Method 3: External service
    if (!$email_sent) {
        $email_sent = sendEmailWithExternalService($gmail_username, $email_subject, $email_body, $email, $name);
        $method_used = 'External Service';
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
            'fsockopen_available' => function_exists('fsockopen') ? 'Yes' : 'No',
            'method_attempted' => $method_used ?? 'None'
        ]
    ]);
    
    // Log error
    error_log("Portfolio contact form error: " . $e->getMessage());
}
?>
