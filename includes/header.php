<?php
/**
 * includes/header.php  -  opens the HTML page, top navbar, sidebar and <main>.
 * footer.php closes everything. Set these variables BEFORE including this file:
 *   $pageTitle   (string)  text for <title> and the browser tab
 *   $activeMenu  (string)  sidebar item to highlight, e.g. 'books'
 *   $layout      (string)  'app' = navbar + sidebar (default when logged in), 'guest' = navbar only
 *   $pageStyles  (array)   extra CSS files, e.g. ['css/books.css']
 *   $pageScripts (array)   extra JS files, loaded by footer.php
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

$pageTitle   = $pageTitle   ?? 'Page';
$activeMenu  = $activeMenu  ?? '';
$layout      = $layout      ?? (is_logged_in() ? 'app' : 'guest');
$pageStyles  = $pageStyles  ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<?php foreach ($pageStyles as $_lmsCss): ?>
    <link rel="stylesheet" href="<?= e(asset($_lmsCss)) ?>">
<?php endforeach; ?>
</head>
<body class="layout-<?= e($layout) ?>">
<?php
// Included inside closures so their helper variables ($items, $key, $path ...) never leak into the page.
(function () use ($layout) { include BASE_PATH . '/includes/navbar.php'; })();
?>

<div class="app-shell">
<?php if ($layout === 'app') { (function () use ($activeMenu) { include BASE_PATH . '/includes/sidebar.php'; })(); } ?>
    <div class="main-wrap">
        <main class="content" id="main">
<?php foreach (flash_get_all() as $_lmsFlash): ?>
            <div class="alert alert-<?= e($_lmsFlash['type']) ?>" data-dismissible>
                <span><?= e($_lmsFlash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Close">&times;</button>
            </div>
<?php endforeach; ?>
