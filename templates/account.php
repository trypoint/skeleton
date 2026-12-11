<?php declare(strict_types=1); $this->layout('default'); ?>
<?php $this->start('styles'); ?><link rel="stylesheet" href="<?= $base->attr() ?>/assets/app.css"><?php $this->end(); ?>
<?php if ($screen->value() === 'dashboard'): ?>
<h1>Dashboard</h1>
<p><?= $email ?></p>
<form action="<?= $base->attr() ?>/logout" method="post">
    <input type="hidden" name="csrf" value="<?= $csrf->attr() ?>">
    <button type="submit">Sign out</button>
</form>
<?php else: ?>
<?php $register = $screen->value() === 'register'; ?>
<h1><?= $register ? 'Create an account' : 'Sign in' ?></h1>
<?php if (!$error->isEmpty()): ?><p role="alert"><?= $error ?></p><?php endif; ?>
<form action="<?= $base->attr() ?>/<?= $register ? 'register' : 'login' ?>" method="post">
    <input type="hidden" name="csrf" value="<?= $csrf->attr() ?>">
    <p><label>Email <input name="email" type="email" maxlength="254" autocomplete="username" required></label></p>
    <p><label>Password <input name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label></p>
    <button type="submit"><?= $register ? 'Create account' : 'Sign in' ?></button>
</form>
<p><a href="<?= $base->attr() ?>/<?= $register ? 'login' : 'register' ?>"><?= $register ? 'Sign in' : 'Create an account' ?></a></p>
<p><a href="<?= $base->attr() ?>/forgot-password">Forgot password</a> · <a href="<?= $base->attr() ?>/verify-email">Verify email</a></p>
<?php endif; ?>
