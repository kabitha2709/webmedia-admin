<?php
function sendSimpleEmail($to, $subject, $body, $name = '') {
    // Headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: WebMedia News <no-reply@webmedianews.com>" . "\r\n";
    $headers .= "Reply-To: support@webmedianews.com" . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    $headers .= "X-Auto-Response-Suppress: OOF, AutoReply" . "\r\n";
    
    // Send email
    return mail($to, $subject, $body, $headers);
}

function generateSimpleAutoReply($name, $subject) {
    return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: #198754; color: white; padding: 20px; text-align: center;'>
                <h2>WebMedia News</h2>
            </div>
            <div style='padding: 20px; background: #f9f9f9;'>
                <h3>Dear $name,</h3>
                <p>Thank you for contacting WebMedia News. We have received your message regarding '$subject'.</p>
                <p>Our team will review your message and respond within 24-48 hours.</p>
                <p>Best regards,<br>WebMedia News Team</p>
            </div>
        </div>
    ";
}
?>