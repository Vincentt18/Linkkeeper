<?php
require_once __DIR__ . '/_layout.php';
$userId = require_auth();
$message = '';
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $provided = (string) ($_POST['_csrf'] ?? '');
    if (!hash_equals(csrf_token(), $provided)) {
        $error = 'Your session token expired. Refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'profile') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid name and email address.';
            else {
                $credentials = $pdo->prepare('SELECT email, password_hash FROM users WHERE id = :id');
                $credentials->execute(['id' => $userId]);
                $currentUser = $credentials->fetch();
                if (!$currentUser) {
                    $error = 'Your account could not be found. Please sign in again.';
                } elseif ($email !== $currentUser['email'] && !verify_password($currentPassword, $currentUser['password_hash'])) {
                    $error = 'Enter your current password to change your email address.';
                } else {
                    try {
                        $emailChanged = $email !== $currentUser['email'];
                        $stmt = $pdo->prepare(
                            'UPDATE users
                             SET name = :name,
                                 email = :email,
                                 reset_token_hash = IF(:email_changed_token = 1, NULL, reset_token_hash),
                                 reset_expires_at = IF(:email_changed_expiry = 1, NULL, reset_expires_at)
                             WHERE id = :id'
                        );
                        $stmt->execute([
                            'name' => $name,
                            'email' => $email,
                            'email_changed_token' => $emailChanged ? 1 : 0,
                            'email_changed_expiry' => $emailChanged ? 1 : 0,
                            'id' => $userId,
                        ]);
                        $_SESSION['name'] = $name;
                        $message = 'Profile updated.';
                    } catch (PDOException $exception) {
                        $error = $exception->getCode() === '23000' ? 'That email is already in use.' : 'The profile could not be updated.';
                        if ($exception->getCode() !== '23000') error_log('Profile update failed: ' . $exception->getMessage());
                    }
                }
            }
        } elseif ($action === 'password') {
            $current = (string) ($_POST['current_password'] ?? '');
            $password = (string) ($_POST['new_password'] ?? '');
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
            $stmt->execute(['id' => $userId]);
            if (!verify_password($current, (string) $stmt->fetchColumn())) $error = 'Current password is incorrect.';
            elseif (strlen($password) < 10) $error = 'New password must be at least 10 characters.';
            else {
                $hash = hash_password($password);
                $pdo->prepare(
                    'UPDATE users
                     SET password_hash = :hash,
                         session_version = session_version + 1,
                         reset_token_hash = NULL,
                         reset_expires_at = NULL
                     WHERE id = :id'
                )->execute(['hash' => $hash, 'id' => $userId]);
                $_SESSION['session_version'] = (int) $_SESSION['session_version'] + 1;
                $message = 'Password changed.';
            }
        } elseif ($action === 'delete_account') {
            $password = (string) ($_POST['current_password'] ?? '');
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
            $stmt->execute(['id' => $userId]);
            if (!verify_password($password, (string) $stmt->fetchColumn())) $error = 'Current password is incorrect.';
            else {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $params['path'], 'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax']);
                }
                session_destroy();
                header('Location: index.php');
                exit;
            }
        }
    }
}
$stmt = $pdo->prepare('SELECT name, email FROM users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();
$dashboardUrl = rtrim((string) (getenv('APP_URL') ?: 'http://127.0.0.1:8000'), '/') . '/dashboard.php';
$bookmarklet = 'javascript:(()=>{const d=new URL('
    . json_encode($dashboardUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)
    . ');d.searchParams.set("bookmarklet","1");d.searchParams.set("url",location.href);d.searchParams.set("title",document.title);window.open(d.href,"_blank","noopener")})()';
page_start('Settings', true);
?>
<div class="mx-auto max-w-5xl">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Account</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight">Settings</h1>
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
            Manage your profile, security, and saved data.
        </p>
    </div>
    <?php if ($message): ?>
        <p class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-400" role="status">
            <?= h($message) ?>
        </p>
    <?php endif ?>
    <?php if ($error): ?>
        <p class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-400" role="alert">
            <?= h($error) ?>
        </p>
    <?php endif ?>
    <div class="mt-7 grid gap-6 md:grid-cols-[210px_minmax(0,1fr)]">
        <nav role="tablist" aria-label="Settings sections" aria-orientation="vertical" class="flex gap-1 overflow-x-auto md:flex-col">
            <button type="button" role="tab" id="settings-tab-profile" aria-controls="settings-panel-profile" aria-selected="true" data-settings-tab="profile" class="shrink-0 rounded-lg px-3 py-2.5 text-left text-sm text-slate-600 dark:text-slate-300">
                Profile
            </button>
            <button type="button" role="tab" id="settings-tab-security" aria-controls="settings-panel-security" aria-selected="false" data-settings-tab="security" class="shrink-0 rounded-lg px-3 py-2.5 text-left text-sm text-slate-600 dark:text-slate-300">
                Security
            </button>
            <button type="button" role="tab" id="settings-tab-data" aria-controls="settings-panel-data" aria-selected="false" data-settings-tab="data" class="shrink-0 rounded-lg px-3 py-2.5 text-left text-sm text-slate-600 dark:text-slate-300">
                Import &amp; export
            </button>
            <button type="button" role="tab" id="settings-tab-danger" aria-controls="settings-panel-danger" aria-selected="false" data-settings-tab="danger" class="shrink-0 rounded-lg px-3 py-2.5 text-left text-sm text-rose-600 dark:text-rose-400">
                Danger zone
            </button>
        </nav>
        <div class="min-w-0">
            <section id="settings-panel-profile" role="tabpanel" aria-labelledby="settings-tab-profile" data-settings-panel="profile" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-bold">Profile information</h2>
                <p class="mt-1 text-sm text-slate-500">Update the name and email shown on your account.</p>
                <form method="post" class="mt-6 max-w-lg space-y-4">
                    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="profile">
                    <label class="block text-sm font-medium">
                        Name
                        <input required maxlength="100" name="name" value="<?= h($user['name']) ?>" autocomplete="name" class="mt-1.5 h-11 w-full rounded-lg border border-slate-200 bg-transparent px-3 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700">
                    </label>
                    <label class="block text-sm font-medium">
                        Email address
                        <input required type="email" name="email" value="<?= h($user['email']) ?>" autocomplete="email" class="mt-1.5 h-11 w-full rounded-lg border border-slate-200 bg-transparent px-3 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700">
                    </label>
                    <label class="block text-sm font-medium">
                        Current password
                        <span class="font-normal text-slate-500">(required only to change email)</span>
                        <input type="password" name="current_password" autocomplete="current-password" class="mt-1.5 h-11 w-full rounded-lg border border-slate-200 bg-transparent px-3 dark:border-slate-700">
                    </label>
                    <button class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500">
                        Save changes
                    </button>
                </form>
            </section>
            <section id="settings-panel-security" role="tabpanel" aria-labelledby="settings-tab-security" data-settings-panel="security" class="hidden rounded-xl border border-slate-200 bg-white p-5 sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-bold">Password &amp; security</h2>
                <p class="mt-1 text-sm text-slate-500">Choose a unique password with at least 10 characters.</p>
                <form method="post" class="mt-6 max-w-lg space-y-4">
                    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="password">
                    <label class="block text-sm font-medium">
                        Current password
                        <input required type="password" name="current_password" autocomplete="current-password" class="mt-1.5 h-11 w-full rounded-lg border border-slate-200 bg-transparent px-3 dark:border-slate-700">
                    </label>
                    <label class="block text-sm font-medium">
                        New password
                        <input required minlength="10" type="password" name="new_password" autocomplete="new-password" class="mt-1.5 h-11 w-full rounded-lg border border-slate-200 bg-transparent px-3 dark:border-slate-700">
                    </label>
                    <button class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500">
                        Update password
                    </button>
                </form>
            </section>
            <section id="settings-panel-data" role="tabpanel" aria-labelledby="settings-tab-data" data-settings-panel="data" class="hidden rounded-xl border border-slate-200 bg-white p-5 sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-bold">Your saved data</h2>
                <p class="mt-1 text-sm text-slate-500">Take your links with you or bring bookmarks in from another browser.</p>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <a class="rounded-xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:border-indigo-900 dark:hover:bg-indigo-950/30" href="../api/import_export.php?format=json">
                        <span class="text-sm font-semibold">Download JSON</span>
                        <span class="mt-1 block text-xs text-slate-500">A portable copy of your links and tags</span>
                    </a>
                    <a class="rounded-xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:border-indigo-900 dark:hover:bg-indigo-950/30" href="../api/import_export.php?format=html">
                        <span class="text-sm font-semibold">Download Netscape HTML</span>
                        <span class="mt-1 block text-xs text-slate-500">Importable in common browsers</span>
                    </a>
                </div>
                <form data-import-form data-dropzone class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 transition-colors dark:border-slate-700 dark:bg-slate-950">
                    <label class="block text-sm font-semibold">
                        Import bookmarks
                        <input required type="file" name="bookmarks" accept=".json,.html,.htm,application/json,text/html" class="mt-3 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:font-semibold file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-300">
                    </label>
                    <p class="mt-2 text-xs text-slate-500">Drop a JSON or Netscape HTML file here, or browse to select one (up to 2 MB / 500 links).</p>
                    <div class="mt-4 flex items-center gap-3">
                        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500">Import links</button>
                        <p data-import-message class="text-sm" role="status" aria-live="polite"></p>
                    </div>
                </form>
                <section class="mt-6 rounded-xl border border-slate-200 p-5 dark:border-slate-700">
                    <h3 class="font-semibold">Save this page</h3>
                    <p class="mt-1 text-sm text-slate-500">Copy this bookmarklet, add it as a browser bookmark, then use it on any page to open a pre-filled Linkkeeper form. Review and save the link in your workspace.</p>
                    <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                        <input data-bookmarklet-value readonly value="<?= h($bookmarklet) ?>" class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                        <button data-copy-bookmarklet type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500">Copy bookmarklet</button>
                    </div>
                </section>
            </section>
            <section id="settings-panel-danger" role="tabpanel" aria-labelledby="settings-tab-danger" data-settings-panel="danger" class="hidden rounded-xl border border-rose-200 bg-white p-5 sm:p-7 dark:border-rose-900 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Irreversible</p>
                <h2 class="mt-2 text-lg font-bold">Delete your account</h2>
                <p class="mt-2 max-w-lg text-sm leading-6 text-slate-500">
                    This permanently deletes your profile, collections, tags, and every saved link.
                    This action cannot be undone.
                </p>
                <form method="post" data-confirm-delete-account class="mt-6 max-w-lg space-y-4">
                    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete_account">
                    <label class="block text-sm font-medium">
                        Confirm with your current password
                        <input required type="password" name="current_password" autocomplete="current-password" class="mt-1.5 h-11 w-full rounded-lg border border-rose-200 bg-transparent px-3 dark:border-rose-900">
                    </label>
                    <button class="rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">
                        Delete my account
                    </button>
                </form>
            </section>
        </div>
    </div>
</div>
<?php page_end(true); ?>
