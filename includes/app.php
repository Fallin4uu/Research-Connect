<?php
// Loaded first by every page: session, database connection and shared functions.
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    // These defaults match a fresh XAMPP installation
    $conn = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', getenv('DB_NAME') ?: 'research_connect');
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not connect to the database. Is MySQL running, and did you import research_connect.sql?');
}

const CATEGORIES = ['Agriculture', 'Environment', 'Education', 'Health', 'Technology', 'Other'];
const PROJECT_STATUSES = ['seeking_funding' => 'Seeking funding', 'in_progress' => 'In progress', 'completed' => 'Completed'];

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

function user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function user_type(): string
{
    return $_SESSION['user_type'] ?? '';
}

/** Only signed-in people may continue, optionally only those of one type. */
function require_login(string $type = ''): void
{
    if (!user_id() || ($type !== '' && user_type() !== $type)) {
        redirect(user_id() ? user_type() . '_dashboard.php' : 'login.html');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [$type, $message];
}

function show_flash(): void
{
    if (isset($_SESSION['flash'])) {
        [$type, $message] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<p class="notice notice-' . $type . '" role="status">' . h($message) . '</p>';
    }
}

/** Hidden field that proves a form was sent from this website. */
function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

/** True when a genuine form was submitted. A form without a valid token goes back to $back. */
function form_sent(string $back): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!hash_equals($_SESSION['csrf'] ?? '-', post('csrf'))) {
        flash('Your session expired. Please try again.', 'error');
        redirect($back);
    }
    return true;
}

function money($amount): string
{
    return '$' . number_format((float) $amount);
}

function shorten(string $text, int $length = 100): string
{
    return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '...' : $text;
}

function options(array $choices, string $selected): string
{
    $html = '';
    foreach ($choices as $value => $label) {
        $html .= '<option value="' . h($value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    return $html;
}

/** True when two people took part in the same project, as researcher, approved collaborator or investor. */
function worked_together(int $a, int $b): bool
{
    $members = "SELECT id AS project_id, researcher_id AS member_id FROM projects
        UNION SELECT project_id, collaborator_id FROM collaborations WHERE status = 'approved'
        UNION SELECT project_id, investor_id FROM investments";
    return $a !== $b && query("SELECT 1 FROM ($members) x JOIN ($members) y ON x.project_id = y.project_id WHERE x.member_id = ? AND y.member_id = ? LIMIT 1", [$a, $b]) !== [];
}

function review_list(array $reviews): string
{
    if (!$reviews) {
        return '<p>No reviews yet.</p>';
    }
    $html = '';
    foreach ($reviews as $review) {
        $html .= '<div class="review-card"><p aria-label="' . (int) $review['rating'] . ' out of 5">' . str_repeat('⭐', (int) $review['rating']) . '</p><p>' . nl2br(h($review['comment']))
            . '</p><small>by ' . h($review['reviewer_name']) . ' on ' . date('M j, Y', strtotime($review['created_at'])) . '</small></div>';
    }
    return $html;
}

/** The rating and comment fields shared by both review forms. */
function review_form(): string
{
    return '<form method="post" class="form-container">' . csrf_field() . '
        <input type="hidden" name="action" value="review">
        <div class="input-group"><label for="rating">Rating</label><select id="rating" name="rating" required>'
        . options([5 => '5 - Excellent', 4 => '4 - Good', 3 => '3 - Average', 2 => '2 - Poor', 1 => '1 - Bad'], '5') . '</select></div>
        <div class="input-group"><label for="comment">Comment</label><textarea id="comment" name="comment" rows="4" maxlength="2000" required></textarea></div>
        <button type="submit" class="btn btn-primary">Send Review</button>
    </form>';
}

/** Start of a page for signed-in people: menu on the left, content on the right. */
function dashboard_start(string $title, string $intro = ''): void
{
    $unread = query("SELECT COUNT(*) AS n FROM messages WHERE recipient_id = ? AND is_read = 0 AND status = 'active'", [user_id()])[0]['n'];
    $links = [user_type() . '_dashboard.php' => 'Dashboard', 'projects.php' => 'Discover Projects', 'messages.php' => 'Messages' . ($unread ? " ($unread)" : ''), 'profile.php' => 'Profile', 'settings.php' => 'Settings', 'logout.php' => 'Logout'];
    page_head($title);
    echo '<div class="dashboard-container"><aside class="sidebar"><h2 class="sidebar-logo">ResearchConnect</h2><nav class="sidebar-nav">';
    foreach ($links as $file => $label) {
        echo '<a href="' . $file . '"' . ($file === basename($_SERVER['SCRIPT_NAME']) ? ' class="active"' : '') . '>' . $label . '</a>';
    }
    echo '</nav></aside><main class="main-content"><header class="dashboard-header"><h1>' . h($title) . '</h1>' . ($intro ? '<p>' . h($intro) . '</p>' : '') . '</header>';
    show_flash();
}

function dashboard_end(): void
{
    echo '</main></div></body></html>';
}

/** Start of a page everyone can see. */
function public_start(string $title): void
{
    page_head($title);
    $account = user_id()
        ? '<li><a href="' . user_type() . '_dashboard.php" class="nav-link">Dashboard</a></li><li><a href="logout.php" class="nav-link">Logout</a></li>'
        : '<li><a href="login.html" class="nav-link">Login</a></li><li><a href="registration.html" class="btn btn-primary nav-btn">Register</a></li>';
    echo '<nav class="navbar"><div class="container navbar-container"><a href="home.html" class="logo">ResearchConnect</a><ul class="nav-links">
        <li><a href="home.html" class="nav-link">Home</a></li><li><a href="projects.php" class="nav-link">Discover Projects</a></li>
        <li><a href="aboutus.html" class="nav-link">About Us</a></li><li><a href="contactus.html" class="nav-link">Contact</a></li>' . $account . '</ul></div></nav>';
}

function public_end(): void
{
    // The footer is the one in home.html, so there is only one copy to keep up to date
    preg_match('~<footer.*?</footer>~s', file_get_contents(__DIR__ . '/../home.html'), $footer);
    echo ($footer[0] ?? '') . '</body></html>';
}

function page_head(string $title): void
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . h($title) . ' - ResearchConnect</title><link rel="stylesheet" href="style.css"></head><body>';
}
