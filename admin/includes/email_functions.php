<?php
// Simple email functions using PHP's built-in mail()

// Email configuration
define('SMTP_FROM_EMAIL', 'noreply@webmedianews.com');
define('SMTP_FROM_NAME', 'WebMedia News');

function generateAutoReplyEmail($name, $originalSubject) {
    $subjectMap = [
        'tip' => 'News Tip',
        'ads' => 'Advertisement',
        'complaint' => 'Complaint',
        'feedback' => 'Feedback'
    ];
    
    $subjectText = $subjectMap[$originalSubject] ?? $originalSubject;
    
    return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #198754 0%, #063921 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
                .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
                .btn { display: inline-block; padding: 10px 20px; background: #198754; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>WebMedia News</h2>
                    <p>Your Trusted News Source</p>
                </div>
                <div class='content'>
                    <h3>Dear $name,</h3>
                    
                    <p>Thank you for contacting <strong>WebMedia News</strong> regarding <strong>$subjectText</strong>.</p>
                    
                    <p>We have successfully received your message and appreciate you taking the time to reach out to us.</p>
                    
                    <p><strong>What happens next?</strong></p>
                    <ul>
                        <li>Our team will review your message within 24-48 hours</li>
                        <li>We'll process your request accordingly</li>
                        <li>If needed, our team will contact you for further details</li>
                    </ul>
                    
                    <p><strong>Response Time:</strong><br>
                    • News Tips: Within 6 hours<br>
                    • Advertisement: Within 24 hours<br>
                    • Complaints: Within 48 hours<br>
                    • General Inquiries: Within 24-48 hours</p>
                    
                    <p>Best regards,<br>
                    <strong>WebMedia News Team</strong></p>
                </div>
                <div class='footer'>
                    <p>This is an automated response. Please do not reply to this email directly.</p>
                    <p>© " . date('Y') . " WebMedia News. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
    ";
}

function generateManualReplyEmail($name, $originalMessage, $reply) {
    return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #198754 0%, #063921 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
                .original-message { background: #f0f0f0; padding: 15px; margin: 15px 0; border-left: 4px solid #198754; font-style: italic; }
                .response { background: #e8f5e9; padding: 15px; margin: 15px 0; border-left: 4px solid #4caf50; }
                .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>WebMedia News - Response to Your Query</h2>
                </div>
                <div class='content'>
                    <h3>Dear $name,</h3>
                    
                    <p>Thank you for contacting WebMedia News. We have reviewed your message and here is our response:</p>
                    
                    <div class='original-message'>
                        <strong>Your Original Message:</strong><br>
                        " . nl2br(htmlspecialchars($originalMessage)) . "
                    </div>
                    
                    <div class='response'>
                        <strong>Our Response:</strong><br>
                        " . nl2br(htmlspecialchars($reply)) . "
                    </div>
                    
                    <p>If you have any further questions or need clarification, please feel free to reply to this email.</p>
                    
                    <p><strong>Contact Information:</strong><br>
                    Phone: +91 98765 43210<br>
                    Email: contact@webmedianews.com</p>
                    
                    <p>Best regards,<br>
                    <strong>WebMedia News Support Team</strong></p>
                </div>
                <div class='footer'>
                    <p>This email was sent in response to your inquiry.</p>
                    <p>© " . date('Y') . " WebMedia News. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
    ";
}

function sendAutoReplyEmail($to, $name, $subject, $body) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">" . "\r\n";
    $headers .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    return mail($to, $subject, $body, $headers);
}
?>