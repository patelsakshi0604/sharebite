<?php
/** @var string $pageTitle */
$user = current_user();
$current = basename($_SERVER['SCRIPT_NAME']);
$nav = fn (string $file, string $label) =>
    '<a href="' . e(url($file)) . '"' . ($current === basename($file) ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ShareBite connects restaurants, hotels and event venues with surplus food to community kitchens and people in need.">
    <title><?= e(($pageTitle ?? '') ? $pageTitle . ' | ShareBite' : 'ShareBite | Share surplus food, feed your community') ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🍲</text></svg>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url('index.php')) ?>" class="logo">Share<span>Bite</span></a>
        <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Toggle menu">
        <label for="nav-toggle" class="nav-toggle-label" aria-hidden="true"><span></span></label>
        <nav class="main-nav" aria-label="Main">
            <?= $nav('index.php', 'Home') ?>
            <?= $nav('about.php', 'About') ?>
            <a href="<?= e(url('index.php#how')) ?>">How it works</a>
            <?php if ($user): ?>
                <?= $nav(dashboard_path($user['role']), 'Dashboard') ?>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Log out</button>
                </form>
            <?php else: ?>
                <?= $nav('login.php', 'Log in') ?>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Join us</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main">
<?php foreach (take_flashes() as $f): ?>
    <div class="container"><div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div></div>
<?php endforeach; ?>
