<?php
require_once __DIR__ . '/_layout.php';
require_auth();
page_start('Workspace');
?>
<main class="mx-auto flex min-h-[calc(100vh-57px)] w-full max-w-[1600px] min-w-0">
    <button data-drawer-backdrop class="fixed inset-0 z-40 hidden bg-slate-950/60 opacity-0 backdrop-blur-[2px] transition-opacity duration-200 md:hidden" aria-label="Close navigation" tabindex="-1"></button>
    <aside data-sidebar id="workspace-sidebar" aria-hidden="true" class="fixed inset-y-0 left-0 z-50 flex w-[calc(100vw-2rem)] max-w-[18rem] -translate-x-full flex-col border-r border-slate-200 bg-white p-4 shadow-2xl transition-transform md:sticky md:top-0 md:z-10 md:h-[calc(100vh-57px)] md:w-64 md:shrink-0 md:translate-x-0 md:shadow-none dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between">
            <a href="dashboard.php" class="flex items-center gap-2 font-bold"><span class="grid h-8 w-8 place-items-center rounded-lg bg-indigo-600 text-white">L</span>My library</a>
            <div class="flex items-center gap-1">
                <button data-category-add class="grid h-8 w-8 place-items-center rounded-lg text-lg text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950" title="Add collection" aria-label="Add collection">+</button>
                <button data-sidebar-close class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 md:hidden dark:hover:bg-slate-800" aria-label="Close navigation">×</button>
            </div>
        </div>
        <nav class="mt-7 flex-1 space-y-1 overflow-y-auto" aria-label="Link filters">
            <button data-filter="all" aria-current="page" class="group flex w-full items-center gap-3 rounded-lg bg-indigo-50 px-3 py-2.5 text-left text-sm font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"><span aria-hidden="true">▦</span><span class="flex-1">All links</span><span data-all-count class="tabular-nums text-xs text-indigo-500">0</span></button>
            <button data-filter="favorites" class="group flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><span class="text-amber-400" aria-hidden="true">★</span><span class="flex-1">Favorites</span><span data-favorites-count class="tabular-nums text-xs text-slate-400">0</span></button>
            <div class="flex items-center justify-between px-3 pb-1 pt-8"><h2 class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400">Collections</h2><button data-category-add class="text-xs font-semibold text-indigo-600 hover:underline">Add</button></div>
            <div data-category-list class="space-y-1"></div>
            <div class="flex items-center justify-between px-3 pb-1 pt-8"><h2 class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400">Tags</h2></div>
            <div data-tag-list class="flex flex-wrap gap-2 px-2 py-1"></div>
            <p data-no-tags class="hidden px-3 text-xs text-slate-400">Tags will appear as you organize links.</p>
        </nav>
        <div class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800"><a href="settings.php" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"><span aria-hidden="true">⚙</span>Settings</a><p class="mt-3 px-3 text-xs text-slate-400">Signed in as <?= h($_SESSION['name'] ?? 'Linkkeeper user') ?></p></div>
    </aside>
    <section class="min-w-0 flex-1">
        <div class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90">
            <div class="flex h-16 min-w-0 items-center gap-1.5 px-2.5 sm:gap-3 sm:px-6">
                <button data-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="false" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-slate-200 text-lg md:hidden dark:border-slate-700" aria-label="Open navigation">☰</button>
                <div class="relative min-w-0 flex-1">
                    <label class="sr-only" for="link-search">Search links</label><span aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">⌕</span>
                    <input id="link-search" data-search autocomplete="off" class="h-10 min-w-0 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-9 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900" placeholder="Search title, URL, description, or tag…">
                    <button data-search-clear class="absolute right-2 top-1/2 hidden -translate-y-1/2 rounded p-1 text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700" aria-label="Clear search">×</button>
                </div>
                <label class="sr-only" for="link-sort">Sort links</label><select id="link-sort" data-sort class="h-10 w-20 shrink-0 rounded-lg border border-slate-200 bg-white px-1 text-[11px] sm:w-auto sm:px-2 sm:text-sm dark:border-slate-700 dark:bg-slate-900"><option value="newest">Newest</option><option value="oldest">Oldest</option><option value="title_asc">Title (A–Z)</option><option value="title_desc">Title (Z–A)</option></select>
                <div class="hidden rounded-lg border border-slate-200 p-1 sm:flex dark:border-slate-700" role="group" aria-label="Link layout">
                    <button data-view-mode="grid" aria-pressed="true" class="grid h-8 w-8 place-items-center rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300" title="Grid view">▦</button><button data-view-mode="list" aria-pressed="false" class="grid h-8 w-8 place-items-center rounded-md text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" title="Compact list">☷</button>
                </div>
                <button data-theme-toggle class="hidden h-10 w-10 place-items-center rounded-lg border border-slate-200 hover:bg-slate-100 sm:grid dark:border-slate-700 dark:hover:bg-slate-800" aria-label="Toggle dark mode" title="Toggle color theme"><span data-theme-icon aria-hidden="true">◐</span></button>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="admin.php" class="hidden rounded-lg px-2 py-2 text-sm font-medium text-slate-500 hover:bg-slate-100 lg:inline-flex dark:hover:bg-slate-800">Admin</a><?php endif ?>
                <a href="settings.php" class="hidden rounded-lg px-2 py-2 text-sm font-medium text-slate-500 hover:bg-slate-100 lg:inline-flex dark:hover:bg-slate-800">Settings</a>
                <button data-link-add class="h-10 shrink-0 rounded-lg bg-indigo-600 px-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 dark:bg-indigo-500 sm:px-4"><span class="sm:hidden">+</span><span class="hidden sm:inline">+ Add Link</span></button>
            </div>
        </div>
        <div class="px-4 py-6 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0 flex-1"><p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Your collection</p><h1 data-view-title class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">All links</h1></div>
                <div class="flex items-center gap-3"><div class="flex rounded-lg border border-slate-200 p-1 sm:hidden dark:border-slate-700" role="group" aria-label="Link layout"><button data-view-mode="grid" aria-pressed="true" class="grid h-7 w-7 place-items-center rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300" title="Grid view">▦</button><button data-view-mode="list" aria-pressed="false" class="grid h-7 w-7 place-items-center rounded-md text-slate-500 dark:hover:bg-slate-800" title="Compact list">☷</button></div><p class="text-sm text-slate-500"><span data-results-count class="tabular-nums font-semibold text-slate-700 dark:text-slate-200">0</span> saved</p></div>
            </div>
            <div data-active-filter-bar class="mt-4 hidden flex-wrap items-center gap-2 rounded-lg border border-indigo-100 bg-indigo-50 px-3 py-2 text-sm dark:border-indigo-900 dark:bg-indigo-950/60"><span data-active-filter-label class="min-w-0 flex-1 break-words font-medium text-indigo-700 dark:text-indigo-300"></span><button data-clear-filters class="shrink-0 font-semibold text-indigo-700 hover:underline dark:text-indigo-300">Clear filters ×</button></div>
            <div data-links class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3"></div>
            <nav data-pagination class="mt-6 hidden flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm dark:border-slate-800 dark:bg-slate-900" aria-label="Link pages">
                <p data-pagination-summary class="w-full tabular-nums text-slate-500 sm:w-auto"></p>
                <div class="ml-auto flex gap-2">
                    <button data-page-previous type="button" class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium disabled:opacity-40 dark:border-slate-700">Previous</button>
                    <button data-page-next type="button" class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium disabled:opacity-40 dark:border-slate-700">Next</button>
                </div>
            </nav>
            <section data-bulk-actions class="mt-4 hidden flex-wrap items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 p-3 dark:border-indigo-900 dark:bg-indigo-950/50" aria-label="Bulk link actions">
                <span data-selection-count class="w-full text-sm font-medium text-indigo-800 sm:mr-auto sm:w-auto dark:text-indigo-200"></span>
                <button data-bulk-action="favorite-on" type="button" class="rounded-lg px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:text-indigo-200 dark:hover:bg-indigo-900">Favorite</button>
                <button data-bulk-action="favorite-off" type="button" class="rounded-lg px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:text-indigo-200 dark:hover:bg-indigo-900">Unfavorite</button>
                <button data-bulk-action="check" type="button" class="rounded-lg px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 disabled:opacity-40 dark:text-indigo-200 dark:hover:bg-indigo-900">Check selected (max 10)</button>
                <button data-bulk-action="delete" type="button" class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:text-rose-300 dark:hover:bg-rose-950">Delete</button>
            </section>
            <div data-empty-state class="hidden rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center sm:px-6 sm:py-14 dark:border-slate-700 dark:bg-slate-900">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-indigo-50 text-2xl text-indigo-600 dark:bg-indigo-950 dark:text-indigo-300" aria-hidden="true">↗</span><h2 class="mt-5 text-lg font-bold">Nothing saved here yet</h2><p data-empty-copy class="mx-auto mt-2 max-w-sm text-sm text-slate-500 dark:text-slate-400">Save a link to make this space useful. Your future self will thank you.</p><div class="mt-5 flex flex-wrap justify-center gap-3"><button data-link-add class="max-w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500">Add your first link</button><button data-empty-reset class="hidden max-w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Clear filters</button></div>
            </div>
        </div>
    </section>
</main>
<div data-modal class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/60 p-4 opacity-0 backdrop-blur-[2px]" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="modal-title" aria-describedby="modal-description">
    <form data-link-form class="max-h-[calc(100vh-2rem)] w-full max-w-xl scale-[0.96] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Library entry</p><h2 id="modal-title" class="mt-1 text-xl font-bold">Add a link</h2><p id="modal-description" class="mt-1 text-sm text-slate-500">Keep a useful page close at hand.</p></div><button type="button" data-modal-close class="grid h-9 w-9 place-items-center rounded-lg text-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Close dialog">×</button></div>
        <input type="hidden" name="id">
        <input type="hidden" name="favicon_url">
        <label class="mt-5 block text-sm font-medium">URL<div class="mt-1 flex gap-2"><input name="url" type="url" required maxlength="2048" placeholder="https://example.com" class="h-10 min-w-0 flex-1 rounded-lg border border-slate-200 bg-transparent px-3 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700"><button type="button" data-fetch-metadata class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"><span data-fetch-spinner class="hidden h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent"></span><span data-fetch-label>Auto-fetch</span></button></div></label>
        <label class="mt-4 block text-sm font-medium">Title<input name="title" required maxlength="255" class="mt-1 h-10 w-full rounded-lg border border-slate-200 bg-transparent px-3 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700"></label>
        <p data-duplicate-warning class="mt-2 hidden rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:bg-amber-950/50 dark:text-amber-300" role="status"></p>
        <label class="mt-4 block text-sm font-medium">Collection<select name="category_id" data-category-select class="mt-1 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 dark:border-slate-700 dark:bg-slate-900"><option value="">Uncategorized</option></select></label>
        <div class="mt-4"><label for="tag-input" class="block text-sm font-medium">Tags <span class="font-normal text-slate-400">Press Enter or comma to add</span></label><div data-tag-box class="mt-1 flex min-h-11 flex-wrap items-center gap-1.5 rounded-lg border border-slate-200 bg-transparent px-2 py-1.5 focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-500/10 dark:border-slate-700"><div data-modal-tags class="contents"></div><input id="tag-input" data-tag-input autocomplete="off" class="min-w-32 flex-1 bg-transparent px-1 py-1 text-sm outline-none" placeholder="Add a tag…"></div><div data-tag-suggestions class="mt-2 flex flex-wrap gap-1.5"></div></div>
        <label class="mt-4 block text-sm font-medium">Description<textarea name="description" rows="3" class="mt-1 w-full resize-y rounded-lg border border-slate-200 bg-transparent px-3 py-2 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700"></textarea></label>
        <label class="mt-4 inline-flex cursor-pointer items-center gap-2 text-sm font-medium"><input name="is_favorite" type="checkbox" class="rounded border-slate-300 text-amber-500 focus:ring-amber-400"><span>Pin as a favorite</span></label>
        <p data-modal-message class="mt-3 min-h-5 text-sm text-rose-600 dark:text-rose-400" role="alert"></p>
        <div class="mt-3 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800"><button type="button" data-modal-close class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Cancel</button><button data-save-link class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500">Save link</button></div>
    </form>
</div>
<?php page_end(); ?>
