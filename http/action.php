<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';

function redirectWithMessage(string $message, string $type = 'error'): never
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$sessionToken = (string) ($_SESSION['csrf'] ?? '');
$submittedToken = (string) ($_POST['csrf'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(400);
    exit('That form expired. Refresh the page and try again.');
}

if (($_POST['action'] ?? '') === 'delete') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $delete = $db->prepare('DELETE FROM projects WHERE id = :id');
        $delete->execute([':id' => $id]);
    }
    header('Location: index.php');
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$url = trim((string) ($_POST['url'] ?? ''));
$logoUrl = trim((string) ($_POST['logo_url'] ?? ''));
$urlParts = parse_url($url);
$isValidUrl = filter_var($url, FILTER_VALIDATE_URL) !== false
    && is_array($urlParts)
    && in_array(strtolower($urlParts['scheme'] ?? ''), ['http', 'https'], true)
    && isset($urlParts['host'])
    && $urlParts['host'] !== '';
$logoParts = $logoUrl === '' ? [] : parse_url($logoUrl);
$isValidLogo = $logoUrl === '' || (
    filter_var($logoUrl, FILTER_VALIDATE_URL) !== false
    && is_array($logoParts)
    && in_array(strtolower($logoParts['scheme'] ?? ''), ['http', 'https'], true)
    && isset($logoParts['host'])
    && $logoParts['host'] !== ''
);

if ($name === '' || strlen($name) > 320) {
    redirectWithMessage('Give your project a name (up to 80 characters).');
}
if (!$isValidUrl) {
    redirectWithMessage('Enter a valid http(s) address.');
}
if (!$isValidLogo) {
    redirectWithMessage('The logo address must be a valid http(s) URL.');
}

$insert = $db->prepare('INSERT INTO projects (name, url, logo_url) VALUES (:name, :url, :logo_url)');
$insert->execute([':name' => $name, ':url' => $url, ':logo_url' => $logoUrl]);
header('Location: index.php');
exit;
