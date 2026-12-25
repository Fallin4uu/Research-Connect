<?php
// Saves a project for later, or takes it off the list. Called by site.js
require '../includes/app.php';
$id = (int) post('id');
if (!user_id()) {
    http_response_code(401);
} elseif ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), post('csrf')) || !query('SELECT id FROM projects WHERE id = ?', [$id])) {
    http_response_code(400);
} else {
    $saved = !isset(saved_ids()[$id]);
    query($saved ? 'INSERT IGNORE INTO saved_projects (user_id, project_id) VALUES (?, ?)' : 'DELETE FROM saved_projects WHERE user_id = ? AND project_id = ?', [user_id(), $id]);
    header('Content-Type: application/json');
    echo json_encode(['saved' => $saved]);
}
