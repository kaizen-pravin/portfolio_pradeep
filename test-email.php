<?php
// Test Email Functionality
// This file helps verify if PHP mail is working in XAMPP

echo "<h2>XAMPP Email Test</h2>";

// Check PHP version
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";

// Check if mail function exists
echo "<p><strong>Mail Function:</strong> " . (function_exists('mail') ? 'Available' : 'Not Available') . "</p>";

// Check mail configuration
echo "<p><strong>SMTP:</strong> " . ini_get('SMTP') . "</p>";
echo "<p><strong>SMTP Port:</strong> " . ini_get('smtp_port') . "</p>";
echo "<p><strong>Sendmail From:</strong> " . ini_get('sendmail_from') . "</p>";

// Test email sending
if (isset($_POST['test_email'])) {
    $to = 'pradeep.m1702@gmail.com';
    $subject = 'Test Email from XAMPP Portfolio';
    $message = 'This is a test email to verify PHP mail functionality is working.';
    $headers = 'From: test@localhost' . "\r\n" .
               'Reply-To: test@localhost' . "\r\n" .
               'X-Mailer: PHP/' . phpversion();
    
    echo "<h3>Testing Email Sending...</h3>";
    
    if (mail($to, $subject, $message, $headers)) {
        echo "<p style='color: green;'><strong>SUCCESS:</strong> Test email sent!</p>";
        echo "<p>Check your email: $to</p>";
    } else {
        echo "<p style='color: red;'><strong>FAILED:</strong> Could not send test email.</p>";
        echo "<p>This usually means XAMPP mail is not configured properly.</p>";
    }
}

// Show test form
?>
<form method="post">
    <input type="submit" name="test_email" value="Send Test Email" style="padding: 10px 20px; background: #87CEEB; color: white; border: none; border-radius: 5px; cursor: pointer;">
</form>

<h3>Troubleshooting Tips:</h3>
<ul>
    <li>Make sure XAMPP Apache and PHP are running</li>
    <li>Check if port 25 is not blocked by firewall</li>
    <li>For Gmail, use port 587 with sendmail configuration</li>
    <li>Check XAMPP error logs for mail-related errors</li>
</ul>

<h3>Alternative Solutions:</h3>
<ul>
    <li><strong>Use Gmail SMTP:</strong> Configure sendmail.ini with Gmail credentials</li>
    <li><strong>Use External Service:</strong> Services like Formspree or EmailJS</li>
    <li><strong>Local Testing:</strong> Use mailtrap.io for development</li>
</ul>


