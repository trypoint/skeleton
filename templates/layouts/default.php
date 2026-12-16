<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="<?= isset($locale) ? $locale->attr() : 'en' ?>" dir="<?= isset($direction) ? $direction->attr() : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $documentTitle ?? 'Application' ?></title>
    <?= $this->section('styles') ?>
</head>
<body><main><?= $content->raw() ?></main></body>
</html>
