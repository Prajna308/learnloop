<?php
// download.php – serves a note PDF and increments download count
session_start();
require_once 'includes/config.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(400); die('Invalid request.'); }

$db   = getDB();
$stmt = $db->prepare('SELECT filename, original_name FROM notes WHERE id=?');
$stmt->bind_param('i', $id);
$stmt->execute();
$note = $stmt->get_result()->fetch_assoc();

if (!$note) { http_response_code(404); die('Note not found.'); }

$filePath = UPLOAD_DIR . $note['filename'];
if (!file_exists($filePath)) { http_response_code(404); die('File not found on server.'); }

// Students can only download notes from their own department
if ($_SESSION['role'] === 'student') {
    $chk = $db->prepare('SELECT id FROM notes WHERE id=? AND department=?');
    $chk->bind_param('is', $id, $_SESSION['department']);
    $chk->execute();
    if ($chk->get_result()->num_rows === 0) { http_response_code(403); die('Access denied.'); }
}

// Increment download count
$db->query("UPDATE notes SET downloads = downloads + 1 WHERE id = $id");

// Serve file
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . addslashes($note['original_name']) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache');
readfile($filePath);
exit;
