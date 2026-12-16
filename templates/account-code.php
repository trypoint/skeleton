<?php declare(strict_types=1); $this->layout('default');
$t = fn (string $key): string => $this->e($translator->value()->text('auth.' . $key));
?>
<?php $this->start('styles'); ?><link rel="stylesheet" href="<?= $base->attr() ?>/assets/app.css"><?php $this->end(); ?>
<h1><?= $title ?></h1>
<?php if (!$message->isEmpty()): ?><p role="status"><?= $message ?></p><?php endif; ?>
<?php if ($screen->value() !== 'reset-password'): ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= $csrf->attr() ?>">
    <p><label><?= $t('email') ?> <input name="email" type="email" autocomplete="email" maxlength="254" required></label></p>
    <button name="action" value="request"><?= $t('send-code') ?></button>
</form>
<?php endif; ?>
<?php if ($screen->value() !== 'forgot-password'): ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= $csrf->attr() ?>">
    <p><label><?= $t('email-code') ?> <input name="code" maxlength="64" autocomplete="one-time-code" required></label></p>
    <?php if ($screen->value() === 'reset-password'): ?>
    <p><label><?= $t('new-password') ?> <input name="password" type="password" autocomplete="new-password" minlength="15" maxlength="1024" required></label></p>
    <?php endif; ?>
    <button name="action" value="consume"><?= $t('submit-code') ?></button>
</form>
<?php endif; ?>
<p><a href="<?= $base->attr() ?>/<?= $screen->value() === 'forgot-password' ? 'reset-password' : 'login' ?><?= $languageQuery->attr() ?>">
    <?= $screen->value() === 'forgot-password' ? $t('enter-reset-code') : $t('sign-in') ?>
</a></p>
