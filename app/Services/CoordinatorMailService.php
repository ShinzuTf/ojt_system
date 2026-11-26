<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Mail;

class CoordinatorMailService
{
    /**
     * Send welcome email to coordinator/supervisor with credentials and system login link.
     * Uses a resilient multi-tier delivery strategy (PHPMailer with SSL bypass, alternative port, Laravel Mailer, and PHP mail()).
     * 
     * @param string $coordinatorEmail Primary account email
     * @param string $username Account username / email for login
     * @param string $password Clear-text account password set by admin
     * @param string $coordinatorName Full name of the coordinator
     * @param string|null $secondaryEmail Optional secondary or company head email
     * @param string|null $companyName Optional company name
     * @return bool
     */
    public static function sendWelcomeEmail(
        string $coordinatorEmail,
        string $username,
        string $password,
        string $coordinatorName,
        ?string $secondaryEmail = null,
        ?string $companyName = null
    ): bool {
        // Resolve system login link (default to live ccsojt.com if local/empty)
        $loginUrl = url('/login');
        if (empty($loginUrl) || str_contains($loginUrl, 'localhost') || str_contains($loginUrl, '127.0.0.1')) {
            $loginUrl = 'https://ccsojt.com/login';
        }

        // Email subject
        $subject = 'Your OJT System Company Coordinator Account Has Been Created';

        // Render HTML Email body
        try {
            $emailBody = View::make('emails.coordinator-welcome', [
                'coordinatorName' => $coordinatorName,
                'username'        => $username,
                'password'        => $password,
                'loginUrl'        => $loginUrl,
                'companyName'     => $companyName,
            ])->render();
        } catch (\Throwable $e) {
            Log::error('CoordinatorMailService: Failed rendering email template: ' . $e->getMessage());
            $emailBody = self::getDefaultHtmlBody($coordinatorName, $username, $password, $loginUrl, $companyName);
        }

        $plainText = self::getPlainTextTemplate($coordinatorName, $username, $password, $loginUrl);

        // List of recipients to send to
        $recipients = array_unique(array_filter([$coordinatorEmail, $secondaryEmail]));

        Log::info('CoordinatorMailService: Initiating welcome email send', [
            'recipients'   => $recipients,
            'username'     => $username,
            'loginUrl'     => $loginUrl,
        ]);

        // =========================================================================
        // TIER 1: PHPMailer with SSL verification bypass on configured port
        // =========================================================================
        $host        = config('mail.mailers.smtp.host') ?: env('MAIL_HOST', 'smtp.gmail.com');
        $port        = (int) (config('mail.mailers.smtp.port') ?: env('MAIL_PORT', 465));
        $smtpUser    = config('mail.mailers.smtp.username') ?: env('MAIL_USERNAME');
        $smtpPass    = config('mail.mailers.smtp.password') ?: env('MAIL_PASSWORD');
        $fromAddress = config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', $smtpUser ?: 'admin@ccsojt.com');
        $fromName    = config('mail.from.name') ?: env('MAIL_FROM_NAME', 'PHILCST CCS OJT System');

        if (!empty($host) && !empty($smtpUser) && !empty($smtpPass)) {
            $tier1Success = self::sendViaPHPMailer(
                $host, $port, $smtpUser, $smtpPass, $fromAddress, $fromName,
                $recipients, $coordinatorName, $subject, $emailBody, $plainText
            );

            if ($tier1Success) {
                Log::info('CoordinatorMailService: Successfully delivered via Tier 1 (PHPMailer Port ' . $port . ')');
                return true;
            }

            // =====================================================================
            // TIER 2: PHPMailer on alternative port (465 <-> 587)
            // =====================================================================
            $altPort = ($port === 465) ? 587 : 465;
            Log::info("CoordinatorMailService: Retrying via Tier 2 (PHPMailer Alternative Port {$altPort})");

            $tier2Success = self::sendViaPHPMailer(
                $host, $altPort, $smtpUser, $smtpPass, $fromAddress, $fromName,
                $recipients, $coordinatorName, $subject, $emailBody, $plainText
            );

            if ($tier2Success) {
                Log::info('CoordinatorMailService: Successfully delivered via Tier 2 (PHPMailer Port ' . $altPort . ')');
                return true;
            }
        }

        // =========================================================================
        // TIER 3: Laravel built-in Mail transport (Mail::html / Mail::raw)
        // =========================================================================
        try {
            foreach ($recipients as $recipient) {
                Mail::send([], [], function ($message) use ($recipient, $coordinatorName, $subject, $emailBody, $plainText) {
                    $message->to($recipient, $coordinatorName)
                            ->subject($subject)
                            ->html($emailBody)
                            ->text($plainText);
                });
            }
            Log::info('CoordinatorMailService: Successfully delivered via Tier 3 (Laravel Mail Transport)');
            return true;
        } catch (\Throwable $e3) {
            Log::warning('CoordinatorMailService: Tier 3 (Laravel Mail) failed: ' . $e3->getMessage());
        }

        // =========================================================================
        // TIER 4: PHP Native mail() fallback
        // =========================================================================
        try {
            $boundary = md5((string) time());
            $headers  = "MIME-Version: 1.0\r\n";
            $headers .= "From: {$fromName} <{$fromAddress}>\r\n";
            $headers .= "Reply-To: {$fromAddress}\r\n";
            $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";

            $multipartBody  = "--{$boundary}\r\n";
            $multipartBody .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
            $multipartBody .= $plainText . "\r\n\r\n";
            $multipartBody .= "--{$boundary}\r\n";
            $multipartBody .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
            $multipartBody .= $emailBody . "\r\n\r\n";
            $multipartBody .= "--{$boundary}--";

            $allNativeSent = true;
            foreach ($recipients as $recipient) {
                if (!@mail($recipient, $subject, $multipartBody, $headers)) {
                    $allNativeSent = false;
                }
            }

            if ($allNativeSent) {
                Log::info('CoordinatorMailService: Successfully delivered via Tier 4 (Native mail())');
                return true;
            }
        } catch (\Throwable $e4) {
            Log::error('CoordinatorMailService: Tier 4 (Native mail()) failed: ' . $e4->getMessage());
        }

        Log::error('CoordinatorMailService: All 4 email delivery tiers failed.');
        return false;
    }

    /**
     * Helper to configure and send email using PHPMailer.
     */
    private static function sendViaPHPMailer(
        string $host,
        int $port,
        string $smtpUser,
        string $smtpPass,
        string $fromAddress,
        string $fromName,
        array $recipients,
        string $recipientName,
        string $subject,
        string $htmlBody,
        string $plainText
    ): bool {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->SMTPDebug = 0; // Disable verbose debug output to protect HTTP headers

            $mail->Host       = $host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->Port       = $port;
            $mail->CharSet    = 'UTF-8';
            $mail->Timeout    = 12;

            if ($port === 465) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }

            // Bypass SSL certificate check (prevents Hostinger & local cURL SSL issues)
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true,
                ],
            ];

            $mail->setFrom($fromAddress, $fromName);

            $primary = array_shift($recipients);
            $mail->addAddress($primary, $recipientName);

            foreach ($recipients as $secondary) {
                $mail->addCC($secondary);
            }

            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body    = $htmlBody;
            $mail->AltBody = $plainText;

            $mail->send();
            return true;
        } catch (\Throwable $e) {
            Log::warning("PHPMailer attempt failed on port {$port}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Plain text fallback template.
     */
    private static function getPlainTextTemplate(string $coordinatorName, string $username, string $password, string $loginUrl): string
    {
        return <<<TEXT
PHILCST CCS OJT MANAGEMENT SYSTEM
Company Coordinator / Supervisor Account Credentials

Hello {$coordinatorName},

Your company coordinator account has been successfully created in the PHILCST College of Computer Studies OJT System.

Below are your official login credentials:

Username / Email: {$username}
Temporary Password: {$password}
System Login Link: {$loginUrl}

Please log in at {$loginUrl} and change your password immediately upon your first login.

As a company coordinator, you will be able to:
- Review and verify student Daily Time Records (DTR)
- Review and endorse student accomplishment reports
- Complete student performance evaluations

Important Security Notice:
- Keep these credentials secure and confidential.
- Do not reply directly to this email.

Best regards,
PHILCST CCS OJT Management Office
TEXT;
    }

    /**
     * Minimal fallback HTML template in case View rendering fails.
     */
    private static function getDefaultHtmlBody(string $coordinatorName, string $username, string $password, string $loginUrl, ?string $companyName): string
    {
        $comp = htmlspecialchars($companyName ?? 'your company');
        $cName = htmlspecialchars($coordinatorName);
        $uName = htmlspecialchars($username);
        $pWord = htmlspecialchars($password);

        return "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:20px auto;padding:24px;border:1px solid #e2e8f0;border-radius:10px;'>
                <h2 style='color:#4f46e5;'>PHILCST CCS OJT System</h2>
                <p>Hello <strong>{$cName}</strong>,</p>
                <p>Your company coordinator account has been created for {$comp}.</p>
                <div style='background:#f8fafc;padding:16px;border-left:4px solid #4f46e5;margin:20px 0;'>
                    <p><strong>Username / Email:</strong> {$uName}</p>
                    <p><strong>Password:</strong> {$pWord}</p>
                    <p><strong>System Link:</strong> <a href='{$loginUrl}'>{$loginUrl}</a></p>
                </div>
                <p style='text-align:center;'>
                    <a href='{$loginUrl}' style='display:inline-block;padding:12px 24px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Log In to OJT System</a>
                </p>
            </div>
        ";
    }
}
