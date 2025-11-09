<?php
require_once __DIR__ . '/../config.php';
require_json();
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = (int) ($input['id'] ?? 0);
$title = trim($input['title'] ?? '');
$content = $input['content'] ?? '';

if ($id <= 0 || $title === '' || $content === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid payload']);
	exit;
}

$userId = (int) $_SESSION['user_id'];
$conn = get_db_connection();

// Ensure ownership
$check = $conn->prepare('SELECT user_id FROM `blogPost` WHERE id = ?');
$check->bind_param('i', $id);
$check->execute();
$check->bind_result($ownerId);
if (!$check->fetch()) {
	http_response_code(404);
	echo json_encode(['error' => 'Post not found']);
	$check->close();
	$conn->close();
	exit;
}
$check->close();

if ((int)$ownerId !== $userId) {
	http_response_code(403);
	echo json_encode(['error' => 'Forbidden']);
	$conn->close();
	exit;
}

$stmt = $conn->prepare('UPDATE `blogPost` SET title = ?, content = ? WHERE id = ?');
$stmt->bind_param('ssi', $title, $content, $id);

if ($stmt->execute()) {
	echo json_encode(['success' => true]);
} else {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to update post']);
}

$stmt->close();
$conn->close();

?>





