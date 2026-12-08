<?php
require_once __DIR__ . '/_layout.php';
$token = (string) ($_GET['token'] ?? '');
page_start('Reset password');
?>
<main class="mx-auto flex min-h-[calc(100vh-65px)] max-w-md items-center px-4 py-12"><div data-auth-card class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8 dark:border-slate-800 dark:bg-slate-900 dark:shadow-black/20">
<a href="login.php" class="text-sm font-bold text-indigo-600">← Back to sign in</a><h1 class="mt-5 text-2xl font-bold tracking-tight"><?= $token !== '' ? 'Choose a new password' : 'Reset your password' ?></h1><p class="mt-2 text-sm text-slate-500 dark:text-slate-400"><?= $token !== '' ? 'Set a new password for your Linkkeeper account.' : 'Enter your email and we’ll send a one-time reset link if the account exists.' ?></p>
<form class="mt-6 space-y-4" data-auth-form="<?= $token !== '' ? 'reset_password' : 'request_reset' ?>">
<?php if ($token !== ''): ?><input type="hidden" name="token" value="<?= h($token) ?>"><label class="block text-sm font-medium">New password<span class="relative mt-1 block"><input class="h-11 w-full rounded-lg border border-slate-200 bg-transparent px-3 pr-16 dark:border-slate-700" type="password" name="password" minlength="10" autocomplete="new-password" required><button type="button" data-password-toggle class="absolute inset-y-0 right-2 px-2 text-xs font-medium text-slate-500" aria-label="Show password" aria-pressed="false">Show</button></span><span class="mt-1 block text-xs font-normal text-slate-500">Use at least 10 characters.</span></label>
<?php else: ?><label class="block text-sm font-medium">Email address<input class="mt-1 h-11 w-full rounded-lg border border-slate-200 bg-transparent px-3 dark:border-slate-700" type="email" name="email" autocomplete="email" required></label><?php endif ?>
<p data-form-message class="min-h-5 rounded-lg text-sm" role="alert" aria-live="polite"></p><button class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500"><?= $token !== '' ? 'Update password' : 'Send reset link' ?></button></form></div></main>
<?php page_end(); ?>
