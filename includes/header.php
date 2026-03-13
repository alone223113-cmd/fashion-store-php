<?php
// includes/header.php
// Expects: $pageTitle (string), $conn (mysqli)
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/../config/config.php';
}
if (!function_exists('getConnection')) {
    require_once __DIR__ . '/../config/database.php';
}
if (!isset($conn))
    $conn = getConnection();
$cartCount = isset($conn) ? getCartCount($conn) : 0;
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= SITE_NAME ?> - <?= SITE_TAGLINE ?>">
    <title>
        <?= htmlspecialchars($pageTitle ?? SITE_NAME) ?> |
        <?= SITE_NAME ?>
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= isset($isAdmin) ? '../' : '' ?>assets/css/style.css">
    <style>
        /* Inline critical SVG icons via CSS content */
        .icon {
            display: inline-block;
            line-height: 1;
        }
    </style>
</head>

<body>