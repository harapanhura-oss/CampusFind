<?php
require_once __DIR__ . '/functions.php';
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'CampusFind') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
<<<<<<< HEAD
    <link href="<?= e(base_url('assets/css/theme-peach.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/theme-peach.css') ?>" rel="stylesheet">
=======
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
    <?php if (!empty($extraCss)): ?><link href="<?= e(base_url($extraCss)) ?>" rel="stylesheet"><?php endif; ?>
</head>
<body>
