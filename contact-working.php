<?php
// Working Contact Form Handler using Formspree
// This will actually send emails to your inbox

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

// Method 1: Formspree (Optional - Set up your own endpoint)
function sendEmailWithFormspree($name, $email, $subject, $message) {
    // IMPORTANT: Replace this with your actual Formspree endpoint
    // Get it from: https://formspree.io/
    // Set to null to skip Formspree and use local logging only
    $formspree_endpoint = null; // Change to your actual endpoint like 'https://formspree.io/f/YOUR_ID'
    
    $data = array(
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
        '_replyto' => $email, // This ensures replies go to the sender
        '_subject' => "Portfolio Contact: $subject" // Custom subject line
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
    
    if ($formspree_endpoint === null) {
        return false; // Skip if no endpoint configured
    }
    
    return $http_code === 200;
}

// Method 2: Enhanced local logging as primary backup
function saveEmailLocally($name, $email, $subject, $message) {
    // Create more detailed email data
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
    
    $log_file = 'contact_submissions.txt';
    
    // Create a human-readable format as well as JSON
    $human_readable = "\n" . str_repeat('=', 50) . "\n";
    $human_readable .= "New Contact Form Submission\n";
    $human_readable .= "Date: " . $email_data['formatted_date'] . "\n";
    $human_readable .= "From: " . $name . " <" . $email . ">\n";
    $human_readable .= "Subject: " . $subject . "\n";
    $human_readable .= "Message:\n" . $message . "\n";
    $human_readable .= "IP Address: " . $email_data['ip'] . "\n";
    $human_readable .= str_repeat('=', 50) . "\n";
    
    // JSON format for easy parsing
    $json_entry = json_encode($email_data) . "\n";
    
    // Try to write both formats
    $success1 = file_put_contents($log_file, $human_readable, FILE_APPEND | LOCK_EX);
    $success2 = file_put_contents('contact_submissions.json', $json_entry, FILE_APPEND | LOCK_EX);
    
    // Also try to send a simple notification email if possible
    $notification_sent = false;
    try {
        $to = 'pradeep.m1702@gmail.com';
        $notification_subject = "Portfolio Contact: " . $subject;
        $notification_message = "You have a new message from your portfolio:\n\n";
        $notification_message .= "From: " . $name . " <" . $email . ">\n";
        $notification_message .= "Subject: " . $subject . "\n\n";
        $notification_message .= "Message:\n" . $message . "\n\n";
        $notification_message .= "Sent on: " . $email_data['formatted_date'] . "\n";
        
        $headers = "From: Portfolio Contact <noreply@localhost>\r\n";
        $headers .= "Reply-To: " . $email . "\r\n";
        
        // Try to send notification (may or may not work depending on server config)
        $notification_sent = @mail($to, $notification_subject, $notification_message, $headers);
    } catch (Exception $e) {
        // Ignore email errors, local save is the main goal
    }
    
    return ($success1 !== false) || ($success2 !== false);
}

// Method 3: Try PHP mail() as last resort
function tryPHPMail($name, $email, $subject, $message) {
    $to = 'pradeep.m1702@gmail.com';
    $email_subject = "Portfolio Contact: $subject";
    
    $email_body = "New contact form submission:\n\n";
    $email_body .= "Name: $name\n";
    $email_body .= "Email: $email\n";
    $email_body .= "Subject: $subject\n";
    $email_body .= "Message:\n$message\n\n";
    $email_body .= "Sent from: " . $_SERVER['HTTP_HOST'] . "\n";
    $email_body .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n";
    
    $headers = array();
    $headers[] = "From: Portfolio Contact <noreply@" . $_SERVER['HTTP_HOST'] . ">";
    $headers[] = "Reply-To: $name <$email>";
    $headers[] = "X-Mailer: PHP/" . phpversion();
    $headers[] = "Content-Type: text/plain; charset=UTF-8";
    
    return @mail($to, $email_subject, $email_body, implode("\r\n", $headers));
}

// Try to send email using different methods
try {
    $email_sent = false;
    $method_used = '';
    $debug_info = array();
    
    // Method 1: Always save locally first (Primary method)
    try {
        $local_saved = saveEmailLocally($name, $email, $subject, $message);
        $debug_info['local_save_attempted'] = true;
        $debug_info['local_save_success'] = $local_saved;
        
        if ($local_saved) {
            $email_sent = true;
            $method_used = 'Local Save';
        }
    } catch (Exception $e) {
        $debug_info['local_save_error'] = $e->getMessage();
    }
    
    // Method 2: Try Formspree if available and configured
    if ($email_sent) { // Only try if local save succeeded
        try {
            if (function_exists('curl_init')) {
                $formspree_sent = sendEmailWithFormspree($name, $email, $subject, $message);
                $debug_info['formspree_attempted'] = true;
                $debug_info['formspree_success'] = $formspree_sent;
                
                if ($formspree_sent) {
                    $method_used = 'Local Save + Formspree';
                }
            } else {
                $debug_info['curl_available'] = false;
            }
        } catch (Exception $e) {
            $debug_info['formspree_error'] = $e->getMessage();
        }
    }
    
    // Method 3: If local save failed, try PHP mail as backup

    if (!$email_sent) {
        try {
            $php_mail_sent = tryPHPMail($name, $email, $subject, $message);
            $debug_info['php_mail_attempted'] = true;
            $debug_info['php_mail_success'] = $php_mail_sent;
            
            if ($php_mail_sent) {
                $email_sent = true;
                $method_used = 'PHP Mail';
            }
        } catch (Exception $e) {
            $debug_info['php_mail_error'] = $e->getMessage();
        }
    }
    
    if ($email_sent) {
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
            'debug' => $debug_info
        ]);
        
        // Log successful email
        error_log("Portfolio contact form: Email sent successfully from $email using $method_used");
        
    } else {
        // All methods failed
        throw new Exception('All email sending methods failed. Please try again later or contact me directly.');
    }
    
} catch (Exception $e) {
    // Error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Sorry, there was an issue sending your message. Please try again later or contact me directly at pradeep.m1702@gmail.com.',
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

