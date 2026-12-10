<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/HealDocument/autoload.php';

use TRP\HealDocument\HealDocument;

session_start();
require_once __DIR__ . '/db.php';

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$message = $_SESSION['flash_message'] ?? '';
$messageType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);
$hostname = (string) (parse_url('//' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) ?: 'localhost');

$projects = $db->query('SELECT id, name, url, logo_url FROM projects ORDER BY name COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
$doc = new HealDocument('html');
$html = $doc->el('html', ['lang' => 'en']);
$head = $html->el('head');
$head->el('meta', ['charset' => 'utf-8']);
$head->el('meta', ['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1']);
$head->el('meta', ['name' => 'theme-color', 'content' => '#f6f7f4']);
$head->el('title')->te('SiteDeck · ' . $hostname);
$head->el('link', ['rel' => 'icon', 'type' => 'image/svg+xml', 'href' => 'favicon.svg']);
$head->el('link', ['rel' => 'stylesheet', 'href' => 'style.css']);
$body = $html->el('body');
$shell = $body->el('main', ['class' => 'shell']);

$topbar = $shell->el('header', ['class' => 'topbar']);
$brand = $topbar->el('a', ['class' => 'brand', 'href' => './', 'aria-label' => 'SiteDeck home']);
$brand->el('span', ['class' => 'brand-mark', 'aria-hidden' => 'true'])->te('⌂');
$brand->el('span')->te('SiteDeck');
$topbar->el('span', ['class' => 'host-name'])->te($hostname);
$topbar->el('span', ['class' => 'local-indicator'])->el('span', ['class' => 'status-dot', 'aria-hidden' => 'true']);
$topbar->el('span', ['class' => 'local-label'])->te('your workspace');

$workspace = $shell->el('section', ['class' => 'workspace', 'aria-label' => 'Project workspace']);
$sectionHead = $workspace->el('div', ['class' => 'section-head']);
$sectionTitle = $sectionHead->el('div');
$sectionTitle->el('h2')->te('Your projects');
$sectionTitle->el('p', ['class' => 'section-subtitle'])->te('Hand-picked, just for you.');
$sectionHead->el('span', ['class' => 'project-count'])->te(str_pad((string) count($projects), 2, '0', STR_PAD_LEFT) . ' PROJECTS');

if ($message !== '') {
    $workspace->el('p', ['class' => 'notice ' . $messageType, 'role' => 'status'])->te($message);
}

if ($projects !== []) {
    $grid = $workspace->el('div', ['class' => 'project-grid']);
    foreach ($projects as $project) {
        $card = $grid->el('article', ['class' => 'project-card']);
        $cardLink = $card->el('a', ['class' => 'project-link', 'href' => $project['url'], 'target' => '_blank', 'rel' => 'noopener noreferrer']);
        $logo = $cardLink->el('span', ['class' => 'project-logo']);
        if ($project['logo_url'] !== '') {
            $logo->el('img', ['src' => $project['logo_url'], 'alt' => '', 'loading' => 'lazy']);
        } else {
            $logo->el('span', ['class' => 'monogram', 'aria-hidden' => 'true'])->te(strtoupper(substr($project['name'], 0, 1)));
        }
        $cardLink->el('span', ['class' => 'project-name'])->te($project['name']);
        $cardLink->el('span', ['class' => 'project-url'])->te((string) (parse_url($project['url'], PHP_URL_HOST) ?: $project['url']));
        $cardLink->el('span', ['class' => 'card-arrow', 'aria-hidden' => 'true'])->te('↗');
        $delete = $card->el('form', ['method' => 'post', 'action' => 'action.php', 'class' => 'delete-form', 'onsubmit' => "return confirm('Remove this project?')"]);
        $delete->el('input', ['type' => 'hidden', 'name' => 'csrf', 'value' => $_SESSION['csrf']]);
        $delete->el('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'delete']);
        $delete->el('input', ['type' => 'hidden', 'name' => 'id', 'value' => (string) $project['id']]);
        $delete->el('button', ['type' => 'submit', 'class' => 'delete-button', 'aria-label' => 'Remove ' . $project['name']])->te('×');
    }
} else {
    $empty = $workspace->el('div', ['class' => 'empty-state']);
    $empty->el('span', ['class' => 'empty-icon', 'aria-hidden' => 'true'])->te('＋');
    $empty->el('h3')->te('A little room to begin.');
    $empty->el('p')->te('Add your first project and it’ll show up here.');
}

$addSection = $workspace->el('section', ['class' => 'add-section', 'aria-labelledby' => 'add-title']);
$addHead = $addSection->el('div', ['class' => 'add-heading']);
$addHead->el('span', ['class' => 'add-icon', 'aria-hidden' => 'true'])->te('+');
$addHead->el('h2', ['id' => 'add-title'])->te('Add a project');
$addForm = $addSection->el('form', ['method' => 'post', 'action' => 'action.php', 'class' => 'project-form']);
$addForm->el('input', ['type' => 'hidden', 'name' => 'csrf', 'value' => $_SESSION['csrf']]);
$fields = $addForm->el('div', ['class' => 'form-fields']);
$nameField = $fields->el('label', ['class' => 'field']);
$nameField->el('span', ['class' => 'field-label'])->te('Project name');
$nameField->el('input', ['type' => 'text', 'name' => 'name', 'placeholder' => 'e.g. Garden planner', 'maxlength' => '80', 'required' => 'required', 'autocomplete' => 'off']);
$urlField = $fields->el('label', ['class' => 'field']);
$urlField->el('span', ['class' => 'field-label'])->te('Local address');
$urlField->el('input', ['type' => 'url', 'name' => 'url', 'placeholder' => 'http://localhost:3000', 'required' => 'required', 'inputmode' => 'url']);
$logoField = $fields->el('label', ['class' => 'field']);
$logoField->el('span', ['class' => 'field-label'])->te('Logo URL');
$logoField->el('input', ['type' => 'url', 'name' => 'logo_url', 'placeholder' => 'Optional image address', 'inputmode' => 'url']);
$addForm->el('button', ['class' => 'add-button', 'type' => 'submit'])->te('Add project');
$addSection->el('p', ['class' => 'form-hint'])->te('Local and external http(s) addresses are supported.');

$footer = $shell->el('footer', ['class' => 'footer']);
$footer->el('span')->te('Made for the work in progress.');
$footer->el('span', ['class' => 'footer-star', 'aria-hidden' => 'true'])->te('✳');

echo $doc;
