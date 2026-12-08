<?php
require_once __DIR__ . '/_layout.php';
$token = (string) ($_GET['token'] ?? '');
$stmt = $pdo->prepare('SELECT c.id, c.user_id, c.name, u.name AS owner FROM categories c JOIN users u ON u.id = c.user_id WHERE c.share_token = :token AND c.is_public = 1 LIMIT 1');
$stmt->execute(['token' => $token]);
$category = $stmt->fetch();
page_start('Shared collection');
?>
<main class="mx-auto max-w-5xl px-4 py-10 sm:px-6"><div class="mb-8 flex items-center justify-between border-b border-slate-200 pb-4 dark:border-slate-800"><a href="index.php" class="flex items-center gap-2 text-sm font-bold"><span class="grid h-8 w-8 place-items-center rounded-lg bg-indigo-600 text-white">L</span>Linkkeeper</a><span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">Read-only collection</span></div>
<?php if (!$category): ?><div class="rounded-xl border border-slate-200 bg-white p-8 text-center dark:border-slate-800 dark:bg-slate-900"><h1 class="text-2xl font-bold">Collection unavailable</h1><p class="mt-3 text-slate-500">This collection may have been made private or the link is invalid.</p></div>
<?php else:
    $linksStmt = $pdo->prepare('SELECT l.url, l.title, l.description, l.favicon_url, l.broken, l.created_at, (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR \',\') FROM link_tags lt JOIN tags t ON t.id = lt.tag_id WHERE lt.link_id = l.id AND t.user_id = l.user_id) AS tags FROM links l WHERE l.user_id = :user AND l.category_id = :category ORDER BY l.created_at DESC');
    $linksStmt->execute(['user' => $category['user_id'], 'category' => $category['id']]);
    $links = $linksStmt->fetchAll();
?>
<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"><div class="flex flex-wrap items-start justify-between gap-5"><div><p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Shared collection</p><h1 class="mt-2 text-3xl font-bold tracking-tight"><?= h($category['name']) ?></h1><p class="mt-2 text-sm text-slate-500">Curated by <?= h($category['owner']) ?></p></div><div class="rounded-xl bg-slate-50 px-4 py-3 text-right dark:bg-slate-800"><p class="text-2xl font-bold tabular-nums"><?= number_format(count($links)) ?></p><p class="text-xs text-slate-500">saved links</p></div></div></section>
<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <?php foreach ($links as $link): ?>
        <article data-shared-card class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800">
                    <?php if (!empty($link['favicon_url'])): ?>
                        <img src="<?= h($link['favicon_url']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" data-shared-favicon class="h-5 w-5 object-contain">
                        <span data-shared-favicon-fallback class="hidden" aria-hidden="true">↗</span>
                    <?php else: ?>↗<?php endif ?>
                </span>
                <h2 class="min-w-0 flex-1 font-semibold"><a class="text-slate-900 hover:text-indigo-700 hover:underline dark:text-slate-100 dark:hover:text-indigo-300" target="_blank" rel="noopener noreferrer" href="<?= h($link['url']) ?>"><?= h($link['title']) ?></a></h2>
            </div>
            <p class="mt-2 truncate text-xs text-slate-500"><?= h((string) parse_url($link['url'], PHP_URL_HOST)) ?></p>
            <?php if ($link['description']): ?><p class="mt-3 line-clamp-2 text-sm leading-5 text-slate-500 dark:text-slate-400"><?= h($link['description']) ?></p><?php endif ?>
            <?php if (!empty($link['broken'])): ?><span class="mt-2 inline-flex rounded-full bg-rose-50 px-2 py-1 text-xs font-medium text-rose-600 dark:bg-rose-950 dark:text-rose-400">Link may be unavailable</span><?php endif ?>
            <div class="mt-4 flex min-h-6 flex-wrap gap-1.5">
                <?php foreach (explode(',', (string) $link['tags']) as $tag): if ($tag !== ''): ?><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300"><?= h($tag) ?></span><?php endif; endforeach ?>
            </div>
        </article>
    <?php endforeach ?>
</div>
<?php if (!$links): ?><p class="mt-8 text-slate-500">This collection has no links yet.</p><?php endif; endif ?>
<footer class="mt-12 border-t border-slate-200 pt-5 text-center text-xs text-slate-400 dark:border-slate-800">Shared with care · <a href="index.php" class="font-semibold text-indigo-600 hover:underline">Powered by Linkkeeper</a></footer>
</main>
<?php page_end(); ?>
