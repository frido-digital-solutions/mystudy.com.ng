<?php
/**
 * Brevo Transactional Email sender (API v3)
 * - Reads API key from environment or local secrets include.
 * - Designed to fail safely (returns false, logs error) without breaking requests.
 */
class EmailService {
    private string $apiKey;
    private string $fromEmail;
    private string $fromName;
    private ?string $replyToEmail;
    private ?string $replyToName;

    public function __construct(
        string $apiKey,
        string $fromEmail,
        string $fromName,
        ?string $replyToEmail = null,
        ?string $replyToName = null
    ) {
        $this->apiKey = $apiKey;
        $this->fromEmail = $fromEmail;
        $this->fromName = $fromName;
        $this->replyToEmail = $replyToEmail;
        $this->replyToName = $replyToName;
    }

    public static function fromConfig(): ?self {
        $apiKey = getenv('BREVO_API_KEY') ?: (defined('BREVO_API_KEY') ? BREVO_API_KEY : '');
        $fromEmail = defined('BREVO_FROM_EMAIL') ? BREVO_FROM_EMAIL : (defined('ADMIN_EMAIL') ? ADMIN_EMAIL : '');
        $fromName  = defined('BREVO_FROM_NAME') ? BREVO_FROM_NAME : (defined('SITE_NAME') ? SITE_NAME : 'MyStudy Base');
        $replyToEmail = defined('BREVO_REPLY_TO_EMAIL') ? BREVO_REPLY_TO_EMAIL : null;
        $replyToName  = defined('BREVO_REPLY_TO_NAME') ? BREVO_REPLY_TO_NAME : null;

        if (!$apiKey || !$fromEmail || !$fromName) return null;
        return new self($apiKey, $fromEmail, $fromName, $replyToEmail, $replyToName);
    }

    /**
     * Send an email via Brevo transactional API.
     *
     * @param array $attachments each item: ['content' => base64, 'name' => ..., 'filename' => ...]
     */
    public function send(string $toEmail, string $toName, string $subject, string $htmlContent, string $textContent = '', array $attachments = []): bool {
        return $this->post(
            $this->payload([['email' => $toEmail, 'name' => $toName ?: $toEmail]], $subject, $htmlContent, $textContent, $attachments),
            (bool)$attachments
        );
    }

    /**
     * Send one email to many people, one message each.
     *
     * A message to every student on the platform must not put the students in
     * each other's To field, so every person gets their own message. The
     * letter is made for each one of them by the builder, so a student is
     * greeted by their own name and never sees anybody else's.
     *
     * @param array $recipients each item: ['email' => ..., 'name' => ...]
     * @param callable $builder takes one recipient and returns
     *                          ['subject' => ..., 'html' => ..., 'text' => ...]
     * @param callable|null $onProgress called with (done, total, email, ok)
     * @return array{sent:int, failed:int, total:int, failed_emails:array}
     */
    public function sendEach(array $recipients, callable $builder, ?callable $onProgress = null): array {
        $report = ['sent' => 0, 'failed' => 0, 'total' => 0, 'failed_emails' => []];

        $clean = [];
        foreach ($recipients as $r) {
            $email = trim((string)($r['email'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $clean[] = ['email' => $email, 'name' => (string)($r['name'] ?? $email)];
        }
        $report['total'] = count($clean);

        foreach ($clean as $r) {
            $letter = $builder($r);
            $ok = $this->post(
                $this->payload(
                    [['email' => $r['email'], 'name' => $r['name']]],
                    (string)($letter['subject'] ?? ''),
                    (string)($letter['html'] ?? ''),
                    (string)($letter['text'] ?? ''),
                    []
                ),
                false
            );
            if ($ok) {
                $report['sent']++;
            } else {
                $report['failed']++;
                $report['failed_emails'][] = $r['email'];
            }
            if ($onProgress) {
                $onProgress($report['sent'] + $report['failed'], $report['total'], $r['email'], $ok);
            }
        }

        return $report;
    }

    /**
     * The body of one message.
     */
    private function payload(array $to, string $subject, string $htmlContent, string $textContent, array $attachments): array {
        $payload = [
            'sender' => [
                'name' => $this->fromName,
                'email' => $this->fromEmail,
            ],
            'to' => $to,
            'subject' => $subject,
            'htmlContent' => $htmlContent,
        ];

        if ($textContent !== '') {
            $payload['textContent'] = $textContent;
        }
        if ($this->replyToEmail) {
            $payload['replyTo'] = [
                'email' => $this->replyToEmail,
                'name' => $this->replyToName ?: $this->replyToEmail,
            ];
        }
        if ($attachments) {
            $clean = [];
            foreach ($attachments as $a) {
                if (empty($a['content']) || empty($a['name'])) continue;
                $clean[] = [
                    'content' => (string)$a['content'],
                    'name' => basename((string)$a['name']),
                    'filename' => basename((string)($a['filename'] ?? $a['name'])),
                ];
            }
            if ($clean) $payload['attachments'] = $clean;
        }

        return $payload;
    }

    /**
     * The call itself.
     *
     * The timeout is generous, because a timeout is an answer nobody can
     * act on: the message may have been sent and the phone may not know it.
     * A slow answer that is waited for is worth more than a fast failure.
     */
    private function post(array $payload, bool $hasAttachments, int $timeout = 0): bool {
        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $this->apiKey,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        // A 4 MB attachment is ~5.4 MB of base64; it needs more room than a
        // plain message, and the mail service itself is given time to answer.
        $limit = $timeout > 0 ? $timeout : ($hasAttachments ? 60 : 30);
        curl_setopt($ch, CURLOPT_TIMEOUT, $limit);

        // Disable SSL verification for local XAMPP environments
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $resp = curl_exec($ch);
        $errno = curl_errno($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno) {
            error_log('Brevo email error (curl errno=' . $errno . ')');
            return false;
        }
        if ($http < 200 || $http >= 300) {
            error_log('Brevo email error (http=' . $http . '): ' . substr((string)$resp, 0, 600));
            return false;
        }
        return true;
    }
}

