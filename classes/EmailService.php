<?php
class EmailService {
    private $config;
    
    public function __construct() {
        $this->config = $this->loadConfig();
    }
    
    private function loadConfig() {
    $config = require __DIR__ . '/../config.php';

    // Default configuration
    return [
        'sendgrid' => [
            'api_key' => $config['SENDGRID_API_KEY'],
            'from_email' => 'technitetech@gmail.com', // Temporarily use verified email
            'from_name' => 'MyCourtConnect'
        ],
        'use_sendgrid_api' => true, // Use API instead of SMTP
        'company_info' => [
            'name' => 'MyCourtConnect (Pvt) Ltd',
            'address' => 'No. 45/2, Galle Road',
            'city' => 'Colombo 03',
            'postal_code' => '00300',
            'country' => 'Sri Lanka',
            'phone' => '+94-11-234-5678',
            'support_email' => 'mycourtconnect@gmail.com',
            'registration' => 'PV 12345 (Registered in Sri Lanka)'
        ]
    ];
}
    
    public function sendApprovalEmail($toEmail, $toName, $approved = true, $rejectionReason = '') {
        if ($approved) {
            $subject = 'Your Lawyer Account Has Been Approved - MyCourtConnect';
            $message = $this->getApprovalEmailBody($toEmail, $toName, true);
        } else {
            $subject = 'Your Lawyer Account Application Status - MyCourtConnect';
            $message = $this->getApprovalEmailBody($toEmail, $toName, false, $rejectionReason);
        }
        
        // Try SendGrid API first
        if ($this->config['use_sendgrid_api']) {
            $result = $this->sendViaSendGridAPI($toEmail, $toName, $subject, $message);
            if ($result) {
                return true;
            }
        }
        
        // Fallback to PHPMailer with Gmail SMTP
        $phpMailerResult = $this->sendViaPHPMailer($toEmail, $toName, $subject, $message);
        if ($phpMailerResult) {
            return true;
        }
        
        // Final fallback to PHP mail()
        return $this->sendViaPHPMail($toEmail, $toName, $subject, $message);
    }
    
    /**
     * Send email using SendGrid HTTP API
     */
    private function sendViaSendGridAPI($toEmail, $toName, $subject, $message) {
        $apiKey = $this->config['sendgrid']['api_key'];
        $fromEmail = $this->config['sendgrid']['from_email'];
        $fromName = $this->config['sendgrid']['from_name'];
        
        $url = 'https://api.sendgrid.com/v3/mail/send';
        
        $data = [
            'personalizations' => [
                [
                    'to' => [
                        [
                            'email' => $toEmail,
                            'name' => $toName
                        ]
                    ],
                    'subject' => $subject
                ]
            ],
            'from' => [
                'email' => $fromEmail,
                'name' => $fromName
            ],
            'reply_to' => [
                'email' => $this->config['company_info']['support_email'],
                'name' => 'MyCourtConnect Support'
            ],
            'content' => [
                [
                    'type' => 'text/html',
                    'value' => $message
                ]
            ],
            // Add tracking settings to improve deliverability
            'tracking_settings' => [
                'click_tracking' => [
                    'enable' => true,
                    'enable_text' => false
                ],
                'open_tracking' => [
                    'enable' => true
                ]
            ]
        ];
        
        $headers = [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        // Detailed logging for troubleshooting
        if ($httpCode >= 200 && $httpCode < 300) {
            error_log("SendGrid SUCCESS: Email sent to $toEmail (HTTP: $httpCode)");
            return true;
        } else {
            // Parse SendGrid error response for better debugging
            $errorDetails = "SendGrid FAILED for $toEmail - HTTP: $httpCode";
            
            if (!empty($curlError)) {
                $errorDetails .= ", cURL Error: $curlError";
            }
            
            if (!empty($response)) {
                $decodedResponse = json_decode($response, true);
                if ($decodedResponse && isset($decodedResponse['errors'])) {
                    $errorDetails .= ", SendGrid Errors: " . json_encode($decodedResponse['errors']);
                } else {
                    $errorDetails .= ", Raw Response: " . substr($response, 0, 500); // Limit response length
                }
            }
            
            // Common SendGrid error interpretations
            if ($httpCode === 401) {
                $errorDetails .= " - API Key authentication failed";
            } elseif ($httpCode === 403) {
                $errorDetails .= " - Forbidden - Check sender email verification";
            } elseif ($httpCode === 413) {
                $errorDetails .= " - Email too large";
            }
            
            error_log($errorDetails);
            return false;
        }
    }
    
    /**
     * Generate CAN-SPAM compliant footer
     */
    private function getComplianceFooter($toEmail) {
        $company = $this->config['company_info'];
        
        return '
            <div class="compliance-footer" style="background: #f5f5f5; padding: 20px; margin-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666;">
                <div style="text-align: center; margin-bottom: 15px;">
                    <strong>' . htmlspecialchars($company['name']) . '</strong><br>
                    ' . htmlspecialchars($company['address']) . '<br>
                    ' . htmlspecialchars($company['city']) .  ', ' . htmlspecialchars($company['country']) . '<br>
                    Phone: ' . htmlspecialchars($company['phone']) . ' | Email: <a href="mailto:' . htmlspecialchars($company['support_email']) . '">' . htmlspecialchars($company['support_email']) . '</a>
                </div>
                <div style="text-align: center; margin-bottom: 10px;">
                    <a href="http://localhost/MyCourtConnect/unsubscribe.php?email=' . urlencode($toEmail) . '&token=' . md5($toEmail . 'unsubscribe_salt') . '" 
                       style="color: #666; text-decoration: underline;">Unsubscribe</a> from these emails
                </div>
                <div style="text-align: center; font-size: 11px; color: #888;">
                    This email was sent to ' . htmlspecialchars($toEmail) . ' because you have an account with MyCourtConnect.
                    <br>This is a transactional email regarding your account status.
                </div>
            </div>
        ';
    }
    
    private function getApprovalEmailBody($toEmail, $toName, $approved, $rejectionReason = '') {
        $complianceFooter = $this->getComplianceFooter($toEmail);
        
        if ($approved) {
            return '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Account Approved - MyCourtConnect</title>
                    <style>
                        body { 
                            font-family: Arial, sans-serif; 
                            line-height: 1.6; 
                            color: #333; 
                            margin: 0; 
                            padding: 0; 
                            background-color: #f4f4f4;
                        }
                        .container { 
                            max-width: 600px; 
                            margin: 0 auto; 
                            padding: 20px; 
                            background-color: white;
                            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                        }
                        .header { 
                            background: #4CAF50; 
                            color: white; 
                            padding: 20px; 
                            text-align: center; 
                            border-radius: 5px 5px 0 0;
                        }
                        .content { 
                            background: #ffffff; 
                            padding: 30px 20px; 
                            text-align: left;
                        }
                        .button { 
                            display: inline-block; 
                            padding: 12px 25px; 
                            background: #4CAF50; 
                            color: white; 
                            text-decoration: none; 
                            border-radius: 5px; 
                            font-weight: bold;
                            margin: 20px 0;
                        }
                        .button:hover {
                            background: #45a049;
                        }
                        .text-center {
                            text-align: center;
                        }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1 style="margin: 0; font-size: 24px;">🎉 Account Approved!</h1>
                        </div>
                        <div class="content">
                            <p>Dear ' . htmlspecialchars($toName) . ',</p>
                            
                            <p>Congratulations! Your lawyer account on <strong>MyCourtConnect</strong> has been successfully approved by our administrator.</p>
                            
                            <p>You can now access all features of our platform including:</p>
                            <ul>
                                <li>Client management dashboard</li>
                                <li>Appointment scheduling</li>
                                <li>Case tracking tools</li>
                                <li>Document management</li>
                            </ul>
                            
                            <div class="text-center">
                                <a href="http://localhost/MyCourtConnect/login.php" class="button">Login to Your Account</a>
                            </div>
                            
                            <p>If you have any questions or need assistance getting started, please don\'t hesitate to contact our support team at <a href="mailto:' . htmlspecialchars($this->config['company_info']['support_email']) . '">' . htmlspecialchars($this->config['company_info']['support_email']) . '</a> or call us at ' . htmlspecialchars($this->config['company_info']['phone']) . '.</p>
                            
                            <p>Welcome to MyCourtConnect!</p>
                            
                            <p>Best regards,<br>
                            <strong>The MyCourtConnect Team</strong></p>
                        </div>
                        ' . $complianceFooter . '
                    </div>
                </body>
                </html>
            ';
        } else {
            return '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Account Application Status - MyCourtConnect</title>
                    <style>
                        body { 
                            font-family: Arial, sans-serif; 
                            line-height: 1.6; 
                            color: #333; 
                            margin: 0; 
                            padding: 0; 
                            background-color: #f4f4f4;
                        }
                        .container { 
                            max-width: 600px; 
                            margin: 0 auto; 
                            padding: 20px; 
                            background-color: white;
                            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                        }
                        .header { 
                            background: #f44336; 
                            color: white; 
                            padding: 20px; 
                            text-align: center; 
                            border-radius: 5px 5px 0 0;
                        }
                        .content { 
                            background: #ffffff; 
                            padding: 30px 20px; 
                            text-align: left;
                        }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1 style="margin: 0; font-size: 24px;">Account Application Status</h1>
                        </div>
                        <div class="content">
                            <p>Dear ' . htmlspecialchars($toName) . ',</p>
                            
                            <p>Thank you for your interest in joining <strong>MyCourtConnect</strong> as a verified lawyer.</p>
                            
                            <p>After careful review of your application, we regret to inform you that your lawyer account has not been approved at this time.</p>
                            
                            ' . (!empty($rejectionReason) ? '
                            <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; padding: 15px; margin: 15px 0;">
                                <h4 style="margin: 0 0 10px 0; color: #856404;">Reason for Rejection:</h4>
                                <p style="margin: 0; color: #856404;">' . htmlspecialchars($rejectionReason) . '</p>
                            </div>
                            ' : '') . '
                            
                            <p><strong>What you can do next:</strong></p>
                            <ul>
                                <li>Review your submitted documents and ensure all information is accurate</li>
                                <li>Contact our support team for specific feedback on your application</li>
                                <li>Resubmit your application with updated information if applicable</li>
                            </ul>
                            
                            <p>If you believe this decision was made in error or would like more detailed information about the reasons for this decision, please contact our support team at <a href="mailto:' . htmlspecialchars($this->config['company_info']['support_email']) . '">' . htmlspecialchars($this->config['company_info']['support_email']) . '</a> or call us at ' . htmlspecialchars($this->config['company_info']['phone']) . '.</p>
                            
                            <p>We appreciate your understanding and thank you for your interest in MyCourtConnect.</p>
                            
                            <p>Best regards,<br>
                            <strong>The MyCourtConnect Team</strong></p>
                        </div>
                        ' . $complianceFooter . '
                    </div>
                </body>
                </html>
            ';
        }
    }
    
    /**
     * Fallback email sending using PHPMailer with Gmail SMTP
     */
    private function sendViaPHPMailer($toEmail, $toName, $subject, $message) {
        try {
            require_once __DIR__ . '/../phpmailer/PHPMailer.php';
            require_once __DIR__ . '/../phpmailer/SMTP.php';
            require_once __DIR__ . '/../phpmailer/Exception.php';
            
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['sendgrid']['from_email']; // Use the Gmail address
            $mail->Password = 'your-gmail-app-password'; // You'll need to set this
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
            // Recipients
            $mail->setFrom($this->config['sendgrid']['from_email'], $this->config['sendgrid']['from_name']);
            $mail->addAddress($toEmail, $toName);
            $mail->addReplyTo($this->config['company_info']['support_email'], 'MyCourtConnect Support');
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            $mail->send();
            error_log("PHPMailer SUCCESS: Email sent to $toEmail");
            return true;
            
        } catch (Exception $e) {
            error_log("PHPMailer FAILED for $toEmail: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Final fallback using PHP mail() function
     */
    private function sendViaPHPMail($toEmail, $toName, $subject, $message) {
        try {
            $fromEmail = $this->config['sendgrid']['from_email'];
            $fromName = $this->config['sendgrid']['from_name'];
            
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . $fromName . ' <' . $fromEmail . '>',
                'Reply-To: ' . $this->config['company_info']['support_email'],
                'X-Mailer: PHP/' . phpversion()
            ];
            
            $success = mail($toEmail, $subject, $message, implode("\r\n", $headers));
            
            if ($success) {
                error_log("PHP Mail SUCCESS: Email sent to $toEmail");
                return true;
            } else {
                error_log("PHP Mail FAILED for $toEmail");
                return false;
            }
        } catch (Exception $e) {
            error_log("PHP Mail ERROR for $toEmail: " . $e->getMessage());
            return false;
        }
    }
}
?>
