<?php
// SECURE Contact Form Handler with Enhanced Validation
// This includes better email verification and spam protection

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

// ENHANCED VALIDATION SYSTEM
$errors = [];
$warnings = [];

// 1. Basic Field Validation
if (empty($name)) {
    $errors[] = 'Name is required';
} elseif (strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters long';
} elseif (strlen($name) > 50) {
    $errors[] = 'Name must be less than 50 characters';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format';
}

if (empty($subject)) {
    $errors[] = 'Subject is required';
} elseif (strlen($subject) < 5) {
    $errors[] = 'Subject must be at least 5 characters long';
} elseif (strlen($subject) > 100) {
    $errors[] = 'Subject must be less than 100 characters';
}

if (empty($message)) {
    $errors[] = 'Message is required';
} elseif (strlen($message) < 10) {
    $errors[] = 'Message must be at least 10 characters long';
} elseif (strlen($message) > 1000) {
    $errors[] = 'Message must be less than 1000 characters';
}

// 2. Enhanced Email Validation
if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // Check for suspicious email patterns
    $email_lower = strtolower($email);
    
    // List of suspicious domains (free email providers often used for spam)
    $suspicious_domains = [
        'tempmail.com', '10minutemail.com', 'guerrillamail.com',
        'mailinator.com', 'yopmail.com', 'throwaway.email',
        'fakeinbox.com', 'spam4.me', 'bccto.me'
    ];
    
    // Check if email domain is suspicious
    $email_domain = substr(strrchr($email_lower, '@'), 1);
    if (in_array($email_domain, $suspicious_domains)) {
        $warnings[] = 'Email from temporary/disposable domain detected';
    }
    
    // Check for suspicious email patterns
    if (preg_match('/^(test|admin|webmaster|info|contact|hello|hi|user|demo|guest|anonymous|fake|spam|bot|robot|script|automated)/i', $email_lower)) {
        $warnings[] = 'Suspicious email pattern detected';
    }
    
    // Check for very long email addresses
    if (strlen($email) > 100) {
        $warnings[] = 'Email address is unusually long';
    }
}

// 3. Content Validation
if (!empty($message)) {
    // Check for suspicious content patterns
    $suspicious_patterns = [
        '/\b(viagra|cialis|casino|poker|loan|credit|debt|make money|earn money|work from home|get rich|investment|bitcoin|crypto)\b/i',
        '/\b(click here|visit now|limited time|act now|urgent|immediate|free|discount|offer|deal|sale)\b/i',
        '/\b(winner|congratulations|you won|prize|lottery|jackpot|claim your|claim now)\b/i'
    ];
    
    foreach ($suspicious_patterns as $pattern) {
        if (preg_match($pattern, $message)) {
            $warnings[] = 'Suspicious content detected in message';
            break;
        }
    }
    
    // Check for excessive links
    $link_count = substr_count($message, 'http') + substr_count($message, 'www');
    if ($link_count > 3) {
        $warnings[] = 'Too many links in message';
    }
    
    // Check for excessive capitalization (spam indicator)
    $uppercase_count = strlen(preg_replace('/[^A-Z]/', '', $message));
    $total_chars = strlen($message);
    if ($total_chars > 20 && ($uppercase_count / $total_chars) > 0.7) {
        $warnings[] = 'Excessive capitalization detected';
    }
}

// 4. Rate Limiting (Basic)
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rate_limit_file = 'rate_limit_' . md5($ip_address) . '.txt';
$current_time = time();
$time_window = 3600; // 1 hour
$max_submissions = 5; // Max 5 submissions per hour

if (file_exists($rate_limit_file)) {
    $rate_data = json_decode(file_get_contents($rate_limit_file), true);
    if ($rate_data && isset($rate_data['submissions'])) {
        // Remove old submissions outside time window
        $rate_data['submissions'] = array_filter($rate_data['submissions'], function($timestamp) use ($current_time, $time_window) {
            return ($current_time - $timestamp) < $time_window;
        });
        
        if (count($rate_data['submissions']) >= $max_submissions) {
            $errors[] = 'Too many submissions. Please wait before sending another message.';
        }
    }
}

// 5. IP Address Validation
if ($ip_address !== 'unknown') {
    // Check for suspicious IP patterns
    if (filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        // Public IP address
        if (preg_match('/^(10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.|192\.168\.)/', $ip_address)) {
            $warnings[] = 'Private IP address detected';
        }
    }
}

// If there are validation errors, return them
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => 'Validation failed',
        'errors' => $errors,
        'warnings' => $warnings
    ]);
    exit;
}

// 6. Update Rate Limiting
if (empty($errors)) {
    $rate_data = [
        'ip' => $ip_address,
        'submissions' => array_merge(
            isset($rate_data['submissions']) ? $rate_data['submissions'] : [],
            [$current_time]
        )
    ];
    file_put_contents($rate_limit_file, json_encode($rate_data));
}

// 7. Enhanced Logging with Security Info
function saveSecureEmailLog($name, $email, $subject, $message, $warnings) {
    $email_data = array(
        'timestamp' => date('Y-m-d H:i:s'),
        'formatted_date' => date('F j, Y g:i A'),
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'server' => $_SERVER['HTTP_HOST'] ?? 'localhost',
        'warnings' => $warnings,
        'security_score' => calculateSecurityScore($warnings)
    );
    
    $log_file = 'secure_contact_submissions.txt';
    $human_readable = "\n" . str_repeat('=', 60) . "\n";
    $human_readable .= "SECURE Contact Form Submission\n";
    $human_readable .= "Date: " . $email_data['formatted_date'] . "\n";
    $human_readable .= "From: " . $name . " <" . $email . ">\n";
    $human_readable .= "Subject: " . $subject . "\n";
    $human_readable .= "Message:\n" . $message . "\n";
    $human_readable .= "IP Address: " . $email_data['ip'] . "\n";
    $human_readable .= "Security Score: " . $email_data['security_score'] . "/100\n";
    
    if (!empty($warnings)) {
        $human_readable .= "Warnings:\n";
        foreach ($warnings as $warning) {
            $human_readable .= "- " . $warning . "\n";
        }
    }
    
    $human_readable .= str_repeat('=', 60) . "\n";
    
    $success = file_put_contents($log_file, $human_readable, FILE_APPEND | LOCK_EX);
    
    // Also save JSON format
    $json_file = 'secure_contact_submissions.json';
    $json_entry = json_encode($email_data) . "\n";
    file_put_contents($json_file, $json_entry, FILE_APPEND | LOCK_EX);
    
    return $success !== false;
}

// 8. Security Score Calculation
function calculateSecurityScore($warnings) {
    $base_score = 100;
    $penalty_per_warning = 15;
    $final_score = $base_score - (count($warnings) * $penalty_per_warning);
    return max(0, $final_score);
}

// 9. Enhanced Email Notification
function sendSecureEmailNotification($name, $email, $subject, $message, $warnings, $security_score) {
    $to = 'pradeep.m1702@gmail.com';
    $email_subject = "Portfolio Contact: " . $subject;
    
    $email_body = "You have a new message from your portfolio!\n\n";
    $email_body .= "From: " . $name . " <" . $email . ">\n";
    $email_body .= "Subject: " . $subject . "\n\n";
    $email_body .= "Message:\n" . $message . "\n\n";
    $email_body .= "Sent on: " . date('F j, Y g:i A') . "\n";
    $email_body .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n";
    $email_body .= "Security Score: " . $security_score . "/100\n";
    
    if (!empty($warnings)) {
        $email_body .= "\n⚠️ SECURITY WARNINGS:\n";
        foreach ($warnings as $warning) {
            $email_body .= "- " . $warning . "\n";
        }
    }
    
    $email_body .= "\n---\n";
    $email_body .= "This message was sent from your portfolio contact form.\n";
    $email_body .= "All messages are automatically saved locally for backup.\n";
    
    $headers = "From: Portfolio Contact <noreply@" . $_SERVER['HTTP_HOST'] . ">\r\n";
    $headers .= "Reply-To: " . $email . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    return @mail($to, $email_subject, $email_body, $headers);
}

// Main execution
try {
    $success = false;
    $method_used = '';
    $debug_info = array();
    
    // Save securely with enhanced logging
    try {
        $local_saved = saveSecureEmailLog($name, $email, $subject, $message, $warnings);
        $debug_info['secure_logging_attempted'] = true;
        $debug_info['secure_logging_success'] = $local_saved;
        
        if ($local_saved) {
            $success = true;
            $method_used = 'Secure Local Save';
        }
    } catch (Exception $e) {
        $debug_info['secure_logging_error'] = $e->getMessage();
    }
    
    // Try to send email notification
    if ($success) {
        try {
            $security_score = calculateSecurityScore($warnings);
            $email_sent = sendSecureEmailNotification($name, $email, $subject, $message, $warnings, $security_score);
            $debug_info['email_notification_sent'] = $email_sent;
            
            if ($email_sent) {
                $method_used = 'Secure Local Save + Email';
            }
        } catch (Exception $e) {
            $debug_info['email_notification_error'] = $e->getMessage();
        }
    }
    
    if ($success) {
        // Success response with security info
        $security_score = calculateSecurityScore($warnings);
        $response_message = 'Thank you for your message! I have received it and will get back to you soon.';
        
        if (!empty($warnings)) {
            $response_message .= ' Your message has been flagged for review due to security concerns.';
        }
        
        echo json_encode([
            'success' => true,
            'message' => $response_message,
            'method' => $method_used,
            'security_score' => $security_score,
            'warnings' => $warnings,
            'data' => [
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $message
            ],
            'debug' => $debug_info,
            'note' => 'Check secure_contact_submissions.txt for detailed security analysis'
        ]);
        
        // Log successful submission
        error_log("Secure portfolio contact form: Message received from $email using $method_used. Security score: $security_score");
        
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
    error_log("Secure portfolio contact form error: " . $e->getMessage());
}
?>


