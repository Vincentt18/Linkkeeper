<?php
require_once __DIR__ . '/../includes/auth_guard.php';

function page_start(string $title, bool $app = false): void
{
    $token = csrf_token();
    echo <<<'HTML'
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <meta name="csrf-token" content="
HTML;
    echo h($token);
    echo <<<'HTML'
    ">
    <title>
HTML;
    echo h($title);
    echo <<<'HTML'
 · Linkkeeper</title>
    <script src="assets/theme.js"></script>
    <link rel="stylesheet" href="assets/app.css">
    <script src="assets/app.js" defer></script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
HTML;
    echo '<header class="relative z-20 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90"><div class="mx-auto flex max-w-7xl items-center justify-between gap-1 px-2 py-3 sm:gap-2 sm:px-6"><a class="flex shrink-0 items-center gap-2 text-lg font-bold tracking-tight text-slate-900 dark:text-white" href="index.php"><span class="grid h-8 w-8 place-items-center rounded-lg bg-indigo-600 text-white">L</span>Linkkeeper</a><nav class="flex shrink-0 items-center gap-0 text-sm sm:gap-2">';
    if (!empty($_SESSION['user_id'])) {
        echo '<a href="dashboard.php" aria-label="Workspace" title="Workspace" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100 sm:flex sm:h-auto sm:w-auto sm:px-2 sm:py-2 dark:text-slate-300 dark:hover:bg-slate-800"><span class="sm:hidden" aria-hidden="true">▦</span><span class="hidden sm:inline">Workspace</span></a><a href="settings.php" aria-label="Settings" title="Settings" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100 sm:flex sm:h-auto sm:w-auto sm:px-2 sm:py-2 dark:text-slate-300 dark:hover:bg-slate-800"><span class="sm:hidden" aria-hidden="true">⚙</span><span class="hidden sm:inline">Settings</span></a>';
        if (($_SESSION['role'] ?? '') === 'admin') echo '<a href="admin.php" aria-label="Admin" title="Admin" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100 sm:flex sm:h-auto sm:w-auto sm:px-2 sm:py-2 dark:text-slate-300 dark:hover:bg-slate-800"><span class="sm:hidden" aria-hidden="true">A</span><span class="hidden sm:inline">Admin</span></a>';
        echo '<button type="button" data-logout aria-label="Log out" title="Log out" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 sm:flex sm:h-auto sm:w-auto sm:px-3 sm:py-2 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"><span class="sm:hidden" aria-hidden="true">↪</span><span class="hidden sm:inline">Log out</span></button>';
    } else {
        echo '<a href="login.php" aria-label="Sign in" title="Sign in" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100 sm:flex sm:h-auto sm:w-auto sm:px-2 sm:py-2 dark:text-slate-300 dark:hover:bg-slate-800"><span class="sm:hidden" aria-hidden="true">↪</span><span class="hidden sm:inline">Sign in</span></a><a href="register.php" class="rounded-lg bg-indigo-600 px-2 py-2 font-semibold text-white shadow-sm transition hover:bg-indigo-700 sm:px-3 dark:bg-indigo-500"><span class="sm:hidden">Join</span><span class="hidden sm:inline">Create account</span></a>';
    }
    echo '<button type="button" data-theme-toggle class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-base hover:bg-slate-100 sm:h-9 sm:w-9 dark:border-slate-700 dark:hover:bg-slate-800" aria-label="Toggle dark mode" title="Toggle color theme"><span data-theme-icon aria-hidden="true">◐</span></button></nav></div></header>';
    if ($app) echo '<main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">';
}

function page_end(bool $app = false): void
{
    if ($app) echo '</main>';
    echo <<<'HTML'
<dialog data-confirm-dialog class="m-auto w-[calc(100%-2rem)] max-w-[640px] rounded-xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/80 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:backdrop:bg-slate-950/80" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-description">
    <form method="dialog" class="p-6 sm:p-8">
        <h2 id="confirm-dialog-title" class="text-xl font-semibold tracking-tight">Are you absolutely sure?</h2>
        <p data-confirm-description id="confirm-dialog-description" class="mt-3 text-base leading-6 text-slate-500 dark:text-slate-400"></p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="submit" value="cancel" autofocus class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-500/20 dark:border-slate-700 dark:text-slate-100 dark:hover:bg-slate-800">Cancel</button>
            <button type="submit" value="confirm" class="rounded-lg bg-zinc-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-zinc-800 focus:outline-none focus:ring-4 focus:ring-zinc-500/30 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">Continue</button>
        </div>
    </form>
</dialog>
<div id="toast" class="fixed bottom-4 right-4 z-50 hidden max-w-sm rounded-lg bg-slate-900 px-4 py-3 text-white shadow-lg" role="status" aria-live="polite"></div>
</body></html>
HTML;
}

function auth_form(string $title, string $subtitle, string $action, array $fields, string $button): void
{
    page_start($title);
    echo '<main class="mx-auto flex min-h-[calc(100vh-65px)] max-w-md items-center px-4 py-12"><div data-auth-card class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8 dark:border-slate-800 dark:bg-slate-900 dark:shadow-black/20"><a href="index.php" class="text-sm font-bold text-indigo-600">← Linkkeeper</a><h1 class="mt-5 text-2xl font-bold tracking-tight">' . h($title) . '</h1><p class="mt-2 text-sm text-slate-500 dark:text-slate-400">' . h($subtitle) . '</p>';
    if (!empty($_SESSION['google_auth_error'])) {
        echo '<p class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-950/40 dark:text-rose-300" role="alert">' . h((string) $_SESSION['google_auth_error']) . '</p>';
        unset($_SESSION['google_auth_error']);
    }
    echo '<form class="mt-6 space-y-4" data-auth-form="' . h($action) . '">';
    foreach ($fields as $field) {
        $type = h($field['type']);
        echo '<label class="block text-sm font-medium">' . h($field['label']) . '<span class="relative mt-1 block"><input class="w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2.5 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700" name="' . h($field['name']) . '" type="' . $type . '" ' . (!empty($field['required']) ? 'required' : '') . ' autocomplete="' . h($field['autocomplete'] ?? '') . '">';
        if ($field['type'] === 'password') echo '<button type="button" data-password-toggle class="absolute inset-y-0 right-2 px-2 text-xs font-medium text-slate-500 hover:text-indigo-600" aria-label="Show password" aria-pressed="false">Show</button>';
        echo '</span></label>';
    }
    echo '<p data-form-message class="min-h-5 rounded-lg text-sm" role="alert" aria-live="polite"></p><button class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 dark:bg-indigo-500">' . h($button) . '</button></form>';
    if (($action === 'login' || $action === 'register')
        && getenv('GOOGLE_CLIENT_ID') !== false && getenv('GOOGLE_CLIENT_ID') !== ''
        && getenv('GOOGLE_CLIENT_SECRET') !== false && getenv('GOOGLE_CLIENT_SECRET') !== '') {
        echo '<div class="my-5 flex items-center gap-3 text-xs font-medium uppercase tracking-wide text-slate-400"><span class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></span>or</div><form method="post" action="google-auth.php"><input type="hidden" name="_csrf" value="' . h(csrf_token()) . '"><button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">Continue with Google</button></form>';
    }
    if ($action === 'login') echo '<p class="mt-4 text-center text-sm text-slate-500"><a class="font-medium text-indigo-600 hover:underline" href="reset-password.php">Forgot password?</a></p><p class="mt-5 border-t border-slate-100 pt-4 text-center text-sm text-slate-500 dark:border-slate-800">New to Linkkeeper? <a class="font-semibold text-indigo-600 hover:underline" href="register.php">Create an account</a></p>';
    if ($action === 'register') echo '<p class="mt-5 border-t border-slate-100 pt-4 text-center text-sm text-slate-500 dark:border-slate-800">Already have an account? <a class="font-semibold text-indigo-600 hover:underline" href="login.php">Sign in</a></p>';
    echo '</div></main>';
    page_end();
}
