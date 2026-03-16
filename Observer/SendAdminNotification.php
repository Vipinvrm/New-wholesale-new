<?php
namespace Vendor\WholesaleApproval\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Psr\Log\LoggerInterface;

class SendAdminNotification implements ObserverInterface
{
    const XML_PATH_NOTIFY_EMAIL = 'wholesale_approval/general/admin_notify_email';
    const SMTP_HOST  = 'system/gmailsmtpapp/smtphost';
    const SMTP_PORT  = 'system/gmailsmtpapp/smtpport';
    const SMTP_USER  = 'system/gmailsmtpapp/username';
    const SMTP_PASS  = 'system/gmailsmtpapp/password';
    const SMTP_SSL   = 'system/gmailsmtpapp/ssl';
    const FROM_EMAIL = 'trans_email/ident_general/email';
    const FROM_NAME  = 'trans_email/ident_general/name';

    protected StoreManagerInterface $storeManager;
    protected ScopeConfigInterface $scopeConfig;
    protected EncryptorInterface $encryptor;
    protected LoggerInterface $logger;

    public function __construct(
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        EncryptorInterface $encryptor,
        LoggerInterface $logger
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig  = $scopeConfig;
        $this->encryptor    = $encryptor;
        $this->logger       = $logger;
    }

    public function execute(Observer $observer): void
    {
        try {
            $customer   = $observer->getEvent()->getCustomer();
            $statusAttr = $customer->getCustomAttribute('wholesale_approval_status');

            if (!$statusAttr || $statusAttr->getValue() !== 'pending') {
                return;
            }

            $storeId    = $this->storeManager->getStore()->getId();
            $adminEmail = trim((string)$this->scopeConfig->getValue(
                self::XML_PATH_NOTIFY_EMAIL, ScopeInterface::SCOPE_STORE, $storeId
            ));

            if (empty($adminEmail)) {
                $this->logger->warning('WholesaleApproval: Admin notify email not configured.');
                return;
            }

            // Get SMTP config
            $smtpHost  = (string)$this->scopeConfig->getValue(self::SMTP_HOST, ScopeInterface::SCOPE_STORE, $storeId) ?: 'smtp.gmail.com';
            $smtpPort  = (int)($this->scopeConfig->getValue(self::SMTP_PORT, ScopeInterface::SCOPE_STORE, $storeId) ?: 465);
            $smtpUser  = (string)$this->scopeConfig->getValue(self::SMTP_USER, ScopeInterface::SCOPE_STORE, $storeId);
            $smtpSsl   = strtolower((string)$this->scopeConfig->getValue(self::SMTP_SSL, ScopeInterface::SCOPE_STORE, $storeId) ?: 'ssl');
            $fromEmail = (string)$this->scopeConfig->getValue(self::FROM_EMAIL, ScopeInterface::SCOPE_STORE, $storeId);
            $fromName  = (string)$this->scopeConfig->getValue(self::FROM_NAME,  ScopeInterface::SCOPE_STORE, $storeId);

            // Use Magento's own Encryptor to decrypt password - 100% correct
            $smtpPassRaw = (string)$this->scopeConfig->getValue(self::SMTP_PASS, ScopeInterface::SCOPE_STORE, $storeId);
            $smtpPass    = $this->encryptor->decrypt($smtpPassRaw);

            $customerName  = trim($customer->getFirstname() . ' ' . $customer->getLastname());
            $customerEmail = $customer->getEmail();
            $storeName     = $this->storeManager->getStore()->getName();
            $subject       = 'New Wholesale Registration Pending Approval: ' . $customerName;

            $htmlBody = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;font-size:14px;color:#333;padding:20px;">'
                . '<h2 style="color:#1a1a1a;border-bottom:3px solid #f39c12;padding-bottom:8px;">New Wholesale Registration &mdash; Approval Required</h2>'
                . '<p>A customer has registered as <strong>Wholesale</strong> on <strong>' . htmlspecialchars($storeName) . '</strong> and is waiting for your approval.</p>'
                . '<table cellpadding="9" cellspacing="0" style="border-collapse:collapse;width:100%;max-width:500px;margin:16px 0;">'
                . '<tr style="background:#f5f5f5;"><td style="border:1px solid #ddd;font-weight:bold;width:140px;">Customer Name</td><td style="border:1px solid #ddd;">' . htmlspecialchars($customerName) . '</td></tr>'
                . '<tr><td style="border:1px solid #ddd;font-weight:bold;">Email</td><td style="border:1px solid #ddd;">' . htmlspecialchars($customerEmail) . '</td></tr>'
                . '<tr style="background:#f5f5f5;"><td style="border:1px solid #ddd;font-weight:bold;">Status</td><td style="border:1px solid #ddd;"><span style="background:#f39c12;color:#fff;padding:2px 10px;border-radius:3px;font-size:12px;font-weight:bold;">PENDING</span></td></tr>'
                . '</table>'
                . '<p>Login to <strong>Admin &rarr; Customers &rarr; All Customers</strong> and use <em>Wholesale Action</em> column to Approve / Disapprove.</p>'
                . '</body></html>';

            $this->sendSMTP($smtpHost, $smtpPort, $smtpUser, $smtpPass, $smtpSsl, $fromEmail, $fromName, $adminEmail, $subject, $htmlBody);

            $this->logger->info('WholesaleApproval: Email sent to [' . $adminEmail . '] for: ' . $customerName);

        } catch (\Exception $e) {
            $this->logger->error('WholesaleApproval Error: ' . $e->getMessage());
        }
    }

    private function sendSMTP(string $host, int $port, string $user, string $pass, string $ssl,
        string $fromEmail, string $fromName, string $toEmail, string $subject, string $htmlBody): void
    {
        $conn = ($ssl === 'ssl' || $port === 465) ? 'ssl://' . $host : $host;
        $smtp = @fsockopen($conn, $port, $errno, $errstr, 15);
        if (!$smtp) throw new \RuntimeException("SMTP connect failed: $errstr ($errno)");
        stream_set_timeout($smtp, 15);

        $read = function() use ($smtp) {
            $r = '';
            while ($l = fgets($smtp, 512)) { $r .= $l; if (isset($l[3]) && $l[3] === ' ') break; }
            return $r;
        };
        $cmd = function($data, $expect) use ($smtp, $read) {
            fwrite($smtp, $data);
            $r = $read();
            if (substr($r, 0, 3) !== $expect) throw new \RuntimeException("SMTP $expect expected, got: " . trim($r));
            return $r;
        };

        $read(); // greeting
        $cmd("EHLO khadaun.com\r\n", '250');

        if ($ssl === 'tls' || $port === 587) {
            $cmd("STARTTLS\r\n", '220');
            stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd("EHLO khadaun.com\r\n", '250');
        }

        $cmd("AUTH LOGIN\r\n", '334');
        $cmd(base64_encode($user) . "\r\n", '334');
        $cmd(base64_encode($pass) . "\r\n", '235');
        $cmd("MAIL FROM:<{$fromEmail}>\r\n", '250');
        $cmd("RCPT TO:<{$toEmail}>\r\n", '250');
        $cmd("DATA\r\n", '354');

        $msg  = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$fromEmail}>\r\n";
        $msg .= "To: <{$toEmail}>\r\n";
        $msg .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $msg .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
        $msg .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $msg .= quoted_printable_encode($htmlBody) . "\r\n.\r\n";

        $cmd($msg, '250');
        fwrite($smtp, "QUIT\r\n");
        fclose($smtp);
    }
}
