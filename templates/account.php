<?php declare(strict_types=1); $this->layout('default');
$t = fn (string $key): string => $this->e($translator->value()->text('auth.' . $key));
?>
<?php $this->start('styles'); ?><link rel="stylesheet" href="<?= $base->attr() ?>/assets/app.css"><?php $this->end(); ?>
<?php if ($screen->value() === 'dashboard'): ?>
<h1><?= $t('dashboard') ?></h1>
<p><?= $email ?></p>
<form action="<?= $base->attr() ?>/logout<?= $languageQuery->attr() ?>" method="post">
    <input type="hidden" name="csrf" value="<?= $csrf->attr() ?>">
    <button type="submit"><?= $t('sign-out') ?></button>
</form>
<?php else: ?>
<?php $register = $screen->value() === 'register'; ?>
<h1><?= $register ? $t('register-title') : $t('sign-in') ?></h1>
<?php if (!$error->isEmpty()): ?><p role="alert"><?= $error ?></p><?php endif; ?>
<form action="<?= $base->attr() ?>/<?= $register ? 'register' : 'login' ?><?= $languageQuery->attr() ?>" method="post">
    <input type="hidden" name="csrf" value="<?= $csrf->attr() ?>">
    <p><label><?= $t('email') ?> <input name="email" type="email" maxlength="254" autocomplete="username" required></label></p>
    <p><label><?= $t('password') ?> <input name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label></p>
    <button type="submit"><?= $register ? $t('register-submit') : $t('sign-in') ?></button>
</form>
<p><a href="<?= $base->attr() ?>/<?= $register ? 'login' : 'register' ?><?= $languageQuery->attr() ?>"><?= $register ? $t('sign-in') : $t('register-title') ?></a></p>
<p><a href="<?= $base->attr() ?>/forgot-password<?= $languageQuery->attr() ?>"><?= $t('forgot-password') ?></a> · <a href="<?= $base->attr() ?>/verify-email<?= $languageQuery->attr() ?>"><?= $t('verify-email') ?></a></p>
<?php endif; ?>
