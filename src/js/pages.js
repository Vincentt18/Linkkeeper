import { api, gsap, reduceMotion, toast } from './core.js';

  export function initLandingMotion() {
    const hero = document.querySelectorAll('[data-hero-item]');
    const preview = document.querySelector('[data-preview-card]');
    const features = document.querySelectorAll('[data-feature-grid] article');
    if (!gsap || reduceMotion) return;
    if (hero.length) {
      gsap.timeline({ defaults: { ease: 'power3.out' } })
        .fromTo(hero, { opacity: 0, y: 18 }, { opacity: 1, y: 0, duration: 0.48, stagger: 0.08 });
    }
    if (preview) {
      gsap.fromTo(preview, { opacity: 0, y: 24, rotateY: -5 }, { opacity: 1, y: 0, rotateY: 0, duration: 0.7, delay: 0.16, ease: 'power3.out' });
      gsap.to(preview, { y: -6, duration: 2.8, repeat: -1, yoyo: true, ease: 'sine.inOut' });
      preview.addEventListener('pointermove', (event) => {
        const bounds = preview.getBoundingClientRect();
        const x = (event.clientX - bounds.left) / bounds.width - 0.5;
        const y = (event.clientY - bounds.top) / bounds.height - 0.5;
        gsap.to(preview, { rotateX: -y * 3, rotateY: x * 4, duration: 0.3, ease: 'power2.out' });
      });
      preview.addEventListener('pointerleave', () => gsap.to(preview, { rotateX: 0, rotateY: 0, duration: 0.35, ease: 'power2.out' }));
    }
    if (features.length && window.ScrollTrigger) {
      gsap.fromTo(features, { opacity: 0, y: 20 }, {
        opacity: 1, y: 0, duration: 0.45, stagger: 0.08, ease: 'power2.out',
        scrollTrigger: { trigger: features[0].parentElement, start: 'top 85%' },
      });
    }
  }

  export function initAuthMotion() {
    const card = document.querySelector('[data-auth-card]');
    if (card && gsap && !reduceMotion) gsap.fromTo(card, { opacity: 0, y: 16, scale: 0.98 }, { opacity: 1, y: 0, scale: 1, duration: 0.45, ease: 'power2.out' });
  }

  export function initSettingsTabs() {
    const tabs = [...document.querySelectorAll('[data-settings-tab]')];
    if (!tabs.length) return;
    const panels = [...document.querySelectorAll('[data-settings-panel]')];
    function activate(name, focus = false) {
      tabs.forEach((tab) => {
        const selected = tab.dataset.settingsTab === name;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
        tab.classList.toggle('bg-indigo-50', selected);
        tab.classList.toggle('font-semibold', selected);
        tab.classList.toggle('text-indigo-700', selected);
        tab.classList.toggle('dark:bg-indigo-950', selected);
        tab.classList.toggle('dark:text-indigo-300', selected);
        if (selected && focus) tab.focus();
      });
      panels.forEach((panel) => {
        const selected = panel.dataset.settingsPanel === name;
        panel.classList.toggle('hidden', !selected);
        if (selected && gsap && !reduceMotion) gsap.fromTo(panel, { opacity: 0, x: 10 }, { opacity: 1, x: 0, duration: 0.24, ease: 'power2.out' });
      });
    }
    tabs.forEach((tab, index) => {
      tab.addEventListener('click', () => activate(tab.dataset.settingsTab));
      tab.addEventListener('keydown', (event) => {
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : tabs.length - 1)) % tabs.length;
        activate(tabs[next].dataset.settingsTab, true);
      });
    });
    activate(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true')?.dataset.settingsTab || tabs[0].dataset.settingsTab);
  }

  export function initAdminTable() {
    const filter = document.querySelector('[data-user-search]');
    const rows = [...document.querySelectorAll('[data-user-row]')];
    if (filter) filter.addEventListener('input', () => {
      const query = filter.value.trim().toLowerCase();
      let shown = 0;
      rows.forEach((row) => {
        const visible = row.dataset.searchText.includes(query);
        row.classList.toggle('hidden', !visible);
        if (visible) shown++;
      });
      document.querySelector('[data-users-empty]')?.classList.toggle('hidden', shown > 0);
    });
    const kpis = document.querySelectorAll('[data-admin-kpi]');
    if (kpis.length && gsap && !reduceMotion) gsap.fromTo(kpis, { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.35, stagger: 0.07, ease: 'power2.out' });
    const form = document.querySelector('[data-admin-delete-form]');
    if (form) {
      const dialog = document.querySelector('[data-admin-delete-modal]');
      let previousFocus = null;
      document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-delete-user]');
        if (trigger) {
          previousFocus = trigger;
          form.elements.user_id.value = trigger.dataset.userId;
          document.querySelector('[data-delete-user-name]').textContent = trigger.dataset.userName;
          dialog.classList.remove('hidden');
          dialog.classList.add('flex');
          dialog.setAttribute('aria-hidden', 'false');
          document.body.classList.add('overflow-hidden');
          dialog.querySelector('[data-delete-cancel]').focus();
          if (gsap && !reduceMotion) gsap.fromTo(dialog, { opacity: 0 }, { opacity: 1, duration: 0.18 });
          else dialog.style.opacity = '1';
        }
      });
      function closeDialog() {
        const finish = () => {
          dialog.classList.add('hidden');
          dialog.classList.remove('flex');
          dialog.setAttribute('aria-hidden', 'true');
          document.body.classList.remove('overflow-hidden');
          dialog.style.opacity = '';
          previousFocus?.focus();
        };
        if (gsap && !reduceMotion) gsap.to(dialog, { opacity: 0, duration: 0.14, onComplete: finish });
        else finish();
      }
      dialog.querySelector('[data-delete-cancel]').addEventListener('click', closeDialog);
      dialog.addEventListener('click', (event) => { if (event.target === dialog) closeDialog(); });
      dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const focusable = [...dialog.querySelectorAll('button:not([disabled]), input:not([disabled])')];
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
      document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !dialog.classList.contains('hidden')) closeDialog(); });
    }
  }

  export function initSharedCards() {
    const cards = document.querySelectorAll('[data-shared-card]');
    document.querySelectorAll('[data-shared-favicon]').forEach((image) => {
      image.addEventListener('error', () => {
        image.classList.add('hidden');
        image.nextElementSibling?.classList.remove('hidden');
      }, { once: true });
    });
    if (cards.length && gsap && !reduceMotion) gsap.fromTo(cards, { opacity: 0, y: 12, scale: 0.985 }, { opacity: 1, y: 0, scale: 1, duration: 0.28, stagger: 0.06, ease: 'power2.out', clearProps: 'transform' });
  }
