<?php
// The parts pages share: top bar, footer, cards and small pieces

function icon(string $name): string
{
    return "<svg class=\"i\" aria-hidden=\"true\"><use href=\"#i-$name\"/></svg>";
}

/** Prints everything above the page's own content. */
function page_start(string $title, string $description = 'Research projects looking for collaborators and funding.'): void
{
    $here = basename($_SERVER['SCRIPT_NAME']);
    $current = fn(string $page): string => $page === $here ? ' aria-current="page"' : '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | ResearchConnect</title>
<meta name="description" content="<?= h($description) ?>">
<meta name="theme-color" content="#2746ff">
<meta name="csrf" content="<?= csrf_token() ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%232746ff'/%3E%3Cpath d='M10 21 22 11' stroke='%23fff' stroke-width='3'/%3E%3Ccircle cx='10' cy='21' r='5' fill='%23ffc99b'/%3E%3Ccircle cx='22' cy='11' r='4' fill='%23fff'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mona+Sans:wdth,wght@75..125,200..900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script src="site.js" defer></script>
</head>
<body>
<?php readfile(__DIR__ . '/icons.svg'); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
<a class="logo" href="index.php">ResearchConnect</a>
<div class="sheet" id="sheet">
<nav class="menu" aria-label="Main"><i></i>
<?php foreach (['projects.php' => 'Projects'] + (user_id() ? ['people.php' => 'People'] : []) + ['fundingguide.php' => 'Guide', 'aboutus.php' => 'About', 'contactus.php' => 'Contact'] as $page => $label): ?>
<a href="<?= $page ?>"<?= $current($page) ?>><?= $label ?></a>
<?php endforeach; ?>
</nav>
<?php if (user_id()):
    $unread = (int) value("SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0 AND status = 'active'", [user_id()]); ?>
<details class="who">
<summary><?= h($_SESSION['name']) ?><?= $unread ? "<span class=\"count\">$unread</span>" : icon('down') ?></summary>
<ul>
<li><a href="<?= dashboard_url() ?>"<?= $current(dashboard_url()) ?>><?= user_type() === 'admin' ? 'Admin area' : 'Dashboard' ?></a></li>
<li><a href="messages.php"<?= $current('messages.php') ?>>Messages <?= $unread ? "<span class=\"count\">$unread</span>" : '' ?></a></li>
<li><a href="profile.php"<?= $current('profile.php') ?>>Profile</a></li>
<li><a href="settings.php"<?= $current('settings.php') ?>>Settings</a></li>
<li><a href="logout.php">Log out</a></li>
</ul>
</details>
<?php else: ?>
<nav class="menu" aria-label="Account"><a href="login.php"<?= $current('login.php') ?>>Log in</a></nav>
<a class="btn" href="registration.php">Join</a>
<?php endif; ?>
</div>
<button class="burger" type="button" aria-expanded="false" aria-controls="sheet" aria-label="Menu"><?= icon('menu') ?></button>
</header>
<?php
    if (isset($_SESSION['flash'])) {
        [$type, $message] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="say toast ' . (['error' => 'bad', 'warning' => 'warn'][$type] ?? '') . '" role="status"><span>' . h($message) . '</span><button type="button" aria-label="Close">' . icon('x') . '</button></div>';
    }
    echo '<main id="main">';
}

/** "1 project", "4 projects": only the word. */
function plural(int $n, string $one, string $many): string
{
    return $n === 1 ? $one : $many;
}

/** The coloured band with the page's heading. */
function page_head(string $title, string $text = '', string $extra = ''): void
{
    echo '<header class="head"><div class="in"><h1>' . h($title) . '</h1>' . ($text ? '<p class="lead">' . h($text) . '</p>' : '') . $extra . '</div></header>';
}

function page_end(): void
{
    ?>
</main>
<footer class="foot"><div class="in">
<div class="cols">
<div><h3>Projects</h3><ul><li><a href="projects.php">All projects</a></li><li><a href="projects.php?status=seeking_funding&amp;sort=soon">Closing soon</a></li><li><a href="successstories.php">Finished projects</a></li></ul></div>
<div><h3>Take part</h3><ul><li><a href="registration.php?as=researcher">Post a project</a></li><li><a href="registration.php?as=collaborator">Offer a skill</a></li><li><a href="registration.php?as=investor">Fund research</a></li></ul></div>
<div><h3>ResearchConnect</h3><ul><li><a href="aboutus.php">About</a></li><li><a href="fundingguide.php">Guide for researchers</a></li><li><a href="help.php">Help</a></li><li><a href="contactus.php">Contact</a></li></ul></div>
<div><h3>Rules</h3><ul><li><a href="terms.php">Terms</a></li><li><a href="privacy.php">Privacy</a></li></ul></div>
</div>
<a class="word" href="index.php" aria-label="ResearchConnect home page">ResearchConnect</a>
<div class="end"><p>&copy; <?= date('Y') ?> ResearchConnect. The projects, people and pledges shown are samples.</p><p>Designed and built by <a href="https://ashfaqaraf.github.io/">Ashfaq Rahman Khan Araf</a></p></div>
</div></footer>
</body>
</html>
<?php
}

/** A round photo, or the initials in the colour of the person's role. */
function face(array $user): string
{
    $photo = (string) ($user['profile_picture_url'] ?? '');
    if (str_starts_with($photo, 'uploads/')) {
        return '<img class="face" src="' . h($photo) . '" alt="">';
    }
    $words = preg_split('/\s+/', trim(preg_replace('/^(dr|prof|mr|mrs|ms)\.?\s+/i', '', (string) ($user['full_name'] ?: $user['username'])))) ?: ['?'];
    $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    return '<span class="face ' . h($user['user_type'] ?? '') . '" aria-hidden="true">' . h($initials) . '</span>';
}

function colour(array $project): string
{
    return CATEGORIES[$project['category'] ?? ''] ?? CATEGORIES['Other'];
}

/** The project as a dot, with a ring that shows how much is pledged. The map on the first page uses the same shape. */
function dot(array $project): string
{
    $percent = percent($project);
    $length = 2 * M_PI * 44;
    return '<svg class="dot" viewBox="0 0 100 100" role="img" aria-label="' . $percent . '% pledged"><circle cx="50" cy="50" r="34" fill="' . colour($project) . '"/><circle class="track" cx="50" cy="50" r="44"/><circle class="ring" cx="50" cy="50" r="44" stroke-dasharray="' . round($length * $percent / 100, 1) . ' 400" transform="rotate(-90 50 50)"/><text x="50" y="56" text-anchor="middle">' . $percent . '%</text></svg>';
}

function save_button(array $project): string
{
    return '<button type="button" class="save" data-save="' . $project['id'] . '" aria-pressed="' . (isset(saved_ids()[$project['id']]) ? 'true' : 'false') . '" aria-label="Save ' . h($project['title']) . '">' . icon('heart') . '</button>';
}

/** One project as a card. */
function project_card(array $p): string
{
    $skills = array_slice(skills($p['skills_needed']), 0, 3);
    return '<article class="work" style="--c:' . colour($p) . '">' . dot($p) . save_button($p) . '
        <h3><a href="project_details.php?id=' . $p['id'] . '">' . h($p['title']) . '</a></h3>
        <p class="by">' . h($p['researcher_name']) . '</p>
        <p>' . h(shorten($p['description'], 120)) . '</p>'
        . ($skills && $p['status'] !== 'completed' ? '<p class="tags">' . implode('', array_map(fn($s) => '<span class="tag">' . h($s) . '</span>', $skills)) . '</p>' : '')
        . '<p class="state"><b>' . ($p['status'] === 'seeking_funding' ? money($p['funds_raised']) . '</b> of ' . money($p['funding_goal']) : PROJECT_STATUSES[$p['status']] . '</b>')
        . (days_left($p) ? '<span>' . days_left($p) . '</span>' : '') . '</p></article>';
}

function stars($rating): string
{
    $full = (int) round((float) $rating);
    return '<span class="rate" role="img" aria-label="' . $full . ' out of 5">' . str_repeat('★', $full) . '<b>' . str_repeat('★', 5 - $full) . '</b></span>';
}

function review_list(array $reviews, string $empty = 'No reviews yet.'): string
{
    if (!$reviews) {
        return '<p class="mute">' . $empty . '</p>';
    }
    $html = '';
    foreach ($reviews as $r) {
        $html .= '<figure class="said">' . stars($r['rating']) . '<p>' . nl2br(h($r['comment'])) . '</p><figcaption><b>' . h($r['reviewer_name']) . '</b>, ' . date('F Y', strtotime($r['created_at'])) . '</figcaption></figure>';
    }
    return $html;
}

/** The rating and comment fields shared by both review forms. */
function review_form(): string
{
    $stars = '';
    for ($n = 5; $n >= 1; $n--) {
        $stars .= "<input type=\"radio\" name=\"rating\" id=\"r$n\" value=\"$n\" required><label for=\"r$n\" title=\"$n of 5\">★<span class=\"sr\">$n of 5</span></label>";
    }
    return '<form method="post" class="panel flat form">' . csrf_field() . '<input type="hidden" name="action" value="review"><div class="stars">' . $stars . '</div>
        <label class="f">Your review <textarea name="comment" rows="4" maxlength="2000" required></textarea></label><div><button class="btn act">Send review</button></div></form>';
}

function status_tag(string $status): string
{
    [$kind, $text] = ['approved' => ['good', 'On the team'], 'pending' => ['wait', 'Waiting'], 'rejected' => ['off', 'Not this time'], 'seeking_funding' => ['wait', 'Seeking funding'], 'in_progress' => ['good', 'In progress'], 'completed' => ['', 'Completed']][$status] ?? ['', $status];
    return "<span class=\"tag $kind\">$text</span>";
}

/** <option> tags for a select. */
function options(array $choices, $selected): string
{
    $html = '';
    foreach ($choices as $value => $label) {
        $html .= '<option value="' . h($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    return $html;
}

/** A list of projects as rows, used on the dashboards. $side is a function that returns the right side of a row. */
function project_rows(array $projects, callable $side): string
{
    $html = '';
    foreach ($projects as $p) {
        $html .= '<li><div class="with">' . dot($p) . '<div><h3><a href="project_details.php?id=' . $p['id'] . '">' . h($p['title']) . '</a></h3><p class="mute">'
            . money($p['funds_raised']) . ' of ' . money($p['funding_goal']) . (days_left($p) ? '. ' . days_left($p) : '') . '</p></div></div><div class="row">' . $side($p) . '</div></li>';
    }
    return "<ul class=\"items\">$html</ul>";
}
