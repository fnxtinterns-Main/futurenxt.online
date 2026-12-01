<?php
/**
 * FutureNxt Form Handler
 * Handles Contact Inquiries and Affiliate Registrations cleanly.
 * Logs submissions in tabular format and sends email notifications.
 */

define('NOTIFY_EMAIL', 'india.futurenxt@gmail.com');
define('LOG_FILE', __DIR__ . '/submissions.log');

/**
 * Append a submission row to submissions.log in an aligned tabular format.
 */
function log_submission($type, $name, $email, $phone, $city, $track, $message = '-') {
    $clean = function($val, $max = 0) {
        $val = str_replace(["\r", "\n", "|"], [' ', ' ', '/'], trim((string)$val));
        if ($val === '') $val = '-';
        return ($max > 0 && strlen($val) > $max) ? substr($val, 0, $max - 3) . '...' : $val;
    };

    $header = sprintf(
        "%-19s | %-9s | %-22s | %-30s | %-18s | %-16s | %-18s | %s\n%s\n",
        'Date', 'Type', 'Name', 'Email', 'Phone / Subject', 'City', 'Track', 'Message',
        str_repeat('-', 155)
    );

    if (!file_exists(LOG_FILE) || filesize(LOG_FILE) === 0) {
        @file_put_contents(LOG_FILE, $header, FILE_APPEND | LOCK_EX);
    }

    $row = sprintf(
        "%-19s | %-9s | %-22s | %-30s | %-18s | %-16s | %-18s | %s\n",
        date('Y-m-d H:i:s'),
        $clean($type, 9),
        $clean($name, 22),
        $clean($email, 30),
        $clean($phone, 18),
        $clean($city, 16),
        $clean($track, 18),
        $clean($message)
    );

    @file_put_contents(LOG_FILE, $row, FILE_APPEND | LOCK_EX);
}

/**
 * Send notification email to NOTIFY_EMAIL.
 */
function send_notification($subject, $body, $reply_to = '') {
    $headers = "From: FutureNxt Website <noreply@futurenxt.online>\r\n";
    if ($reply_to !== '' && filter_var($reply_to, FILTER_VALIDATE_EMAIL)) {
        $headers .= "Reply-To: " . $reply_to . "\r\n";
    }
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail(NOTIFY_EMAIL, $subject, $body, $headers);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_type = isset($_POST['form_type']) ? trim($_POST['form_type']) : '';
    $is_affiliate = ($form_type === 'affiliate' || isset($_POST['affi']));
    $is_contact = ($form_type === 'contact' || isset($_POST['sendmail']));

    // Honeypot anti-spam check: bots fill hidden 'website' field
    if (!empty($_POST['website'])) {
        header("Location: " . ($is_affiliate ? "affiliates?status=success" : ($is_contact ? "contact?status=sent" : "./")));
        exit;
    }

    if ($is_affiliate) {
        $name     = isset($_POST['name']) ? strip_tags(trim($_POST['name'])) : '';
        $email    = isset($_POST['email']) ? filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL) : '';
        $mobile   = isset($_POST['mobile']) ? strip_tags(trim($_POST['mobile'])) : '';
        $city     = isset($_POST['city']) ? strip_tags(trim($_POST['city'])) : '';
        $category = isset($_POST['category']) ? strip_tags(trim($_POST['category'])) : 'General';

        log_submission('AFFILIATE', $name, $email, $mobile, $city, $category);

        $subject = "New Affiliate Registration: $name ($category)";
        $body = "New Affiliate Registration received on FutureNxt:\n\n"
              . "Name:         $name\n"
              . "Phone Number: $mobile\n"
              . "Email:        $email\n"
              . "City:         $city\n"
              . "Track:        $category\n"
              . "Submitted At: " . date('Y-m-d H:i:s') . "\n";
        send_notification($subject, $body, $email);

        header("Location: affiliates?status=success");
        exit;
    }

    if ($is_contact) {
        $name    = isset($_POST['name']) ? strip_tags(trim($_POST['name'])) : '';
        $email   = isset($_POST['email']) ? filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL) : '';
        $contact = isset($_POST['contact']) ? strip_tags(trim($_POST['contact'])) : '';
        $message = isset($_POST['message']) ? strip_tags(trim($_POST['message'])) : '';

        log_submission('CONTACT', $name, $email, $contact, '-', '-', $message);

        $subject = "New Contact Inquiry: $name";
        $body = "New Contact Inquiry received on FutureNxt:\n\n"
              . "Name:            $name\n"
              . "Email:           $email\n"
              . "Phone / Subject: $contact\n"
              . "Message:\n$message\n\n"
              . "Submitted At:    " . date('Y-m-d H:i:s') . "\n";
        send_notification($subject, $body, $email);

        header("Location: contact?status=sent");
        exit;
    }
}

header("Location: ./");
exit;
