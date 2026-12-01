'use strict';

document.addEventListener('DOMContentLoaded', () => {
  initMobileNav();
  initLoadMore();
  initCopyLink();
  initDismissibleFlashes();
});

function initMobileNav() {
  const toggle = document.querySelector('[data-nav-toggle]');
  if (!(toggle instanceof HTMLButtonElement)) {
    return;
  }

  const controlsId = toggle.getAttribute('aria-controls');
  if (!controlsId) {
    return;
  }

  const drawer = document.getElementById(controlsId);
  if (!drawer) {
    return;
  }

  const setOpen = (open) => {
    drawer.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
  };

  toggle.addEventListener('click', () => {
    const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
    setOpen(!isExpanded);
    if (!isExpanded) {
      const firstFocusable = drawer.querySelector('a, button');
      if (firstFocusable instanceof HTMLElement) {
        firstFocusable.focus();
      }
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !drawer.hidden) {
      setOpen(false);
      toggle.focus();
    }
  });

  const desktopQuery = window.matchMedia('(min-width: 768px)');
  const handleBreakpoint = (event) => {
    if (event.matches && !drawer.hidden) {
      setOpen(false);
    }
  };

  if (typeof desktopQuery.addEventListener === 'function') {
    desktopQuery.addEventListener('change', handleBreakpoint);
  }
}

function initLoadMore() {
  const grid = document.getElementById('post-grid');
  const wrap = document.getElementById('load-more-wrap');
  const button = document.querySelector('[data-load-more]');

  if (!grid || !wrap || !(button instanceof HTMLAnchorElement)) {
    return;
  }

  button.addEventListener('click', async (event) => {
    event.preventDefault();

    if (button.dataset.loading === 'true') {
      return;
    }

    const labelSpan = button.querySelector('[data-load-more-label]');
    const originalLabel = labelSpan ? labelSpan.textContent : '';
    const loadingLabel = button.dataset.loadingLabel || originalLabel;

    button.dataset.loading = 'true';
    button.setAttribute('aria-busy', 'true');
    if (labelSpan && loadingLabel) {
      labelSpan.textContent = loadingLabel;
    }

    try {
      const url = new URL(button.href, window.location.origin);
      url.searchParams.set('format', 'json');

      const response = await fetch(url.toString(), {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }

      const data = await response.json();
      if (typeof data.html === 'string' && data.html.trim() !== '') {
        const template = document.createElement('template');
        template.innerHTML = data.html;
        grid.appendChild(template.content);
      }

      if (data.hasMore && typeof data.nextUrl === 'string' && data.nextUrl !== '') {
        button.href = data.nextUrl;
        if (data.nextPage !== undefined) {
          button.dataset.nextPage = String(data.nextPage);
        }
      } else {
        wrap.remove();
      }
    } catch {
      window.location.assign(button.href);
      return;
    } finally {
      button.dataset.loading = 'false';
      button.removeAttribute('aria-busy');
      if (labelSpan && originalLabel) {
        labelSpan.textContent = originalLabel;
      }
    }
  });
}

function initCopyLink() {
  const buttons = document.querySelectorAll('[data-copy-link]');
  buttons.forEach((button) => {
    if (!(button instanceof HTMLButtonElement)) {
      return;
    }

    button.addEventListener('click', async () => {
      const urlToCopy = button.dataset.copyUrl || window.location.href;
      const copiedLabel = button.dataset.copiedLabel || 'Copied';
      const originalLabel = button.dataset.originalLabel || button.textContent || '';
      button.dataset.originalLabel = originalLabel;

      let copied = false;
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
          await navigator.clipboard.writeText(urlToCopy);
          copied = true;
        } catch {
          copied = false;
        }
      }

      if (!copied) {
        const tempInput = document.createElement('input');
        tempInput.value = urlToCopy;
        tempInput.setAttribute('readonly', '');
        tempInput.style.position = 'fixed';
        tempInput.style.opacity = '0';
        document.body.appendChild(tempInput);
        tempInput.select();
        copied = document.execCommand('copy');
        tempInput.remove();
      }

      if (copied) {
        button.textContent = copiedLabel;
        const statusRegion = button.parentElement?.querySelector('[data-copy-status]');
        if (statusRegion) {
          statusRegion.textContent = copiedLabel;
        }

        window.setTimeout(() => {
          button.textContent = originalLabel;
          if (statusRegion) {
            statusRegion.textContent = '';
          }
        }, 2000);
      }
    });
  });
}

function initDismissibleFlashes() {
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
      return;
    }

    const button = event.target.closest('[data-flash-dismiss]');
    if (!(button instanceof HTMLButtonElement)) {
      return;
    }

    const flash = button.closest('.flash');
    if (!flash) {
      return;
    }

    const stack = flash.parentElement;
    flash.remove();

    if (stack && stack.classList.contains('flash-stack') && stack.querySelector('.flash') === null) {
      stack.remove();
    }
  });
}
