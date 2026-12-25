<?php
// Loaded first by every page: session, database connection and shared functions.
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') ? '1' : '0'); // errors go to the server log
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => ($_SERVER['HTTPS'] ?? '') === 'on', 'use_strict_mode' => true]);
date_default_timezone_set('Asia/Dhaka');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    // These defaults match a fresh XAMPP installation
    $conn = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', getenv('DB_NAME') ?: 'research_connect');
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+06:00'");
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not connect to the database. Is MySQL running, and did you import research_connect.sql?');
}

// Files in api/ need ../ in front of every address
define('ROOT', basename(dirname($_SERVER['SCRIPT_NAME'])) === 'api' ? '../' : '');

/** Each field of research and its colour. */
const CATEGORIES = ['Agriculture' => '#63d08c', 'Environment' => '#8fd3ff', 'Education' => '#ffd60a', 'Health' => '#ff9b94', 'Technology' => '#c5b4ff', 'Other' => '#ffc99b'];
const PROJECT_STATUSES = ['seeking_funding' => 'Seeking funding', 'in_progress' => 'In progress', 'completed' => 'Completed'];
const ROLES = ['researcher' => 'Researcher', 'collaborator' => 'Collaborator', 'investor' => 'Investor', 'admin' => 'Admin'];
const SORTS = ['new' => 'Newest first', 'soon' => 'Closing soon', 'close' => 'Closest to its goal'];

/** Escapes text for HTML. */
function h($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): never
{
    header("Location: $to");
    exit;
}

/** Trimmed text from a form, or from the address bar with get(). Never fails on odd input. */
function post(string $name): string
{
    return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
}

function get(string $name): string
{
    return is_string($_GET[$name] ?? null) ? trim($_GET[$name]) : '';
}

/** Runs a prepared query. Returns the rows of a SELECT, or an empty list. */
function query(string $sql, array $params = []): array
{
    global $conn;
    $result = $conn->execute_query($sql, $params);
    return $result instanceof mysqli_result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/** The first column of the first row. */
function value(string $sql, array $params = [])
{
    $row = query($sql, $params)[0] ?? [];
    return $row ? reset($row) : null;
}

function user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function user_type(): string
{
    return $_SESSION['user_type'] ?? '';
}

function dashboard_url(): string
{
    return user_type() === 'admin' ? 'admin.php' : user_type() . '_dashboard.php';
}

/** Only signed-in people may continue, optionally only those of one type. */
function require_login(string $type = ''): void
{
    if (!user_id()) {
        $here = basename($_SERVER['SCRIPT_NAME']) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
        redirect('login.php' . ($_SERVER['REQUEST_METHOD'] === 'GET' ? '?next=' . urlencode($here) : ''));
    }
    if ($type !== '' && user_type() !== $type) {
        redirect(dashboard_url());
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [$type, $message];
}

/** Sends the visitor back to a form with a message, and keeps what they typed (never passwords). */
function fail(string $back, string $message): never
{
    flash($message, 'error');
    $_SESSION['old'] = array_filter($_POST, fn($v, $k) => is_string($v) && !str_contains($k, 'password') && $k !== 'csrf', ARRAY_FILTER_USE_BOTH);
    redirect($back);
}

/** What the visitor typed before a form came back with a problem. */
function old(string $name, $default = ''): string
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return (string) ($old[$name] ?? $default);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Hidden field that proves a form was sent from this website. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** True when a genuine form was submitted. A form without a valid token goes back to $back. */
function form_sent(string $back): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!hash_equals($_SESSION['csrf'] ?? '-', post('csrf'))) {
        fail($back, 'The page was open for too long. Please try again.');
    }
    return true;
}

// A suspended account is signed out on its next page
if (user_id()) {
    $me = query('SELECT username, full_name, user_type FROM users WHERE id = ? AND is_active = 1', [user_id()])[0] ?? null;
    if ($me) {
        $_SESSION['user_type'] = $me['user_type'];
        $_SESSION['name'] = $me['full_name'] ?: $me['username'];
    } else {
        $_SESSION = [];
        flash('You have been signed out. Contact us if you think this is a mistake.', 'warning');
    }
}

function money($amount): string
{
    return '$' . number_format((float) $amount);
}

function shorten(string $text, int $length = 100): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    return rtrim(preg_replace('/\s+\S*$/u', '', $cut), ' ,.;:') . '…'; // never in the middle of a word
}

/** "Physics, Field work" as a list. */
function skills(?string $text): array
{
    return array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $text)))));
}

function percent(array $project): int
{
    return $project['funding_goal'] > 0 ? (int) min(100, floor($project['funds_raised'] / $project['funding_goal'] * 100)) : 0;
}

/** "Closes today", "12 days left", or nothing when there is no closing date. */
function days_left(array $project): string
{
    if (!$project['deadline'] || $project['status'] !== 'seeking_funding') {
        return '';
    }
    $days = (int) (new DateTime('today'))->diff(new DateTime($project['deadline']))->format('%r%a');
    return $days < 0 ? 'Closed for pledges' : ($days === 0 ? 'Closes today' : ($days === 1 ? '1 day left' : "$days days left"));
}

/** Can people still pledge? */
function is_open(array $project): bool
{
    return $project['status'] === 'seeking_funding' && (!$project['deadline'] || $project['deadline'] >= date('Y-m-d'));
}

/** Projects that match the filters in $f. Returns [rows, total]. Unknown or odd values are ignored. */
function find_projects(array $f, int $limit, int $offset = 0): array
{
    $text = fn(string $k): string => is_string($f[$k] ?? null) ? trim($f[$k]) : '';
    $where = ['p.is_hidden = 0', 'u.is_active = 1'];
    $params = [];
    if ($text('q') !== '') {
        $where[] = '(p.title LIKE ? OR p.description LIKE ? OR p.skills_needed LIKE ? OR u.full_name LIKE ?)';
        array_push($params, ...array_fill(0, 4, '%' . $text('q') . '%'));
    }
    if ($text('institution') !== '') {
        $where[] = 'u.institution LIKE ?';
        $params[] = '%' . $text('institution') . '%';
    }
    foreach (['category' => CATEGORIES, 'status' => PROJECT_STATUSES] as $field => $known) {
        if (isset($known[$text($field)])) {
            $where[] = "p.$field = ?";
            $params[] = $text($field);
        }
    }
    $order = [
        'soon' => "(p.status = 'seeking_funding' AND p.deadline >= CURDATE()) DESC, p.deadline, ",
        'close' => "(p.status = 'seeking_funding') DESC, p.funds_raised / GREATEST(p.funding_goal, 1) DESC, ",
    ][$text('sort')] ?? '';
    $from = 'FROM projects p JOIN users u ON u.id = p.researcher_id WHERE ' . implode(' AND ', $where);
    return [
        query("SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name, u.institution $from ORDER BY $order p.created_at DESC, p.id DESC LIMIT $limit OFFSET $offset", $params),
        (int) value("SELECT COUNT(*) $from", $params),
    ];
}

/** Project ids the visitor has saved, as [id => true]. */
function saved_ids(): array
{
    static $ids = null;
    return $ids ??= user_id() ? array_fill_keys(array_column(query('SELECT project_id FROM saved_projects WHERE user_id = ?', [user_id()]), 'project_id'), true) : [];
}

/** True when two people took part in the same project, as researcher, approved collaborator or investor. */
function worked_together(int $a, int $b): bool
{
    $members = "SELECT id AS project_id, researcher_id AS member_id FROM projects
        UNION SELECT project_id, collaborator_id FROM collaborations WHERE status = 'approved'
        UNION SELECT project_id, investor_id FROM investments";
    return $a !== $b && query("SELECT 1 FROM ($members) x JOIN ($members) y ON x.project_id = y.project_id WHERE x.member_id = ? AND y.member_id = ? LIMIT 1", [$a, $b]) !== [];
}

function send_message(int $from, int $to, string $subject, string $body): void
{
    query('INSERT INTO messages (sender_id, recipient_id, subject, body) VALUES (?, ?, ?, ?)', [$from, $to, mb_substr($subject, 0, 255), $body]);
}

/** Eight wrong passwords pause the logins of one account for a quarter of an hour. */
function too_many_tries(string $email): bool
{
    return value('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND tried_at > NOW() - INTERVAL 15 MINUTE', [$email]) >= 8;
}

function count_try(string $email, bool $worked): void
{
    if ($worked) {
        query('DELETE FROM login_attempts WHERE email = ? OR tried_at < NOW() - INTERVAL 1 DAY', [$email]);
    } else {
        query('INSERT INTO login_attempts (email) VALUES (?)', [$email]);
    }
}

/** Running projects that need at least one of these skills. */
function projects_for(array $skills, int $limit = 6): array
{
    $mine = array_map('mb_strtolower', $skills);
    $open = array_filter(find_projects([], 500)[0], fn($p) => $p['status'] !== 'completed' && array_intersect(array_map('mb_strtolower', skills($p['skills_needed'])), $mine));
    return array_slice($open, 0, $limit);
}

/** Saves an uploaded photo and returns its address. Returns null when nothing was chosen, and false for a bad file. */
function save_photo(string $field): string|false|null
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    // Decide by the file's contents, never by the name the visitor gave it
    $good = !is_array($file['error']) && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 5 * 1024 * 1024;
    $type = $good ? [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][@getimagesize($file['tmp_name'])[2] ?? 0] ?? null : null;
    $name = 'uploads/' . bin2hex(random_bytes(12)) . ".$type";
    return $type && move_uploaded_file($file['tmp_name'], __DIR__ . "/../$name") ? $name : false;
}

function delete_photo(?string $url): void
{
    $path = __DIR__ . '/../uploads/' . basename((string) $url);
    if (str_starts_with((string) $url, 'uploads/') && is_file($path)) {
        unlink($path);
    }
}

require_once __DIR__ . '/layout.php';
