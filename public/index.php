<?php
require_once __DIR__ . '/_layout.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
page_start('Save what matters');
?>
<main class="overflow-hidden">
    <section class="mx-auto grid grid-cols-1 max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-12 lg:gap-12 lg:py-24">
        <div class="min-w-0 lg:col-span-6">
            <p data-hero-item class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950 dark:text-indigo-300"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Your calmer corner of the web</p>
            <h1 data-hero-item class="mt-6 max-w-2xl break-words text-4xl font-extrabold tracking-tight sm:text-5xl lg:text-6xl">Save it now.<br><span class="text-indigo-600">Find it when it matters.</span></h1>
            <p data-hero-item class="mt-6 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">A thoughtful home for the articles, tools, and ideas you find online. Organize less. Find more.</p>
            <div data-hero-item class="mt-8 flex flex-wrap gap-3"><a class="rounded-lg bg-indigo-600 px-5 py-3 font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:-translate-y-0.5 hover:bg-indigo-700 dark:bg-indigo-500" href="register.php">Create free account <span aria-hidden="true">→</span></a><a class="rounded-lg border border-slate-300 bg-white px-5 py-3 font-semibold transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800" href="login.php">Sign in</a></div>
            <p data-hero-item class="mt-5 text-xs text-slate-500">Free to start · Your collections stay private unless you share them</p>
        </div>
        <div class="min-w-0 lg:col-span-6">
            <div data-preview-card class="relative min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl shadow-indigo-950/10 sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4 dark:border-slate-800"><div class="min-w-0"><p class="text-xs font-medium text-slate-400">YOUR LIBRARY</p><h2 class="mt-1 font-bold">A little inspiration</h2></div><span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">All organized</span></div>
                <div class="mt-4 space-y-3">
                    <article class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"><div class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950">✦</span><div class="min-w-0 flex-1"><h3 class="truncate text-sm font-semibold">The Shape of Design</h3><p class="mt-1 truncate text-xs text-slate-500">designnotes.example/article</p></div><span class="text-amber-400" aria-label="Favorite">★</span></div><div class="mt-3 flex gap-2"><span class="rounded-full bg-indigo-50 px-2 py-1 text-[10px] text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">Reading</span><span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">design</span></div></article>
                    <article class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"><div class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950">↗</span><div class="min-w-0 flex-1"><h3 class="truncate text-sm font-semibold">A field guide to useful tools</h3><p class="mt-1 truncate text-xs text-slate-500">goodtools.example/field-guide</p></div><span class="text-slate-300 dark:text-slate-600">☆</span></div><div class="mt-3 flex gap-2"><span class="rounded-full bg-indigo-50 px-2 py-1 text-[10px] text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">Ideas</span><span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">work</span></div></article>
                </div>
                <div class="pointer-events-none absolute -right-4 -top-4 -z-10 h-24 w-24 rounded-full bg-indigo-400/20 blur-2xl"></div>
            </div>
        </div>
    </section>
    <section class="border-y border-slate-200 bg-white py-16 dark:border-slate-800 dark:bg-slate-900/50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6"><div class="max-w-xl"><p class="text-sm font-semibold text-indigo-600">A better way to keep links</p><h2 class="mt-2 text-3xl font-bold tracking-tight">Everything you saved,<br class="hidden sm:block"> right where you need it.</h2></div>
            <div data-feature-grid class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-3">
                <article class="rounded-xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900"><span class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-100 text-lg text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">⌕</span><h3 class="mt-5 font-bold">Find it fast</h3><p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Search titles, URLs, descriptions, and tags to bring that one link back in seconds.</p></article>
                <article class="rounded-xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900"><span class="grid h-10 w-10 place-items-center rounded-lg bg-amber-100 text-lg text-amber-600 dark:bg-amber-950 dark:text-amber-400">★</span><h3 class="mt-5 font-bold">Make it yours</h3><p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Build collections, add tags, and star the links you want to keep close.</p></article>
                <article class="rounded-xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900"><span class="grid h-10 w-10 place-items-center rounded-lg bg-emerald-100 text-lg text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">↗</span><h3 class="mt-5 font-bold">Share thoughtfully</h3><p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Keep collections private by default, or create a read-only link when you choose.</p></article>
            </div>
        </div>
    </section>
</main>
<?php page_end(); ?>
