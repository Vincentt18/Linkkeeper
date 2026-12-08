import { actionButton, api, confirmAction, element, globeIcon, gsap, reduceMotion, toast } from './core.js';

  export function initDashboard(container) {
    const categoryNode = document.querySelector('[data-category-list]');
    const tagNode = document.querySelector('[data-tag-list]');
    const modal = document.querySelector('[data-modal]');
    const modalDialog = modal.querySelector('form');
    const form = document.querySelector('[data-link-form]');
    const search = document.querySelector('[data-search]');
    const sort = document.querySelector('[data-sort]');
    const categorySelect = document.querySelector('[data-category-select]');
    const emptyState = document.querySelector('[data-empty-state]');
    const emptyCopy = document.querySelector('[data-empty-copy]');
    const viewTitle = document.querySelector('[data-view-title]');
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-drawer-backdrop]');
    const searchClear = document.querySelector('[data-search-clear]');
    const tagInput = document.querySelector('[data-tag-input]');
    const tagList = document.querySelector('[data-modal-tags]');
    const tagSuggestions = document.querySelector('[data-tag-suggestions]');
    const state = {
      filter: 'all',
      category: '',
      tag: '',
      favorites: false,
      categories: [],
      tags: [],
      links: [],
      modalTags: [],
      total: 0,
      page: 1,
      pages: 1,
      perPage: 24,
      selectedIds: new Set(),
      view: (() => { try { return localStorage.getItem('linkkeeper_view') === 'list' ? 'list' : 'grid'; } catch (error) { return 'grid'; } })(),
      requestId: 0,
    };
    let searchTimer;
    let returnFocus = null;
    let drawerOpen = false;

    function updateViewMode() {
      container.classList.toggle('md:grid-cols-2', state.view === 'grid');
      container.classList.toggle('xl:grid-cols-3', state.view === 'grid');
      container.classList.toggle('space-y-2.5', state.view === 'list');
      container.classList.toggle('grid', state.view === 'grid');
      document.querySelectorAll('[data-view-mode]').forEach((button) => {
        const selected = button.dataset.viewMode === state.view;
        button.setAttribute('aria-pressed', String(selected));
        button.classList.toggle('bg-indigo-50', selected);
        button.classList.toggle('text-indigo-700', selected);
        button.classList.toggle('dark:bg-indigo-950', selected);
        button.classList.toggle('dark:text-indigo-300', selected);
      });

      try { localStorage.setItem('linkkeeper_view', state.view); } catch (error) {}
    }

    async function loadCategories() {
      await api('../api/tags.php?unused=1', { method: 'DELETE' });
      const result = await api('../api/categories.php');
      state.categories = result.categories;
      categoryNode.replaceChildren();
      categorySelect.replaceChildren(new Option('Uncategorized', ''));
      for (const category of state.categories) {
        const row = element('div', undefined, 'group flex items-center gap-0.5');
        const select = actionButton('', 'category-filter', 'min-w-0 flex-1 text-left text-slate-600 dark:text-slate-300', `Open ${category.name}`);
        select.dataset.id = category.id;
        select.setAttribute('aria-current', state.category === String(category.id) ? 'page' : 'false');
        if (state.category === String(category.id)) select.classList.add('bg-indigo-50', 'text-indigo-700', 'dark:bg-indigo-950', 'dark:text-indigo-300');
        select.append(element('span', '▱', 'mr-2 text-slate-400'));
        select.append(element('span', category.name, 'truncate'));
        select.append(element('span', String(category.link_count), 'ml-auto pl-2 text-xs tabular-nums text-slate-400'));
        row.append(select);
        const controls = element('span', undefined, 'flex shrink-0');
        const edit = actionButton('···', 'category-edit', 'px-1 text-xs text-slate-400 hover:text-indigo-600', `Edit ${category.name}`);
        edit.dataset.id = category.id;
        const isPublic = Boolean(Number(category.is_public));
        if (isPublic) {
          const copy = actionButton('Copy link', 'category-copy', 'px-1 text-[10px] text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950', `Copy link for ${category.name}`);
          copy.dataset.id = category.id;
          const stop = actionButton('Stop sharing', 'category-unshare', 'px-1 text-[10px] text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950', `Stop sharing ${category.name}`);
          stop.dataset.id = category.id;
          controls.append(copy, stop);
        } else {
          const share = actionButton('Share', 'category-share', 'px-1 text-xs text-slate-400 hover:text-emerald-600', `Share ${category.name}`);
          share.dataset.id = category.id;
          controls.append(share);
        }
        const remove = actionButton('×', 'category-delete', 'px-1 text-base text-slate-400 hover:text-rose-600', `Delete ${category.name}`);
        remove.dataset.id = category.id;
        controls.prepend(edit);
        controls.append(remove);
        row.append(controls);
        categoryNode.append(row);
        categorySelect.add(new Option(category.name, category.id));
      }
      const tagResult = await api('../api/tags.php');
      state.tags = tagResult.tags.map((item) => item.name);
      tagNode.replaceChildren();
      document.querySelector('[data-no-tags]').classList.toggle('hidden', state.tags.length > 0);
      for (const name of state.tags) {
        const tag = actionButton(`#${name}`, 'tag-filter', 'rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600 hover:bg-indigo-50 hover:text-indigo-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-indigo-950 dark:hover:text-indigo-300', `Filter by ${name}`);
        tag.dataset.tag = name;
        tagNode.append(tag);
      }
      renderTagSuggestions();
    }

    function renderTagSuggestions() {
      tagSuggestions.replaceChildren();
      const unused = state.tags.filter((tag) => !state.modalTags.includes(tag)).slice(0, 8);
      for (const name of unused) {
        const suggestion = actionButton(`+ ${name}`, 'suggest-tag', 'rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-500 hover:bg-indigo-50 hover:text-indigo-700 dark:bg-slate-800 dark:hover:bg-indigo-950', `Add tag ${name}`);
        suggestion.dataset.tag = name;
        tagSuggestions.append(suggestion);
      }
    }

    function renderModalTags() {
      tagList.replaceChildren();
      for (const name of state.modalTags) {
        const chip = element('span', undefined, 'inline-flex items-center gap-1 rounded-full bg-indigo-50 py-1 pl-2.5 pr-1 text-xs font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300');
        chip.append(element('span', name));
        const remove = actionButton('×', 'remove-modal-tag', 'grid h-5 w-5 place-items-center rounded-full p-0 text-sm text-indigo-500 hover:bg-indigo-100 dark:hover:bg-indigo-900', `Remove ${name}`);
        remove.dataset.tag = name;
        chip.append(remove);
        tagList.append(chip);
        if (gsap && !reduceMotion) gsap.fromTo(chip, { opacity: 0, scale: 0.8 }, { opacity: 1, scale: 1, duration: 0.18, ease: 'back.out(2.5)' });
      }
      renderTagSuggestions();
    }

    function addModalTag(value) {
      const name = value.trim().replace(/,$/, '').trim();
      if (!name || state.modalTags.some((tag) => tag.toLowerCase() === name.toLowerCase())) return;
      if (name.length > 50) {
        document.querySelector('[data-modal-message]').textContent = 'Tag names must be 50 characters or fewer.';
        return;
      }
      state.modalTags.push(name);
      tagInput.value = '';
      renderModalTags();
    }

    function animateCards() {
      const cards = container.querySelectorAll('.link-card');
      if (!cards.length || !gsap || reduceMotion) return;
      gsap.fromTo(cards, { opacity: 0, y: 12, scale: 0.985 }, {
        opacity: 1, y: 0, scale: 1, duration: 0.28,
        stagger: { amount: 0.25, from: 'start' }, ease: 'power2.out', clearProps: 'transform',
      });
    }

    function renderLinks() {
      const emptyWasHidden = emptyState.classList.contains('hidden');
      const oldCount = Number(document.querySelector('[data-results-count]').textContent) || 0;
      container.replaceChildren();
      container.classList.toggle('grid', state.view === 'grid');
      container.classList.toggle('grid-cols-1', state.view === 'grid');
      container.classList.toggle('gap-4', state.view === 'grid');
      container.classList.toggle('space-y-2.5', state.view === 'list');
      for (const link of state.links) {
        const card = element('article', undefined, `link-card group rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md sm:p-5 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-900 ${state.view === 'list' ? 'flex flex-col gap-3 sm:flex-row sm:items-center' : ''}`);
        card.dataset.id = link.id;
        const body = element('div', undefined, state.view === 'list' ? 'min-w-0 flex-1' : '');
        const top = element('div', undefined, 'flex items-start gap-3');
        const select = element('input');
        select.type = 'checkbox';
        select.dataset.selectLink = '';
        select.dataset.id = link.id;
        select.checked = state.selectedIds.has(Number(link.id));
        select.setAttribute('aria-label', `Select ${link.title}`);
        select.className = 'mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500';
        const favicon = element('span', undefined, 'grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300');
        if (link.favicon_url) {
          const image = element('img', undefined, 'h-5 w-5 object-contain');
          image.src = link.favicon_url;
          image.alt = '';
          image.loading = 'lazy';
          image.referrerPolicy = 'no-referrer';
          image.addEventListener('error', () => favicon.replaceChildren(globeIcon()), { once: true });
          favicon.append(image);
        } else favicon.append(globeIcon());
        const titleWrap = element('div', undefined, 'min-w-0 flex-1');
        const title = element('a', link.title, 'line-clamp-1 font-semibold leading-6 text-slate-900 hover:text-indigo-700 hover:underline dark:text-slate-100 dark:hover:text-indigo-300');
        title.href = link.url;
        title.target = '_blank';
        title.rel = 'noopener noreferrer';
        const host = (() => {
          try { return new URL(link.url).host; } catch (error) { return link.url; }
        })();
        const url = element('a', host, 'mt-0.5 block truncate text-xs text-slate-500 hover:underline dark:text-slate-400');
        url.href = link.url;
        url.target = '_blank';
        url.rel = 'noopener noreferrer';
        url.title = link.url;
        titleWrap.append(title, url);
        const star = actionButton(link.is_favorite ? '★' : '☆', 'favorite', 'shrink-0 p-1 text-xl leading-none text-amber-400', link.is_favorite ? 'Remove from favorites' : 'Add to favorites');
        star.dataset.id = link.id;
        star.setAttribute('aria-pressed', String(Boolean(link.is_favorite)));
        top.append(select, favicon, titleWrap, star);
        body.append(top);
        if (link.description) body.append(element('p', link.description, `mt-3 text-sm leading-5 text-slate-500 dark:text-slate-400 ${state.view === 'list' ? 'line-clamp-1' : 'line-clamp-2'}`));
        if (link.broken) body.append(element('span', 'Link may be unavailable', 'mt-2 inline-flex rounded-full bg-rose-50 px-2 py-1 text-xs font-medium text-rose-600 dark:bg-rose-950 dark:text-rose-400'));
        const footer = element('div', undefined, `mt-4 flex flex-wrap items-center justify-between gap-2 ${state.view === 'list' ? 'sm:mt-0 sm:w-[42%] sm:shrink-0' : ''}`);
        const metadata = element('div', undefined, 'flex min-w-0 flex-wrap items-center gap-1.5');
        if (link.category) metadata.append(element('span', link.category, 'max-w-32 truncate rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300'));
        const tagWrap = element('div', undefined, 'flex flex-wrap items-center gap-1.5');
        const allTags = Array.isArray(link.tags) ? link.tags : [];
        for (const name of allTags.slice(0, 3)) {
          const tag = actionButton(`#${name}`, 'tag-filter', 'max-w-24 truncate rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300', `Filter by ${name}`);
          tag.dataset.tag = name;
          tagWrap.append(tag);
        }
        if (allTags.length > 3) {
          const more = actionButton(`+${allTags.length - 3}`, 'expand-tags', 'rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300', `Show ${allTags.length - 3} more tags`);
          more.dataset.id = link.id;
          tagWrap.append(more);
        }
        metadata.append(tagWrap);
        footer.append(metadata);
        const right = element('div', undefined, 'ml-auto flex shrink-0 items-center gap-2');
        const date = element('time', formatDate(link.created_at), 'whitespace-nowrap text-xs tabular-nums text-slate-400');
        date.dateTime = link.created_at;
        right.append(date);
        const check = actionButton('Check', 'check-link', 'text-xs text-slate-400 hover:text-indigo-600', 'Check link availability');
        check.dataset.id = link.id;
        const edit = actionButton('✎', 'edit', 'text-slate-400 hover:text-indigo-600', 'Edit link');
        edit.dataset.id = link.id;
        const remove = actionButton('×', 'delete', 'text-base text-slate-400 hover:text-rose-600', 'Delete link');
        remove.dataset.id = link.id;
        right.append(check, edit, remove);
        footer.append(right);
        if (state.view === 'list') card.append(body, footer);
        else card.append(body, footer);
        container.append(card);
      }
      emptyState.classList.toggle('hidden', state.links.length > 0);
      if (!state.links.length && emptyWasHidden && gsap && !reduceMotion) gsap.fromTo(emptyState, { opacity: 0, y: 8 }, { opacity: 1, y: 0, duration: 0.24, ease: 'power2.out' });
      if (!state.links.length) {
        const filtered = Boolean(search.value.trim() || state.category || state.tag || state.favorites);
        emptyCopy.textContent = filtered ? 'Try another search or clear the current filters to see more of your library.' : 'Save a link to make this space useful. Your future self will thank you.';
        document.querySelector('[data-empty-reset]').classList.toggle('hidden', !filtered);
      }
      document.querySelector('[data-results-count]').textContent = String(state.total);
      const pagination = document.querySelector('[data-pagination]');
      const paginationSummary = document.querySelector('[data-pagination-summary]');
      const start = state.total ? ((state.page - 1) * state.perPage) + 1 : 0;
      const end = Math.min(state.page * state.perPage, state.total);
      pagination.classList.toggle('hidden', state.total <= state.perPage);
      pagination.classList.toggle('flex', state.total > state.perPage);
      paginationSummary.textContent = `Showing ${start}–${end} of ${state.total}`;
      document.querySelector('[data-page-previous]').disabled = state.page <= 1;
      document.querySelector('[data-page-next]').disabled = state.page >= state.pages;
      updateBulkActions();
      if (oldCount !== state.links.length && gsap && !reduceMotion) {
        gsap.fromTo('[data-results-count]', { scale: 1.15 }, { scale: 1, duration: 0.24, ease: 'back.out(2.5)' });
      }
      animateCards();
    }

    function updateBulkActions() {
      const actions = document.querySelector('[data-bulk-actions]');
      const selectedCount = state.selectedIds.size;
      actions.classList.toggle('hidden', selectedCount === 0);
      actions.classList.toggle('flex', selectedCount > 0);
      document.querySelector('[data-selection-count]').textContent = `${selectedCount} selected`;
      document.querySelector('[data-bulk-action="check"]').disabled = selectedCount > 10;
    }

    function formatDate(value) {
      const date = new Date(`${String(value).replace(' ', 'T')}Z`);
      return Number.isNaN(date.getTime()) ? '' : new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', year: 'numeric' }).format(date);
    }

    async function loadStats() {
      const result = await api('../api/links.php?stats=1');
      updateCounter('[data-all-count]', result.total);
      updateCounter('[data-favorites-count]', result.favorites);
    }

    function updateCounter(selector, value) {
      const counter = document.querySelector(selector);
      const previous = counter.textContent;
      counter.textContent = String(value);
      if (previous !== String(value) && gsap && !reduceMotion) gsap.fromTo(counter, { scale: 1.25 }, { scale: 1, duration: 0.26, ease: 'back.out(2.5)' });
    }

    function updateFilterBar() {
      const bar = document.querySelector('[data-active-filter-bar]');
      const hasFilter = Boolean(state.category || state.tag || state.favorites || search.value.trim());
      bar.classList.toggle('hidden', !hasFilter);
      bar.classList.toggle('flex', hasFilter);
      const category = state.categories.find((item) => String(item.id) === state.category);
      const labels = [];
      if (state.favorites) labels.push('Favorites');
      if (category) labels.push(category.name);
      if (state.tag) labels.push(`#${state.tag}`);
      if (search.value.trim()) labels.push(`Search: “${search.value.trim()}”`);
      document.querySelector('[data-active-filter-label]').textContent = labels.join(' · ') || 'Filtered links';
    }

    async function loadLinks() {
      const requestId = ++state.requestId;
      const params = new URLSearchParams({ q: search.value.trim(), sort: sort.value, page: String(state.page), per_page: String(state.perPage) });
      if (state.category) params.set('category', state.category);
      if (state.tag) params.set('tag', state.tag);
      if (state.favorites) params.set('favorites', '1');
      const result = await api(`../api/links.php?${params}`);
      if (requestId !== state.requestId) return;
      state.links = result.links;
      state.total = result.total;
      state.page = result.page;
      state.pages = result.pages;
      renderLinks();
      updateFilterBar();
    }

    function activateFilter(filter, value = '') {
      state.page = 1;
      state.filter = filter;
      state.category = filter === 'category' ? value : '';
      state.tag = filter === 'tag' ? value : '';
      state.favorites = filter === 'favorites';
      const category = state.categories.find((item) => String(item.id) === state.category);
      viewTitle.textContent = filter === 'category' ? category?.name || 'Collection' : filter === 'tag' ? `#${value}` : filter === 'favorites' ? 'Favorites' : 'All links';
      document.querySelectorAll('[data-filter]').forEach((button) => {
        const active = button.dataset.filter === filter && (filter !== 'category' || button.dataset.id === value);
        button.setAttribute('aria-current', active ? 'page' : 'false');
        button.classList.toggle('bg-indigo-50', active);
        button.classList.toggle('font-semibold', active);
        button.classList.toggle('text-indigo-700', active);
        button.classList.toggle('dark:bg-indigo-950', active);
        button.classList.toggle('dark:text-indigo-300', active);
      });
      document.querySelectorAll('[data-action="category-filter"]').forEach((button) => {
        const active = filter === 'category' && button.dataset.id === value;
        button.classList.toggle('bg-indigo-50', active);
        button.classList.toggle('text-indigo-700', active);
        button.classList.toggle('dark:bg-indigo-950', active);
        button.classList.toggle('dark:text-indigo-300', active);
        if (active && gsap && !reduceMotion) gsap.fromTo(button, { scale: 1.025 }, { scale: 1, duration: 0.24, ease: 'power2.out' });
      });
      loadLinks().catch((error) => toast(error.message, true));
    }

    function openModal(link = null, trigger = document.activeElement) {
      form.reset();
      form.elements.id.value = link?.id || '';
      form.elements.url.value = link?.url || '';
      form.elements.favicon_url.value = link?.favicon_url || '';
      form.elements.title.value = link?.title || '';
      form.elements.description.value = link?.description || '';
      form.elements.category_id.value = link?.category_id || '';
      form.elements.is_favorite.checked = Boolean(link?.is_favorite);
      state.modalTags = [...(link?.tags || [])];
      renderModalTags();
      document.querySelector('#modal-title').textContent = link ? 'Edit link' : 'Add a link';
      document.querySelector('#modal-description').textContent = link ? 'Update your saved page and its details.' : 'Keep a useful page close at hand.';
      document.querySelector('[data-modal-message]').textContent = '';
      document.querySelector('[data-duplicate-warning]').textContent = '';
      document.querySelector('[data-duplicate-warning]').classList.add('hidden');
      returnFocus = trigger;
      modal.classList.remove('hidden');
      modal.classList.add('flex');
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('overflow-hidden');
      if (gsap && !reduceMotion) {
        gsap.fromTo(modal, { opacity: 0 }, { opacity: 1, duration: 0.2, ease: 'power2.out' });
        gsap.fromTo(modalDialog, { opacity: 0, y: 18, scale: 0.96 }, { opacity: 1, y: 0, scale: 1, duration: 0.28, ease: 'power3.out' });
      } else {
        modal.style.opacity = '1';
        modalDialog.style.transform = 'none';
      }
      form.elements.url.focus();
    }

    function closeModal() {
      const finish = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        modal.style.opacity = '';
        modalDialog.style.transform = '';
        if (returnFocus && typeof returnFocus.focus === 'function') returnFocus.focus();
      };
      if (gsap && !reduceMotion) {
        gsap.to(modalDialog, { opacity: 0, y: 12, scale: 0.98, duration: 0.16, ease: 'power2.in' });
        gsap.to(modal, { opacity: 0, duration: 0.18, ease: 'power2.in', onComplete: finish });
      } else finish();
    }

    function setDrawer(open) {
      drawerOpen = open;
      const toggle = document.querySelector('[data-sidebar-toggle]');
      toggle.setAttribute('aria-expanded', String(open));
      sidebar.setAttribute('aria-hidden', String(!open && window.innerWidth < 768));
      if (open) {
        backdrop.classList.remove('hidden');
        backdrop.classList.remove('opacity-0');
        sidebar.classList.remove('-translate-x-full');
        document.body.classList.add('overflow-hidden');
        if (gsap && !reduceMotion) {
          gsap.fromTo(backdrop, { opacity: 0 }, { opacity: 1, duration: 0.2, ease: 'power2.out' });
          gsap.fromTo(sidebar, { xPercent: -100 }, { xPercent: 0, duration: 0.28, ease: 'power3.out', clearProps: 'transform' });
        }
        document.querySelector('[data-sidebar-close]').focus();
      } else {
        const finish = () => {
          backdrop.classList.add('hidden');
          backdrop.classList.add('opacity-0');
          sidebar.classList.add('-translate-x-full');
          document.body.classList.remove('overflow-hidden');
          toggle.focus();
        };
        if (gsap && !reduceMotion) {
          gsap.to(backdrop, { opacity: 0, duration: 0.18, ease: 'power2.in' });
          gsap.to(sidebar, { xPercent: -100, duration: 0.22, ease: 'power2.in', onComplete: finish });
        } else finish();
      }
    }
    if (window.innerWidth >= 768) sidebar.setAttribute('aria-hidden', 'false');

    document.querySelectorAll('[data-link-add]').forEach((button) => button.addEventListener('click', () => openModal(null, button)));
    document.querySelectorAll('[data-modal-close]').forEach((button) => button.addEventListener('click', closeModal));
    modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    backdrop.addEventListener('click', () => setDrawer(false));
    document.querySelector('[data-sidebar-toggle]').addEventListener('click', () => setDrawer(true));
    document.querySelector('[data-sidebar-close]').addEventListener('click', () => setDrawer(false));
    window.addEventListener('resize', () => {
      if (window.innerWidth >= 768) {
        drawerOpen = false;
        sidebar.setAttribute('aria-hidden', 'false');
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.add('hidden', 'opacity-0');
        document.body.classList.remove('overflow-hidden');
        if (gsap) gsap.set(sidebar, { clearProps: 'transform' });
      } else {
        sidebar.setAttribute('aria-hidden', String(!drawerOpen));
      }
    });

    modal.addEventListener('keydown', (event) => {
      if (event.key !== 'Tab') return;
      const focusable = [...modal.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]')].filter((node) => !node.closest('.hidden'));
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        if (!modal.classList.contains('hidden')) closeModal();
        else if (drawerOpen) setDrawer(false);
      }
    });

    document.querySelector('[data-fetch-metadata]').addEventListener('click', async () => {
      const button = document.querySelector('[data-fetch-metadata]');
      const spinner = document.querySelector('[data-fetch-spinner]');
      const label = document.querySelector('[data-fetch-label]');
      button.disabled = true;
      spinner.classList.remove('hidden');
      label.textContent = 'Fetching…';
      try {
        const result = await api('../api/metadata.php', { method: 'POST', body: JSON.stringify({ url: form.elements.url.value }) });
        if (!form.elements.title.value) form.elements.title.value = result.title;
        form.elements.favicon_url.value = result.favicon || '';
        toast('Page details fetched.');
      } catch (error) {
        document.querySelector('[data-modal-message]').textContent = error.message;
      } finally {
        button.disabled = false;
        spinner.classList.add('hidden');
        label.textContent = 'Auto-fetch';
      }
    });

    form.elements.url.addEventListener('input', () => {
      form.elements.favicon_url.value = '';
      document.querySelector('[data-duplicate-warning]').classList.add('hidden');
    });
    form.elements.url.addEventListener('blur', checkDuplicate);
    categorySelect.addEventListener('change', checkDuplicate);

    async function checkDuplicate() {
      const warning = document.querySelector('[data-duplicate-warning]');
      const url = form.elements.url.value.trim();
      if (!url) {
        warning.classList.add('hidden');
        return null;
      }
      try {
        const params = new URLSearchParams({
          duplicate_url: url,
          category_id: form.elements.category_id.value,
          exclude_id: form.elements.id.value || '0',
        });
        const result = await api(`../api/links.php?${params}`);
        if (result.duplicate) {
          warning.textContent = `This collection already has “${result.duplicate.title}” saved with the same URL. Saving again is allowed.`;
          warning.classList.remove('hidden');
        } else {
          warning.textContent = '';
          warning.classList.add('hidden');
        }
        return result.duplicate;
      } catch (error) {
        warning.textContent = `Duplicate check failed: ${error.message}`;
        warning.classList.remove('hidden');
        return null;
      }
    }

    tagInput.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        addModalTag(tagInput.value);
      } else if (event.key === 'Backspace' && !tagInput.value && state.modalTags.length) {
        state.modalTags.pop();
        renderModalTags();
      }
    });
    tagInput.addEventListener('input', () => {
      if (tagInput.value.endsWith(',')) addModalTag(tagInput.value);
    });
    document.querySelector('[data-tag-box]').addEventListener('click', () => tagInput.focus());

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const save = document.querySelector('[data-save-link]');
      save.disabled = true;
      try {
        const duplicate = await checkDuplicate();
        if (duplicate && !confirm(`“${duplicate.title}” already has this URL in the selected collection. Save another copy anyway?`)) return;
        const payload = {
          id: Number(form.elements.id.value) || undefined,
          url: form.elements.url.value,
          title: form.elements.title.value,
          description: form.elements.description.value,
          favicon_url: form.elements.favicon_url.value,
          category_id: form.elements.category_id.value || null,
          tags: [...state.modalTags],
          is_favorite: form.elements.is_favorite.checked,
        };
        await api('../api/links.php', { method: payload.id ? 'PATCH' : 'POST', body: JSON.stringify(payload) });
        closeModal();
        await Promise.all([loadLinks(), loadCategories(), loadStats()]);
        toast('Link saved.');
      } catch (error) {
        document.querySelector('[data-modal-message]').textContent = error.message;
      } finally {
        save.disabled = false;
      }
    });

    container.addEventListener('change', (event) => {
      const input = event.target.closest('input[data-select-link]');
      if (!input) return;
      const id = Number(input.dataset.id);
      if (input.checked) state.selectedIds.add(id);
      else state.selectedIds.delete(id);
      updateBulkActions();
    });

    document.querySelector('[data-bulk-actions]').addEventListener('click', async (event) => {
      const button = event.target.closest('[data-bulk-action]');
      if (!button || !state.selectedIds.size) return;
      const ids = [...state.selectedIds];
      const action = button.dataset.bulkAction;
      if (action === 'delete' && !(await confirmAction(`This action cannot be undone. This will permanently delete ${ids.length} selected link(s).`))) return;
      if (action === 'check' && ids.length > 10) return;
      button.disabled = true;
      try {
        if (action === 'check') {
          for (const id of ids) {
            await api('../api/links.php', { method: 'PATCH', body: JSON.stringify({ id, check_availability: true }) });
          }
          toast(`Checked ${ids.length} link(s).`);
        } else {
          const bulkAction = action === 'delete' ? 'delete' : 'favorite';
          const favorite = action === 'favorite-on';
          const result = await api('../api/links.php', {
            method: 'PATCH',
            body: JSON.stringify({ bulk_action: bulkAction, ids, is_favorite: favorite }),
          });
          toast(action === 'delete' ? `Deleted ${result.affected} link(s).` : `Updated ${result.affected} link(s).`);
          state.selectedIds.clear();
        }
        await Promise.all([loadLinks(), loadStats(), loadCategories()]);
      } catch (error) {
        toast(error.message, true);
      } finally {
        button.disabled = false;
      }
    });

    document.querySelectorAll('[data-filter]').forEach((button) => button.addEventListener('click', () => {
      activateFilter(button.dataset.filter === 'favorites' ? 'favorites' : 'all');
      if (window.innerWidth < 768 && drawerOpen) setDrawer(false);
    }));
    document.querySelector('[data-clear-filters]').addEventListener('click', resetFilters);
    document.querySelector('[data-empty-reset]').addEventListener('click', resetFilters);
    function resetFilters() {
      search.value = '';
      state.filter = 'all';
      state.category = '';
      state.tag = '';
      state.favorites = false;
      viewTitle.textContent = 'All links';
      activateFilter('all');
    }

    search.addEventListener('input', () => {
      state.page = 1;
      searchClear.classList.toggle('hidden', !search.value);
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadLinks().catch((error) => toast(error.message, true)), 180);
      updateFilterBar();
    });
    searchClear.addEventListener('click', () => {
      search.value = '';
      search.dispatchEvent(new Event('input'));
      search.focus();
    });
    sort.addEventListener('change', () => {
      state.page = 1;
      loadLinks().catch((error) => toast(error.message, true));
    });
    document.querySelector('[data-page-previous]').addEventListener('click', () => {
      if (state.page <= 1) return;
      state.page--;
      loadLinks().catch((error) => toast(error.message, true));
    });
    document.querySelector('[data-page-next]').addEventListener('click', () => {
      if (state.page >= state.pages) return;
      state.page++;
      loadLinks().catch((error) => toast(error.message, true));
    });
    document.querySelectorAll('[data-view-mode]').forEach((button) => button.addEventListener('click', () => {
      state.view = button.dataset.viewMode;
      updateViewMode();
      renderLinks();
    }));

    document.addEventListener('click', async (event) => {
      const button = event.target.closest('button[data-action]');
      if (!button) return;
      const action = button.dataset.action;
      const id = Number(button.dataset.id);
      try {
        if (action === 'category-filter') {
          activateFilter('category', String(button.dataset.id));
          if (window.innerWidth < 768 && drawerOpen) setDrawer(false);
        } else if (action === 'tag-filter') {
          activateFilter('tag', button.dataset.tag);
          if (window.innerWidth < 768 && drawerOpen) setDrawer(false);
        } else if (action === 'suggest-tag') {
          addModalTag(button.dataset.tag);
        } else if (action === 'remove-modal-tag') {
          state.modalTags = state.modalTags.filter((tag) => tag !== button.dataset.tag);
          renderModalTags();
          tagInput.focus();
        } else if (action === 'expand-tags') {
          const card = button.closest('.link-card');
          const link = state.links.find((item) => Number(item.id) === id);
          const wrap = button.parentElement;
          for (const name of (link?.tags || []).slice(3)) {
            const tag = actionButton(`#${name}`, 'tag-filter', 'rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300', `Filter by ${name}`);
            tag.dataset.tag = name;
            wrap.insertBefore(tag, button);
          }
          button.remove();
          if (gsap && !reduceMotion) gsap.fromTo(card, { scale: 0.99 }, { scale: 1, duration: 0.18, ease: 'power2.out' });
        } else if (action === 'favorite') {
          const link = state.links.find((item) => Number(item.id) === id);
          if (!link) return;
          if (gsap && !reduceMotion) gsap.fromTo(button, { scale: 1.35 }, { scale: 1, duration: 0.28, ease: 'back.out(2.5)' });
          await api('../api/links.php', { method: 'PATCH', body: JSON.stringify({ id, is_favorite: !link.is_favorite }) });
          await Promise.all([loadLinks(), loadStats()]);
        } else if (action === 'check-link') {
          const link = state.links.find((item) => Number(item.id) === id);
          if (!link) return;
          button.disabled = true;
          button.textContent = 'Checking…';
          try {
            const result = await api('../api/links.php', { method: 'PATCH', body: JSON.stringify({ id, check_availability: true }) });
            link.broken = Boolean(result.broken);
            renderLinks();
            toast(link.broken ? 'Link may be unavailable.' : 'Link is reachable.');
          } catch (error) {
            button.disabled = false;
            button.textContent = 'Check';
            throw error;
          }
        } else if (action === 'edit') {
          const link = state.links.find((item) => Number(item.id) === id);
          if (link) openModal(link, button);
        } else if (action === 'delete') {
          const link = state.links.find((item) => Number(item.id) === id);
          if (!(await confirmAction(`This action cannot be undone. This will permanently delete “${link?.title || 'this link'}” from your saved links.`))) return;
          const card = button.closest('.link-card');
          const remove = async () => {
            try {
              await api(`../api/links.php?id=${id}`, { method: 'DELETE', body: JSON.stringify({ id }) });
              state.links = state.links.filter((link) => Number(link.id) !== id);
              renderLinks();
              await Promise.all([loadCategories(), loadStats()]);
              toast('Link deleted.');
            } catch (error) {
              await loadLinks();
              toast(error.message, true);
            }
          };
          if (gsap && !reduceMotion) gsap.to(card, { opacity: 0, y: -8, scale: 0.98, duration: 0.18, ease: 'power2.in', onComplete: remove });
          else await remove();
        } else if (action === 'category-edit') {
          const category = state.categories.find((item) => Number(item.id) === id);
          const name = prompt('Rename collection', category?.name || '');
          if (name !== null && name.trim()) {
            await api('../api/categories.php', { method: 'PATCH', body: JSON.stringify({ id, name: name.trim() }) });
            await Promise.all([loadCategories(), loadLinks()]);
          }
        } else if (action === 'category-delete') {
          const category = state.categories.find((item) => Number(item.id) === id);
          if (!(await confirmAction(`This action cannot be undone. “${category?.name || 'This collection'}” will be deleted and its links will become uncategorized.`))) return;
          await api(`../api/categories.php?id=${id}`, { method: 'DELETE', body: JSON.stringify({ id }) });
          if (state.category === String(id)) state.category = '';
          await Promise.all([loadCategories(), loadLinks()]);
        } else if (action === 'category-share') {
          const category = state.categories.find((item) => Number(item.id) === id);
          const result = await api('../api/categories.php', { method: 'PATCH', body: JSON.stringify({ id, is_public: true }) });
          await loadCategories();
          if (result.share_token) await copyShareLink(result.share_token);
        } else if (action === 'category-copy') {
          const category = state.categories.find((item) => Number(item.id) === id);
          if (category?.share_token) await copyShareLink(category.share_token);
        } else if (action === 'category-unshare') {
          const category = state.categories.find((item) => Number(item.id) === id);
          if (!confirm(`Stop sharing “${category?.name || 'this collection'}”? Its current public link will stop working.`)) return;
          await api('../api/categories.php', { method: 'PATCH', body: JSON.stringify({ id, is_public: false }) });
          await loadCategories();
          toast('Collection is no longer public.');
        }
      } catch (error) {
        toast(error.message, true);
      }
    });

    document.querySelectorAll('[data-category-add]').forEach((button) => button.addEventListener('click', async () => {
      const name = prompt('Name your collection');
      if (!name?.trim()) return;
      try {
        await api('../api/categories.php', { method: 'POST', body: JSON.stringify({ name: name.trim() }) });
        await loadCategories();
      } catch (error) { toast(error.message, true); }
    }));

    async function copyShareLink(token) {
      const shareUrl = new URL('shared.php', location.href);
      shareUrl.searchParams.set('token', token);
      if (navigator.clipboard?.writeText) {
        try {
          await navigator.clipboard.writeText(shareUrl.href);
          toast('Public collection link copied.');
        } catch (error) {
          window.prompt('Copy this public collection link:', shareUrl.href);
        }
      } else window.prompt('Copy this public collection link:', shareUrl.href);
    }

    updateViewMode();
    Promise.all([loadCategories(), loadLinks(), loadStats()]).catch((error) => toast(error.message, true));

    const bookmarkletParams = new URLSearchParams(location.search);
    if (bookmarkletParams.get('bookmarklet') === '1') {
      const url = bookmarkletParams.get('url') || '';
      try {
        const parsed = new URL(url);
        if (!['http:', 'https:'].includes(parsed.protocol)) throw new Error('Only http and https links can be saved.');
        openModal();
        form.elements.url.value = parsed.href;
        form.elements.title.value = (bookmarkletParams.get('title') || '').slice(0, 255);
      } catch (error) {
        toast(error.message || 'The bookmarklet URL is invalid.', true);
      } finally {
        history.replaceState(null, '', location.pathname);
      }
    }
  }
