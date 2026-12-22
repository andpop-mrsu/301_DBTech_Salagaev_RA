<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — Автомойка</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('employees')) ?>">Автомойка <span>управление</span></a>
        <nav class="main-nav">
            <a href="<?= e(url('employees')) ?>">Мастера</a>
            <a href="<?= e(url('archive')) ?>">Архив сотрудников</a>
        </nav>
    </div>
</header>
<main class="container main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Панель администратора</p>
            <h1><?= e($title) ?></h1>
        </div>
        <a class="button button-light" href="<?= e(url('employees')) ?>">← К списку мастеров</a>
    </div>
