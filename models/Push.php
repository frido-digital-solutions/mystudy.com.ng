<?php
/**
 * Phone push for the Expo app.
 *
 * One question decides everything here: is there a message waiting for somebody
 * who is not looking at the screen? The answer is sent to Expo's push service,
 * which hands it to the phone. Nothing in this file knows what an FCM key or an
 * APNs certificate is - Expo owns that, and it is the reason the same code works
 * inside Expo Go today and inside a real APK later without being rewritten.
 *
 * The rules this file keeps:
 *   · One row per device token, so a phone that signs in twice is not notified
 *     twice, and a token that Expo says is dead is deleted the moment we meet it.
 *   · The sender never learns anything about the recipient's devices - a token is
 *     only ever sent to, never returned.
 *   · A push must never delay a message. The send is fire-and-forget with a short
 *     timeout, and every failure is swallowed: the list already refreshes itself.
 *   · Nothing about the message body is logged.
 */

require_once __DIR__ . '/../includes/notification_target.php';

class Push
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTable();
    }

    /**
     * The table ships with the code rather than as SQL someone has to remember to
     * run, which is how the chat tables were built too.
     */
    public function ensureTable()
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `device_push_tokens` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `token` VARCHAR(255) NOT NULL,
                `platform` VARCHAR(16) DEFAULT NULL,
                `rich` TINYINT(1) DEFAULT 0,
                `last_seen_at` DATETIME DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `unique_token` (`token`),
                INDEX `idx_push_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * A phone announces itself once per install. `rich` is how the device says
     * whether it can carry the WhatsApp-shaped notification - reply and mark-read
     * buttons under the message - which is only true in a built APK, never in
     * Expo Go. Storing it per device means one phone with an old build cannot
     * downgrade the notifications of the whole account.
     */
    public function register(int $userId, string $token, string $platform = 'android', bool $rich = false): bool
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > 250) return false;

        $stmt = $this->pdo->prepare("
            INSERT INTO device_push_tokens (user_id, token, platform, rich, last_seen_at)
            VALUES (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), platform = VALUES(platform),
                                    rich = VALUES(rich), last_seen_at = NOW()
        ");
        if (!$stmt->execute([$userId, $token, $platform, $rich ? 1 : 0])) return false;

        // A phone that has not announced itself in two months is a phone that was
        // uninstalled, sold, or replaced. Those rows go here rather than in a
        // cron nobody remembers to set up, because every one of them is a second
        // of somebody's message spent calling Expo for a device that is gone.
        $this->pdo->prepare('DELETE FROM device_push_tokens WHERE user_id = ? AND last_seen_at < DATE_SUB(NOW(), INTERVAL 60 DAY)')
            ->execute([$userId]);

        // One account, one live phone.
        //
        // Every install of the app gets its own push address, and an address
        // from an install that is gone still sits in this table until something
        // removes it. When it does, one message arrives three times - once for
        // each address the account collected - and the phone fills up with
        // copies of the same notification. That is not a phone bug; it is three
        // addresses for one person.
        //
        // So when a phone announces itself, the addresses of that account that
        // have not been heard from for two hours are dropped: they belong to
        // installs that are not running. The address that is speaking now is
        // kept, and so is any other address heard from in the last two hours,
        // which is a second phone genuinely in use.
        $this->pdo->prepare('DELETE FROM device_push_tokens
                             WHERE user_id = ? AND token <> ? AND last_seen_at < DATE_SUB(NOW(), INTERVAL 2 HOUR)')
            ->execute([$userId, $token]);
        return true;
    }

    public function unregister(string $token): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM device_push_tokens WHERE token = ?');
        $stmt->execute([trim($token)]);
    }

    /**
     * The one call the rest of the app makes. It runs inside Message::sendMessage,
     * so a note sent from the website, from the app, or from a reply button in a
     * notification all notify in exactly the same way.
     */
    /**
     * Whom a message in this thread should tell, or 0 when nobody should be
     * told: the sender themself, a thread that is not there, and anyone who has
     * blocked the sender. The block rule lives in one place so push cannot say
     * something the chat itself refuses to.
     */
    public function recipientFor(int $conversationId, int $senderId): int
    {
        $pair = $this->pdo->prepare('SELECT user_one_id, user_two_id FROM conversations WHERE id = ?');
        $pair->execute([$conversationId]);
        $row = $pair->fetch(PDO::FETCH_ASSOC);
        if (!$row) return 0;

        $recipient = (int)$senderId === (int)$row['user_one_id'] ? (int)$row['user_two_id'] : (int)$row['user_one_id'];
        if ($recipient <= 0 || $recipient === (int)$senderId) return 0;
        return $this->blocked($recipient, $senderId) ? 0 : $recipient;
    }

    /**
     * One notice from the notification list, sent to the phones as well.
     *
     * The notification list is not a second-class surface: anything the
     * website writes there - a badge, a challenge result, an answer to a post,
     * a message from the support team - is something the person is waiting to
     * hear about, and the phone is where they are when they are not looking at
     * the website. So the notice is sent to every device the account has, with
     * enough of itself in the payload (which notice it is, what it is about,
     * where it opens) that the phone can do exactly what a tap on the row in
     * the list would have done.
     *
     * @param int $userId
     * @param int $notificationId the row in the notifications table
     * @param string $type
     * @param string $title
     * @param string $message
     * @param string|null $link the website link the notice carries
     */
    public function notifyNotification(int $userId, int $notificationId, string $type, string $title, string $message, ?string $link = null): void
    {
        if ($userId <= 0) return;

        $tokens = $this->tokensFor($userId);
        if (!$tokens) return; // Nobody to tell; the row is in the list all the same.

        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$message)));
        if (mb_strlen($text) > 240) $text = mb_substr($text, 0, 239) . '…';
        if ($text === '') $text = 'Open MyStudy Base to read more.';

        // Where this notice points, in terms the phone understands without
        // having to read the website's link: which thing it is about. A reply
        // to a comment carries the comment, so the app can put a finger on
        // that exact comment and say "this one".
        $target = notification_target_fields($link);

        $messages = [];
        foreach ($tokens as $t) {
            $isIos = $t['platform'] === 'ios';
            $notice = [
                'to' => $t['token'],
                // The title and the text at the top, for the same reason as a
                // message: the phone draws those itself, so the notice arrives
                // whether or not the app is running. The data map underneath
                // still carries which notice it is and where it opens.
                'title' => (string)$title,
                'body' => $text,
                'sound' => 'default',
                'data' => array_merge([
                    'notification' => '1',
                    'notification_id' => (string)$notificationId,
                    'type' => (string)$type,
                    'link' => (string)($link ?? ''),
                    'screen' => 'Notifications',
                    // What the shade shows, in the keys the phone reads when it
                    // draws the notification itself.
                    'title' => (string)$title,
                    'message' => $text,
                    // Its own channel, so a badge does not sound like a message
                    // and an announcement does not sound like either of them.
                    'channelId' => 'notifications',
                    // The tag is the notification's own name on the phone. One
                    // tag per notice means a notice that is read and a new one
                    // that arrives do not sit on top of each other.
                    'tag' => 'notification-' . $notificationId,
                    'threadIdentifier' => 'notifications',
                    'sound' => 'default',
                    'vibrate' => 'false',
                ], $target),
                // A notice is only data, so the phone draws it itself - and a
                // data message that the phone has to wake up for has to be
                // marked high, or the phone is allowed to hold it until it has
                // nothing better to do. A notice about a reply to a post is
                // exactly the kind of thing that must not wait.
                'priority' => 'high',
                'collapseId' => 'notification-' . $notificationId,
                'threadId' => 'notifications',
                'channelId' => 'notifications',
                'tag' => 'notification-' . $notificationId,
            ];
            $messages[] = $notice;
        }

        $this->send($messages, $tokens);
    }

    /**
     * What this student has not read yet in this conversation.
     *
     * The shade shows one line per conversation, the way a phone conversation
     * is supposed to look, but that line has to tell the truth: if three
     * messages are waiting, it says three. So the messages that are unread -
     * the ones after the last one this student read - are counted and their
     * text collected, and the notification is built from that.
     *
     * @return array{count:int, texts:string[], sender:string}
     */
    public function unreadFor(int $conversationId, int $recipientId, int $senderId): array
    {
        $read = 0;
        try {
            // The furthest the person has read, not the first row: a table
            // that has collected more than one row for this conversation would
            // otherwise keep the count of what is unread at its oldest answer.
            $stmt = $this->pdo->prepare('SELECT MAX(last_read_message_id) FROM message_reads WHERE conversation_id = ? AND user_id = ?');
            $stmt->execute([$conversationId, $recipientId]);
            $read = (int)($stmt->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            $read = 0;
        }

        $stmt = $this->pdo->prepare(
            'SELECT m.body FROM messages m
             WHERE m.conversation_id = ? AND m.sender_id = ? AND m.id > ?
               AND m.deleted_for_everyone = 0
             ORDER BY m.id ASC LIMIT 5'
        );
        $stmt->execute([$conversationId, $senderId, $read]);
        $texts = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $t = trim(preg_replace('/\s+/u', ' ', (string)$row['body']));
            if ($t === '') $t = '(attachment)';
            $texts[] = $t;
        }

        // The count is of everything unread, not only of the few that are
        // quoted, so "3 new messages" never becomes "2 new messages".
        $total = count($texts);
        try {
            $count = (int)$this->pdo->query(
                'SELECT COUNT(*) FROM messages m
                 WHERE m.conversation_id = ' . (int)$conversationId . '
                   AND m.sender_id = ' . (int)$senderId . '
                   AND m.id > ' . (int)$read . '
                   AND m.deleted_for_everyone = 0'
            )->fetchColumn();
        } catch (Throwable $e) {
            $count = $total;
        }

        return ['count' => max($count, $total), 'texts' => $texts];
    }

    /**
     * The one call the rest of the app makes for a new message.
     */
    public function notifyNewMessage(int $conversationId, int $senderId, string $body, int $messageId): void
    {
        $recipient = $this->recipientFor($conversationId, $senderId);
        if ($recipient <= 0) return;

        $who = $this->pdo->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
        $who->execute([$senderId]);
        $from = $who->fetch(PDO::FETCH_ASSOC) ?: ['name' => 'Someone', 'profile_picture' => null];

        $tokens = $this->tokensFor($recipient);
        if (!$tokens) return;

        $text = trim(preg_replace('/\s+/u', ' ', $body));
        // Long enough that a paragraph is readable in the notification itself
        // once it is stretched open, short enough that the shade is not filled
        // with a novel. FCM's ceiling is far above this.
        if (mb_strlen($text) > 240) $text = mb_substr($text, 0, 239) . '…';
        if ($text === '') $text = '(attachment)';

        // The shade tells the truth about how much is waiting.
        //
        // One message waiting is that message, on its own. Several messages
        // waiting are several lines - one per message, the way a conversation
        // reads - under a line that says how many there are. A notice that says
        // "3 new messages" and then shows none of them is no use to anybody.
        //
        // The notice itself stays one notice: the tag below replaces the
        // previous one for this conversation, so the shade never fills with
        // three copies of the same conversation.
        $unread = $this->unreadFor($conversationId, $recipient, $senderId);
        $unreadCount = (int)($unread['count'] ?? 0);
        $texts = is_array($unread['texts'] ?? null) ? $unread['texts'] : [];
        if ($unreadCount > 1 && count($texts) > 1) {
            $lines = [$unreadCount . ' new messages'];
            foreach ($texts as $t) {
                $lines[] = '· ' . $t;
                if (mb_strlen(implode("\n", $lines)) >= 220) break;
            }
            $text = implode("\n", $lines);
            if (mb_strlen($text) > 240) $text = mb_substr($text, 0, 239) . '…';
        } elseif ($unreadCount > 1) {
            $text = $unreadCount . ' new messages · ' . $text;
            if (mb_strlen($text) > 240) $text = mb_substr($text, 0, 239) . '…';
        }

        $messages = [];
        $picture = api_push_asset_url($from['profile_picture'] ?? null);
        foreach ($tokens as $t) {
            $messages[] = $this->chatMessagePayload(
                $t,
                $conversationId,
                $senderId,
                $messageId,
                (string)$from['name'],
                $text,
                $unreadCount,
                $picture
            );
        }

        $this->send($messages, $tokens);
    }

    /**
     * The message one phone is sent.
     *
     * One message, three shapes - and the difference between them is not a
     * detail, it is the difference between a notification with a Reply box
     * under it and one without.
     *
     * WHAT THE PHONE DOES WITH THE TOP OF THE PAYLOAD
     *
     * Anything left at the top of the payload (the title, the text, the sound)
     * is turned into the notification the phone's own system draws by itself.
     * That notification is drawn by the system, and the system knows nothing
     * about the Reply box and the Mark as read button this app registered -
     * so a message that carries its title at the top arrives with no buttons
     * under it, however rich the phone is.
     *
     * A message that is only data is handed to the app's own library instead.
     * That library builds the notification itself, reads the title and the
     * text out of the data map, reads the category out of the data map too -
     * and attaches the buttons the app registered under that category. So the
     * phone shows the same thing, with the buttons under it, whether the app
     * is running or not.
     *
     * So:
     *   · a phone that registered itself as `rich` on Android is sent a
     *     message that is only data, and gets the buttons;
     *   · iOS reads the category from the top of the payload, so it keeps the
     *     title and the text there and gets the buttons that way;
     *   · a phone with no buttons to show (one running inside Expo Go) is
     *     better served by the system drawing the notification: it arrives
     *     even if the app is not running, and nothing is missing from it.
     *
     * @param array{token:string, rich:bool, platform:string} $device
     * @return array<string,mixed> the message, as it goes to the push service
     */
    private function chatMessagePayload(
        array $device,
        int $conversationId,
        int $senderId,
        int $messageId,
        string $senderName,
        string $text,
        int $unreadCount,
        string $picture
    ): array {
        $isIos = $device['platform'] === 'ios';
        // A phone that registered itself as `rich` is a phone that carries
        // the Reply box and the Mark as read button.
        $rich = (bool)$device['rich'];

        $content = [
            'to' => $device['token'],
            'priority' => 'high',
            'data' => [
                'conversation_id' => (string)$conversationId,
                'message_id' => (string)$messageId,
                'sender_id' => (string)$senderId,
                // How many messages are waiting in this conversation, so
                // the phone can say so even when it draws the notice
                // itself.
                'unread_count' => (string)$unreadCount,
                'sender_name' => $senderName,
                'picture' => $picture,
                'screen' => 'conversation',
                // What the shade shows, in the keys the phone reads when it
                // draws the notification itself.
                'title' => $senderName,
                'message' => $text,
                'channelId' => 'messages',
                // The tag is the notification's own name on the phone. One
                // tag per conversation means the fourth message from the
                // same person replaces the third instead of standing beside
                // it, which is how a chat is supposed to behave.
                'tag' => 'conversation-' . $conversationId,
                'threadIdentifier' => 'conversation-' . $conversationId,
                'sound' => 'default',
                'vibrate' => 'true',
            ],
        ];

        if ($rich) {
            // The Reply box and Mark as read are buttons the phone already
            // knows about, registered by the app under this one id. A device
            // running Expo Go never claims `rich`, so it is not sent an id it
            // has no buttons for.
            //
            // The id has to travel twice. iOS reads it from the top level of
            // the payload, but Android reads it from the *data* map - the
            // buttons are drawn from there and nowhere else.
            //
            // On Android it stays in the data map only. Anything left at the
            // top of the payload is turned into the notification the system
            // draws by itself, and a notification the system draws has no
            // Reply box under it - which is the whole thing this id is for.
            if ($isIos) $content['categoryId'] = 'message';
            $content['data']['categoryId'] = 'message';
        }

        // The title and the text travel at the top of the payload, and that is
        // what makes the difference between a notification that arrives and
        // one that does not.
        //
        // A message that carries only data is handed to the app, and the app
        // is the only thing that can give it a Reply box, a channel, and one
        // notification per conversation instead of four. But a message handed
        // to an app that is not running never arrives at all: the phone
        // cannot draw it, and the message is simply dropped.
        //
        // So the title and the text go at the top as well, for every device.
        // The phone draws those itself, at once, whether or not the app is
        // running - and the data map underneath still carries everything the
        // app needs when it is awake: which thread it is, where it opens, and
        // which set of buttons to put under it.
        //
        // The one thing that is given up by this is the Reply box in the
        // shade of a phone whose app is closed: a notification the system
        // draws by itself cannot carry buttons. The message itself arriving
        // is worth more than the button under it, so the message arrives.
        //
        // iOS reads the category from the top of the payload, so a
        // phone with buttons to show keeps the title there. Android
        // reads the category from the data map only, and a phone that
        // has no buttons to show loses nothing by having the system
        // draw it.
        $content['title'] = $senderName;
        $content['body'] = $text;
        $content['sound'] = 'default';
        $content['collapseId'] = 'conversation-' . $conversationId;
        $content['threadId'] = 'conversation-' . $conversationId;
        $content['channelId'] = 'messages';
        // The tag at the top of the payload is the one the phone obeys
        // when it draws the notification itself, with the app closed.
        // The tag inside the data map is the one the app obeys when it
        // draws it. Both are needed, and both say the same thing: this
        // notification belongs to this conversation, so the next
        // message from the same person replaces it instead of leaving
        // four of them side by side in the shade.
        $content['tag'] = 'conversation-' . $conversationId;

        if ($picture !== '' && $isIos) {
            // A face on the notification is the difference between a message
            // and a system alert. The phone pulls this URL itself, so the
            // picture never passes through a third-party push service.
            $content['richContent'] = ['image' => $picture];
        }

        return $content;
    }

    /**
     * "… is typing" in the shade, WhatsApp-style.
     *
     * Three things keep this honest, because a notice that lies is worse than no
     * notice at all:
     *   · it shares the collapse id of the thread's messages, so the moment the
     *     real message arrives it takes the same slot and the typing line is
     *     gone by itself;
     *   · it is short-lived (25 seconds), so a phone that was offline when the
     *     person stopped typing never wakes up to a claim about a sentence that
     *     was never sent;
     *   · it goes to a silent channel, and only to a device that has one, which
     *     means a built APK. Expo Go has no channel of its own to put it in.
     */
    public function notifyTyping(int $conversationId, int $senderId): void
    {
        $recipient = $this->recipientFor($conversationId, $senderId);
        if ($recipient <= 0) return;

        // The sender's own switch decides whether anybody is told they are
        // typing, so the setting on the chats page means the same everywhere.
        $share = $this->pdo->prepare("SELECT meta_value FROM user_meta WHERE user_id = ? AND meta_key = 'privacy_share_status'");
        $share->execute([$senderId]);
        $raw = $share->fetchColumn();
        if ($raw !== false && $raw !== null && !filter_var($raw, FILTER_VALIDATE_BOOLEAN)) return;

        $name = $this->pdo->prepare('SELECT name FROM users WHERE id = ?');
        $name->execute([$senderId]);
        $from = (string)($name->fetchColumn() ?: 'Someone');

        $tokens = array_values(array_filter($this->tokensFor($recipient), static function ($t) {
            return $t['rich'];
        }));
        if (!$tokens) return;

        $messages = [];
        foreach ($tokens as $t) {
            $messages[] = [
                'to' => $t['token'],
                // Data only, like every other notice: the app draws it, so it
                // can put it on the quiet channel and let it expire in 25
                // seconds without the phone making a sound.
                'priority' => 'normal',
                'ttl' => 25,
                'data' => [
                    'conversation_id' => (string)$conversationId,
                    'sender_id' => (string)$senderId,
                    'sender_name' => $from,
                    'notice' => 'typing',
                    'screen' => 'conversation',
                    'title' => $from . ' is typing…',
                    'message' => '',
                    'channelId' => 'typing',
                    'tag' => 'typing-' . $conversationId,
                    'threadIdentifier' => 'conversation-' . $conversationId,
                    'sound' => null,
                    'vibrate' => 'false',
                ],
                'collapseId' => 'conversation-' . $conversationId,
                'threadId' => 'conversation-' . $conversationId,
                'channelId' => 'typing',
            ];
        }

        $this->send($messages, $tokens);
    }

    /**
     * A test push, to this account's own phones.
     *
     * "Notifications are not working" is the hardest thing to answer without a
     * way to ask the phone itself. So the phone can ask: this sends one
     * ordinary notice to every device the account has, through the same code
     * path as every other notice, and answers with what the push service said
     * about it. The message says nothing that is not already on the phone's
     * own screen, so nothing about anybody's private business is carried by
     * it.
     *
     * @param string|null $onlyToken the one phone that asked, when the caller
     *                               knows which phone it is
     * @return array{devices:int, sent:int, failed:int, dead:int}
     */
    public function notifyTest(int $userId, ?string $onlyToken = null): array
    {
        $tokens = $this->tokensFor($userId);
        if ($onlyToken !== null && $onlyToken !== '') {
            // The phone that asked is the phone that should be told. An account
            // with three phones on it - an old build, a new build, a tablet -
            // would otherwise get three notifications for one tap, which looks
            // exactly like a broken app.
            $tokens = array_values(array_filter($tokens, static function (array $t) use ($onlyToken) {
                return $t['token'] === $onlyToken;
            }));
        }
        if (!$tokens) return ['devices' => 0, 'sent' => 0, 'failed' => 0, 'dead' => 0];

        $text = 'If you can read this, push is working on this phone.';
        $messages = [];
        foreach ($tokens as $t) {
            $content = [
                'to' => $t['token'],
                'title' => 'MyStudy Base',
                'body' => $text,
                'sound' => 'default',
                'data' => [
                    'notification' => '1',
                    'type' => 'test',
                    'screen' => 'Notifications',
                    'title' => 'MyStudy Base',
                    'message' => $text,
                    'channelId' => 'notifications',
                    'tag' => 'notification-test',
                    'threadIdentifier' => 'notifications',
                    'sound' => 'default',
                    'vibrate' => 'false',
                ],
                'priority' => 'high',
                'collapseId' => 'notification-test',
                'threadId' => 'notifications',
                'channelId' => 'notifications',
                'tag' => 'notification-test',
            ];
            $messages[] = $content;
        }

        $stats = $this->send($messages, $tokens);
        return ['devices' => count($tokens)] + $stats;
    }

    /**
     * @return array<int, array{token:string, rich:bool, platform:string}>
     */
    private function tokensFor(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT token, rich, platform FROM device_push_tokens WHERE user_id = ?');
        $stmt->execute([$userId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = [
                'token' => (string)$r['token'],
                'rich' => (int)($r['rich'] ?? 0) === 1,
                'platform' => strtolower((string)($r['platform'] ?? 'android')),
            ];
        }
        return $out;
    }

    /**
     * The block list is the same table the website and the app both write to, so
     * a block taken anywhere is respected by push without a second rule.
     */
    private function blocked(int $userId, int $senderId): bool
    {
        try {
            $stmt = $this->pdo->prepare('SELECT 1 FROM user_blocks WHERE blocker_id = ? AND blocked_id = ? LIMIT 1');
            $stmt->execute([$userId, $senderId]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            // A missing table must not swallow the message itself.
            return false;
        }
    }

    /**
     * One notice, every phone that has the app.
     *
     * The admin panel and the terminal command both come through here, so a
     * broadcast is the same thing whoever sends it. Three details matter:
     *
     *   · It goes to device tokens, not to user ids. A person who installed the
     *     app on two phones gets it on both; a person who never installed it
     *     gets nothing, because there is no phone to reach.
     *   · It is chunked. Expo accepts at most a hundred messages in one call,
     *     and one huge call would fail as a whole.
     *   · It is not a message. There is no thread to reply in and nothing to
     *     mark as read, so the notice carries no conversation id and the phone
     *     opens the app instead of a chat.
     *
     * @return array{devices:int, users:int, sent:int, failed:int, dead:int}
     */
    public function broadcastAll(string $title, string $body, array $data = []): array
    {
        $title = trim(preg_replace('/\s+/u', ' ', $title));
        $body = trim(preg_replace('/\s+/u', ' ', $body));
        if ($title === '') {
            return ['devices' => 0, 'users' => 0, 'sent' => 0, 'failed' => 0, 'dead' => 0];
        }
        if (mb_strlen($body) > 240) $body = mb_substr($body, 0, 239) . '…';

        $stmt = $this->pdo->query('SELECT token, user_id FROM device_push_tokens ORDER BY id');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return ['devices' => 0, 'users' => 0, 'sent' => 0, 'failed' => 0, 'dead' => 0];
        }

        $users = [];
        $tokens = [];
        foreach ($rows as $r) {
            $tokens[] = ['token' => (string)$r['token']];
            $users[(int)$r['user_id']] = true;
        }

        $payload = array_merge(['broadcast' => '1', 'screen' => 'Home'], $data);
        $messages = [];
        foreach ($tokens as $t) {
            $messages[] = [
                'to' => $t['token'],
                'title' => $title,
                'body' => $body,
                'sound' => 'default',
                'priority' => 'high',
                'data' => $payload,
                // Its own channel, so an announcement can be given its own
                // sound and importance without touching the message channel.
                'channelId' => 'announcements',
                // One notice replaces the last notice of the same day rather
                // than stacking a column of them in the shade.
                'collapseId' => 'broadcast-' . date('Ymd'),
                'threadId' => 'broadcasts',
            ];
        }

        $sent = 0;
        $failed = 0;
        $dead = 0;
        $offset = 0;
        foreach (array_chunk($messages, 100) as $chunk) {
            $chunkTokens = array_slice($tokens, $offset, count($chunk));
            $offset += count($chunk);
            $stats = $this->send($chunk, $chunkTokens);
            $sent += $stats['sent'];
            $failed += $stats['failed'];
            $dead += $stats['dead'];
        }

        return [
            'devices' => count($tokens),
            'users' => count($users),
            'sent' => $sent,
            'failed' => $failed,
            'dead' => $dead,
        ];
    }

    /**
     * Expo answers with one ticket per notification, in the order they were sent,
     * so the nth reply belongs to the nth token. A ticket that says the device is
     * gone is the only honest way to learn a token is dead, and this is where the
     * row dies instead of failing every message forever.
     *
     * @return array{sent:int, failed:int, dead:int}
     */
    private function send(array $messages, array $tokens): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'dead' => 0];
        if (!function_exists('curl_init') || !$messages) {
            $stats['failed'] = count($messages);
            return $stats;
        }

        $ch = curl_init('https://exp.host/--/api/v2/push/send');
        // The shape of what is being sent, written down before it goes. A push
        // that does not arrive is invisible from the outside, so the only way
        // to know what the phone actually received is to have written it down.
        // The message itself is not written - only the parts that decide
        // whether it can be drawn at all.
        $first = $messages[0] ?? [];
        error_log(sprintf(
            'push: sending %d message(s) to %d phone(s); shape: title=%s body=%s tag=%s channel=%s category=%s image=%s',
            count($messages),
            count($tokens),
            isset($first['title']) ? 'yes' : 'no',
            isset($first['body']) ? 'yes' : 'no',
            isset($first['tag']) ? (string)$first['tag'] : '-',
            isset($first['channelId']) ? (string)$first['channelId'] : '-',
            isset($first['categoryId']) ? (string)$first['categoryId'] : '-',
            isset($first['richContent']['image']) ? 'yes' : 'no'
        ));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(array_values($messages), JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Encoding: gzip, deflate',
                'Content-Type: application/json',
                'host: exp.host',
            ],
            CURLOPT_RETURNTRANSFER => true,
            // Measured from this machine: one ticket costs about five seconds.
            // The response to the sender has already gone out by the time this
            // runs, so the only cost is a busy worker - and a timeout short
            // enough to cut Expo off is a notification quietly never sent.
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $res = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($res === false || $status >= 400) {
            // A push that failed must not be a secret. The health check reads
            // this log, so the failure can be seen instead of guessed at.
            error_log(sprintf(
                'push: the push service refused the batch (http %d): %s',
                $status,
                substr((string)$res, 0, 200)
            ));
            $stats['failed'] = count($messages);
            return $stats;
        }

        $body = json_decode((string)$res, true);
        $tickets = array_values((array)($body['data'] ?? []));
        $dead = [];
        foreach ($tickets as $i => $ticket) {
            if (!is_array($ticket)) continue;
            $err = (string)($ticket['details']['error'] ?? '');
            $msg = (string)($ticket['message'] ?? '');
            $ticketId = (string)($ticket['id'] ?? '');
            $status2 = (string)($ticket['status'] ?? '');
            // What the push service said about this phone. The message body is
            // never written down - only what the service said about the
            // delivery itself.
            error_log(sprintf(
                'push: ticket %s status=%s error=%s token=%s message=%s',
                $ticketId !== '' ? $ticketId : '-',
                $status2 !== '' ? $status2 : '-',
                $err !== '' ? $err : '-',
                substr((string)($tokens[$i]['token'] ?? ''), -12),
                substr($msg, 0, 140)
            ));
            $gone = $err === 'DeviceNotRegistered' || stripos($msg, 'DeviceNotRegistered') !== false;
            if ($gone) {
                $stats['dead']++;
                if (isset($tokens[$i]['token'])) $dead[] = (string)$tokens[$i]['token'];
                continue;
            }
            // Expo says "error" on a ticket it could not deliver, for any reason
            // other than a device that is gone. Both are failures, but only one
            // of them means the phone should stop being called.
            if ((string)($ticket['status'] ?? '') === 'error') {
                $stats['failed']++;
                continue;
            }
            $stats['sent']++;
        }
        // A ticket Expo did not answer for is a ticket nobody received.
        $stats['failed'] += max(0, count($messages) - count($tickets));

        if ($dead) {
            $in = implode(',', array_fill(0, count($dead), '?'));
            $this->pdo->prepare("DELETE FROM device_push_tokens WHERE token IN ($in)")->execute($dead);
        }
        return $stats;
    }
}

/**
 * The picture lives under the uploads folder with the rest of the site's files,
 * but a phone cannot follow a relative path - it needs the whole address, and the
 * app already knows which host to ask.
 */
function api_push_asset_url(?string $file): string
{
    $file = trim((string)$file);
    if ($file === '') return '';
    if (preg_match('#^(https?:)?//#i', $file)) return $file;
    if (function_exists('api_url')) return (string)api_url($file);
    if (defined('SITE_URL')) {
        return SITE_URL . '/' . ltrim(str_replace('\\', '/', $file), '/');
    }
    return $file;
}

/**
 * Queue work to run after the person has already got their answer.
 *
 * Both notification routes are a conversation with another machine, and shared
 * hosting can spend seconds on one. A message that is stored and already on the
 * sender's screen must not wait for a push gateway, so the send is parked here
 * and the layer that finishes the response runs it: api_out() for the app, and
 * the end of the send block in api_messages.php for the website.
 */
function msb_after_response(callable $job): void
{
    if (!isset($GLOBALS['msb_deferred']) || !is_array($GLOBALS['msb_deferred'])) {
        $GLOBALS['msb_deferred'] = [];
    }
    $GLOBALS['msb_deferred'][] = $job;
}

function msb_flush_response_jobs(): void
{
    $jobs = $GLOBALS['msb_deferred'] ?? [];
    $GLOBALS['msb_deferred'] = [];
    if (!$jobs) return;

    ignore_user_abort(true);
    if (session_status() === PHP_SESSION_ACTIVE) {
        // The lock is the real reason a late push stalls a whole browser tab:
        // every other request from that person waits behind it.
        session_write_close();
    }

    foreach ($jobs as $job) {
        try {
            $job();
        } catch (Throwable $e) {
            // A notification that fails stays invisible. The chat list catches up
            // by itself, which is what makes silence safe here.
        }
    }
}

/**
 * Tell the other side about a message, on every surface they use: the phone,
 * and the browser tab of the website that already had its own web push.
 */
function msb_notify_message(PDO $pdo, int $conversationId, int $senderId, string $body, int $messageId): void
{
    msb_after_response(static function () use ($pdo, $conversationId, $senderId, $body, $messageId) {
        $push = new Push($pdo);
        $push->notifyNewMessage($conversationId, $senderId, $body, $messageId);

        $recipient = $push->recipientFor($conversationId, $senderId);
        if ($recipient <= 0) return;

        $file = __DIR__ . '/../includes/WebPushService.php';
        if (!is_file($file)) return;
        require_once $file;

        $name = $pdo->prepare('SELECT name FROM users WHERE id = ?');
        $name->execute([$senderId]);
        $from = (string)($name->fetchColumn() ?: 'Someone');
        $preview = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($body))), 0, 80);

        (new WebPushService($pdo))->sendToUser(
            $recipient,
            '💬 New message from ' . $from,
            $preview,
            SITE_URL . '/conversation.php?with=' . $senderId
        );
    });
}

/** The typing line, queued the same way as the message itself. */
function msb_notify_typing(PDO $pdo, int $conversationId, int $senderId): void
{
    msb_after_response(static function () use ($pdo, $conversationId, $senderId) {
        (new Push($pdo))->notifyTyping($conversationId, $senderId);
    });
}
