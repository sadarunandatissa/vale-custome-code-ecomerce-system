<?php
header('Content-Type: application/json; charset=utf-8');

function newsletter_response($status, $ok, $message)
{
    http_response_code($status);
    echo json_encode(['ok' => $ok, 'msg' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    newsletter_response(405, false, 'Use the signup form to subscribe.');
}

$email = trim($_POST['email'] ?? '');
if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    newsletter_response(422, false, 'Enter a valid email address.');
}

try {
    require_once __DIR__ . '/includes/db.php';
    $stmt = $pdo->prepare(
        'INSERT INTO newsletter_subscribers (email) VALUES (?) ON DUPLICATE KEY UPDATE email = VALUES(email)'
    );
    $stmt->execute([strtolower($email)]);
} catch (PDOException $e) {
    error_log('Newsletter subscription failed: ' . $e->getMessage());
    newsletter_response(500, false, 'Subscription is temporarily unavailable. Please try again later.');
}

newsletter_response(200, true, 'Thanks for subscribing!');
