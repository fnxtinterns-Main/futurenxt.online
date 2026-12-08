<?php
/**
 * FutureNxt Form Handler
 * Handles Contact Inquiries and Affiliate Registrations cleanly.
 * Logs submissions in tabular format and sends email notifications.
 */

$env_path = __DIR__ . '/.env';
$env = file_exists($env_path) ? (@parse_ini_file($env_path) ?: []) : [];
define('GOOGLE_SCRIPT_URL', $env['GOOGLE_SCRIPT_URL'] ?? '');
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
 * Send submission data to Google Apps Script Web App (logs to Google Sheet + emails india.futurenxt@gmail.com).
 */
function send_to_google_sheet($payload) {
    if (GOOGLE_SCRIPT_URL === '' || !function_exists('curl_init')) {
        return false;
    }
    $ch = curl_init(GOOGLE_SCRIPT_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 8,
    ]);
    $response = @curl_exec($ch);
    curl_close($ch);
    return $response !== false;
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

        send_to_google_sheet([
            'type'  => 'AFFILIATE',
            'name'  => $name,
            'email' => $email,
            'phone' => $mobile,
            'city'  => $city,
            'track' => $category,
        ]);

        header("Location: affiliates?status=success");
        exit;
    }

    if ($is_contact) {
        $name    = isset($_POST['name']) ? strip_tags(trim($_POST['name'])) : '';
        $email   = isset($_POST['email']) ? filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL) : '';
        $contact = isset($_POST['contact']) ? strip_tags(trim($_POST['contact'])) : '';
        $message = isset($_POST['message']) ? strip_tags(trim($_POST['message'])) : '';

        log_submission('CONTACT', $name, $email, $contact, '-', '-', $message);

        send_to_google_sheet([
            'type'    => 'CONTACT',
            'name'    => $name,
            'email'   => $email,
            'phone'   => $contact,
            'message' => $message,
        ]);

        header("Location: contact?status=sent");
        exit;
    }
}

header("Location: ./");
exit;
