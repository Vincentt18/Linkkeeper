<?php
require_once __DIR__ . '/_layout.php';
$adminId = require_admin();
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals(csrf_token(), (string) ($_POST['_csrf'] ?? ''))) $error = 'Invalid session token.';
    else {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        if ($targetId < 1 || $targetId === $adminId) $error = 'You cannot remove your own account.';
        else $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $targetId]);
    }
}
$stmt = $pdo->prepare('SELECT u.id, u.name, u.email, u.role, u.created_at, COUNT(l.id) AS link_count FROM users u LEFT JOIN links l ON l.user_id = u.id GROUP BY u.id ORDER BY u.created_at DESC');
$stmt->execute();
$users = $stmt->fetchAll();
$countUsers = $pdo->prepare('SELECT COUNT(*) FROM users');
$countUsers->execute();
$totalUsers = (int) $countUsers->fetchColumn();
$countLinks = $pdo->prepare('SELECT COUNT(*) FROM links');
$countLinks->execute();
$totalLinks = (int) $countLinks->fetchColumn();
$countAdmins = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
$countAdmins->execute(['role' => 'admin']);
$totalAdmins = (int) $countAdmins->fetchColumn();
page_start('Admin users', true);
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Administration</p><h1 class="mt-1 text-3xl font-bold tracking-tight">People &amp; access</h1><p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Manage the accounts using your Linkkeeper instance.</p></div><span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">● Admin access</span></div>
    <?php if ($error): ?><p class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-400" role="alert"><?= h($error) ?></p><?php endif ?>
    <div class="mt-7 grid gap-4 sm:grid-cols-3">
        <article data-admin-kpi class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><p class="text-sm text-slate-500">Total users</p><p class="mt-3 text-3xl font-bold tabular-nums"><?= number_format($totalUsers) ?></p></article>
        <article data-admin-kpi class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><p class="text-sm text-slate-500">Saved links</p><p class="mt-3 text-3xl font-bold tabular-nums"><?= number_format($totalLinks) ?></p></article>
        <article data-admin-kpi class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><p class="text-sm text-slate-500">Admin accounts</p><p class="mt-3 text-3xl font-bold tabular-nums"><?= number_format($totalAdmins) ?></p></article>
    </div>
    <section class="mt-7 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"><div><h2 class="font-bold">All accounts</h2><p class="mt-1 text-xs text-slate-500"><?= number_format(count($users)) ?> total</p></div><label class="relative block w-full sm:max-w-xs"><span class="sr-only">Filter users</span><span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">⌕</span><input data-user-search class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm outline-none focus:border-indigo-500 dark:border-slate-700 dark:bg-slate-950" placeholder="Search name or email"></label></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-950/60"><tr><th class="px-5 py-3">User</th><th class="px-5 py-3">Role</th><th class="px-5 py-3">Saved links</th><th class="px-5 py-3">Joined</th><th class="px-5 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <?php foreach ($users as $user): ?>
                <tr data-user-row data-search-text="<?= h(mb_strtolower($user['name'] . ' ' . $user['email'])) ?>" class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                    <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"><?= h(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span><span><span class="block font-semibold"><?= h($user['name']) ?></span><span class="mt-0.5 block text-xs text-slate-500"><?= h($user['email']) ?></span></span></div></td>
                    <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $user['role'] === 'admin' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' ?>"><?= h(ucfirst($user['role'])) ?></span></td>
                    <td class="px-5 py-4 font-medium tabular-nums"><?= number_format((int) $user['link_count']) ?></td>
                    <td class="px-5 py-4 text-slate-500 tabular-nums"><?= h(date('M j, Y', strtotime($user['created_at']))) ?></td>
                    <td class="px-5 py-4 text-right"><?php if ((int) $user['id'] !== $adminId): ?><button type="button" data-delete-user data-user-id="<?= (int) $user['id'] ?>" data-user-name="<?= h($user['name']) ?>" class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950">Delete</button><?php else: ?><span class="text-xs text-slate-400">You</span><?php endif ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
        <p data-users-empty class="hidden px-5 py-10 text-center text-sm text-slate-500">No matching users.</p>
    </section>
</div>
<div data-admin-delete-modal class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/60 p-4 opacity-0 backdrop-blur-[2px]" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="admin-delete-title">
    <form data-admin-delete-form method="post" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="user_id">
        <span class="grid h-11 w-11 place-items-center rounded-full bg-rose-50 text-xl text-rose-600 dark:bg-rose-950 dark:text-rose-400">!</span>
        <h2 id="admin-delete-title" class="mt-4 text-lg font-bold">Delete this account?</h2><p class="mt-2 text-sm leading-6 text-slate-500">Remove <strong data-delete-user-name class="text-slate-800 dark:text-slate-200"></strong> and permanently delete their saved links and collections.</p>
        <div class="mt-6 flex justify-end gap-2"><button type="button" data-delete-cancel class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold dark:border-slate-700">Cancel</button><button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Delete account</button></div>
    </form>
</div>
<?php page_end(true); ?>
