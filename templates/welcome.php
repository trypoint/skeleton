<?php declare(strict_types=1); $this->layout('default'); ?>
<?php $this->start('styles'); ?><link rel="stylesheet" href="<?= $base->attr() ?>/assets/app.css"><?php $this->end(); ?>
<h1><?= $title ?></h1>
<p>Your Point application is running.</p>
