<?php

declare(strict_types=1);

$appTitle = $title ?? 'Entre4Linhas';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8') ?> - Entre4Linhas</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body>
<main class="app-shell">
