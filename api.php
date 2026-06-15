<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/bootstrap.php';

header('Content-Type: application/json');

$action = (string) ($_GET['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

try {
    switch ($action) {
        case 'subscribe':
            $email = trim((string) ($_POST['email'] ?? ''));
            if ($email === '') {
                echo json_encode(['success' => false, 'error' => 'Email address is required.']);
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'error' => 'Please enter a valid email address.']);
                exit;
            }
            if (add_subscriber($email)) {
                echo json_encode(['success' => true, 'message' => 'Thank you for subscribing!']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Could not subscribe. Please try again later.']);
            }
            exit;

        case 'comment':
            // Custom CSRF verification for JSON output
            $token = (string) ($_POST['_token'] ?? '');
            if ($token === '' || !hash_equals((string) ($_SESSION['_csrf_token'] ?? ''), $token)) {
                http_response_code(419);
                echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh the page and try again.']);
                exit;
            }

            $postId = (int) ($_POST['post_id'] ?? 0);
            $parentId = isset($_POST['parent_id']) && (int)$_POST['parent_id'] > 0 ? (int)$_POST['parent_id'] : null;
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $content = trim((string) ($_POST['content'] ?? ''));

            if ($postId <= 0 || $name === '' || $email === '' || $content === '') {
                echo json_encode(['success' => false, 'error' => 'All fields are required.']);
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'error' => 'Please enter a valid email address.']);
                exit;
            }

            if (create_comment($postId, $name, $email, $content, $parentId)) {
                echo json_encode(['success' => true, 'message' => 'Your comment has been submitted and is awaiting approval.']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Could not submit comment. Please try again.']);
            }
            exit;

        case 'poll_vote':
            $optionId = (int) ($_POST['option_id'] ?? 0);
            $pollId = (int) ($_POST['poll_id'] ?? 0);

            if ($optionId <= 0 || $pollId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid choice.']);
                exit;
            }

            $cookieName = 'vouds_poll_voted_' . $pollId;
            if (isset($_COOKIE[$cookieName])) {
                echo json_encode(['success' => false, 'error' => 'You have already voted in this poll.']);
                exit;
            }

            if (vote_poll_option($optionId)) {
                setcookie($cookieName, '1', time() + (86400 * 30), '/');
                
                // Fetch updated poll options
                $poll = fetch_active_poll();
                $options = $poll ? $poll['options'] : [];
                
                echo json_encode(['success' => true, 'options' => $options]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Unable to record vote.']);
            }
            exit;

        case 'live_search':
            $q = trim((string) ($_POST['q'] ?? ''));
            if ($q === '') {
                echo json_encode(['success' => true, 'results' => []]);
                exit;
            }

            $results = db_fetch_all(
                'SELECT p.title, p.slug, p.image_url, c.name AS category_name
                 FROM posts p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.status = "published" AND (p.title LIKE :query1 OR p.excerpt LIKE :query2)
                 ORDER BY p.published_at DESC
                 LIMIT 5',
                [
                    ':query1' => '%' . $q . '%',
                    ':query2' => '%' . $q . '%',
                ]
            );

            echo json_encode(['success' => true, 'results' => $results]);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid Action']);
            exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
    exit;
}
