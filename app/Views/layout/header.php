<?php

use App\Core\Auth;

$pageTitle = htmlspecialchars($title . ' - ' . $app['name'], ENT_QUOTES, 'UTF-8');
$safeBodyClass = htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/login.css">
</head>
<body class="<?= $safeBodyClass ?>">
<?php if ($showSidebar): ?>
<div class="app-shell">
<?php endif; ?>
