import { gsap as importedGsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const toastNode = document.getElementById('toast');
  const confirmDialogNode = document.querySelector('[data-confirm-dialog]');
  export const gsap = importedGsap;
  export const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let toastTimer;

  gsap.registerPlugin(ScrollTrigger);

  export function toast(message, error = false) {
    if (!toastNode) return;
    toastNode.textContent = message;
    toastNode.className = `fixed bottom-4 right-4 z-[80] max-w-sm rounded-lg px-4 py-3 text-white shadow-lg ${error ? 'bg-rose-700' : 'bg-slate-900'}`;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastNode.classList.add('hidden'), 3200);
  }

  export function confirmAction(description) {
    if (!confirmDialogNode) throw new Error('The confirmation dialog is unavailable.');
    if (confirmDialogNode.open) return Promise.resolve(false);
    confirmDialogNode.querySelector('[data-confirm-description]').textContent = description;
    return new Promise((resolve) => {
      confirmDialogNode.addEventListener('close', () => {
        resolve(confirmDialogNode.returnValue === 'confirm');
      }, { once: true });
      confirmDialogNode.showModal();
    });
  }

  export async function api(url, options = {}) {
    const headers = new Headers(options.headers || {});
    if (options.body && !(options.body instanceof FormData)) headers.set('Content-Type', 'application/json');
    if (options.method && options.method !== 'GET') headers.set('X-CSRF-Token', csrf);
    const response = await fetch(url, { credentials: 'same-origin', ...options, headers });
    const type = response.headers.get('content-type') || '';
    const body = type.includes('application/json') ? await response.json() : {};
    if (!response.ok) throw new Error(body.error || `Request failed (${response.status}).`);
    return body;
  }

  export function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  }

  export function actionButton(label, action, className = '', ariaLabel = label) {
    const button = element('button', label, `rounded-md px-2 py-1 text-sm transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:bg-slate-800 ${className}`);
    button.type = 'button';
    button.dataset.action = action;
    button.setAttribute('aria-label', ariaLabel);
    return button;
  }

  export function globeIcon() {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.6');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('h-4', 'w-4');
    const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
    circle.setAttribute('cx', '12');
    circle.setAttribute('cy', '12');
    circle.setAttribute('r', '9');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', 'M3 12h18M12 3a15 15 0 0 1 0 18m0-18a15 15 0 0 0 0 18');
    svg.append(circle, path);
    return svg;
  }

  function setTheme(dark) {
    document.documentElement.classList.toggle('dark', dark);
    try {
      localStorage.setItem('linkkeeper_theme', dark ? 'dark' : 'light');
    } catch (error) {
      toast('Theme preference could not be saved in this browser.', true);
    }
    document.querySelectorAll('[data-theme-icon]').forEach((icon) => {
      icon.textContent = dark ? '☼' : '◐';
    });
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
      button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    });
  }


export function initCommon() {
  const storedTheme = (() => {
    try { return localStorage.getItem('linkkeeper_theme'); }
    catch (error) { return null; }
  })();
  setTheme(storedTheme ? storedTheme === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches);
  document.querySelectorAll('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
    setTheme(!document.documentElement.classList.contains('dark'));
  }));

  document.querySelectorAll('[data-logout]').forEach((button) => button.addEventListener('click', async () => {
    try {
      const result = await api('../api/auth.php', { method: 'POST', body: JSON.stringify({ action: 'logout' }) });
      location.href = result.redirect;
    } catch (error) {
      toast(error.message, true);
    }
  }));

  document.querySelectorAll('[data-password-toggle]').forEach((button) => button.addEventListener('click', () => {
    const input = button.parentElement.querySelector('input');
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    button.textContent = reveal ? 'Hide' : 'Show';
    button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
    button.setAttribute('aria-pressed', String(reveal));
  }));

  const accountDeleteForm = document.querySelector('[data-confirm-delete-account]');
  if (accountDeleteForm) {
    let confirming = false;
    let approved = false;
    accountDeleteForm.addEventListener('submit', async (event) => {
      if (approved) {
        approved = false;
        return;
      }
      event.preventDefault();
      if (confirming) return;
      confirming = true;
      try {
        const submitter = event.submitter;
        const confirmed = await confirmAction('This action cannot be undone. This will permanently delete your account and remove your data from our servers.');
        if (confirmed) {
          approved = true;
          if (submitter) accountDeleteForm.requestSubmit(submitter);
          else accountDeleteForm.requestSubmit();
          approved = false;
        }
      } catch (error) {
        toast(error.message, true);
      } finally {
        confirming = false;
      }
    });
  }
  confirmDialogNode?.addEventListener('click', (event) => {
    if (event.target === confirmDialogNode) confirmDialogNode.close('cancel');
  });

  document.querySelector('[data-copy-bookmarklet]')?.addEventListener('click', async () => {
    const field = document.querySelector('[data-bookmarklet-value]');
    try {
      await navigator.clipboard.writeText(field.value);
      toast('Bookmarklet copied. Add it as a browser bookmark.');
    } catch (error) {
      toast('Clipboard access is unavailable. Select and copy the bookmarklet text manually.', true);
      field.focus();
      field.select();
    }
  });

  document.querySelectorAll('[data-auth-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const message = form.querySelector('[data-form-message]');
      const submit = form.querySelector('button[type="submit"],button:not([type])');
      const payload = Object.fromEntries(new FormData(form).entries());
      payload.action = form.dataset.authForm;
      if (message) {
        message.textContent = '';
        message.className = 'min-h-5 rounded-lg text-sm';
      }
      if (submit) submit.disabled = true;
      try {
        const result = await api('../api/auth.php', { method: 'POST', body: JSON.stringify(payload) });
        if (message) {
          message.className = 'min-h-5 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400';
          message.textContent = result.message || 'Success.';
        }
        if (result.redirect) location.href = result.redirect;
      } catch (error) {
        if (message) {
          message.className = 'min-h-5 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-400';
          message.textContent = error.message;
          if (gsap && !reduceMotion) gsap.fromTo(form.closest('[data-auth-card]'), { x: -6 }, { x: 0, duration: 0.32, ease: 'power2.out', keyframes: [{ x: -6 }, { x: 6 }, { x: -4 }, { x: 4 }, { x: 0 }] });
        }
      } finally {
        if (submit) submit.disabled = false;
      }
    });
  });

  const importForm = document.querySelector('[data-import-form]');
  if (importForm) {
    const fileInput = importForm.elements.bookmarks;
    ['dragenter', 'dragover'].forEach((eventName) => importForm.addEventListener(eventName, (event) => {
      event.preventDefault();
      importForm.classList.add('border-indigo-500', 'bg-indigo-50', 'dark:bg-indigo-950/30');
    }));
    ['dragleave', 'drop'].forEach((eventName) => importForm.addEventListener(eventName, (event) => {
      event.preventDefault();
      importForm.classList.remove('border-indigo-500', 'bg-indigo-50', 'dark:bg-indigo-950/30');
    }));
    importForm.addEventListener('drop', (event) => {
      const file = event.dataTransfer?.files?.[0];
      if (!file) return;
      if (!/\.(json|html?)$/i.test(file.name)) {
        importForm.querySelector('[data-import-message]').textContent = 'Choose a JSON or HTML bookmark file.';
        importForm.querySelector('[data-import-message]').className = 'text-sm text-rose-600 dark:text-rose-400';
        return;
      }
      const transfer = new DataTransfer();
      transfer.items.add(file);
      fileInput.files = transfer.files;
    });
    importForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const message = importForm.querySelector('[data-import-message]');
      try {
        const result = await api('../api/import_export.php', { method: 'POST', body: new FormData(importForm) });
        message.textContent = `Imported ${result.imported} bookmark(s); skipped ${result.skipped} invalid item(s) and ${result.duplicates} duplicate(s).`;
        message.className = 'text-sm text-emerald-600 dark:text-emerald-400';
        importForm.reset();
      } catch (error) {
        message.textContent = error.message;
        message.className = 'text-sm text-rose-600 dark:text-rose-400';
      }
    });
  }


}
