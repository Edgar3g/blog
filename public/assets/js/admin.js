'use strict';

document.addEventListener('DOMContentLoaded', () => {
  initAdminSidebar();
  initUserMenu();
  initDismissibleFlashes();
  initConfirmActions();
  initAutoSlug();
  initImagePreview({
    file: '[data-cover-input]',
    frame: '[data-cover-preview-frame]',
    img: '[data-cover-preview-img]',
    empty: '[data-cover-preview-empty]',
    url: '[data-cover-url-input]',
    remove: '[data-cover-remove]',
  });
  initImagePreview({
    file: '[data-avatar-input]',
    frame: '[data-avatar-preview-frame]',
    img: '[data-avatar-preview-img]',
    empty: '[data-avatar-preview-empty]',
    url: '[data-avatar-url-input]',
    remove: '[data-avatar-remove]',
  });
  initTaxonomyEditForm();
  initPermissionMatrix();
});

function initAdminSidebar() {
  const sidebar = document.getElementById('admin-sidebar');
  const toggle = document.querySelector('[data-sidebar-toggle]');
  const backdrop = document.querySelector('[data-sidebar-backdrop]');
  const closeButton = document.querySelector('[data-sidebar-close]');

  if (!sidebar || !(toggle instanceof HTMLButtonElement)) {
    return;
  }

  const setOpen = (open) => {
    sidebar.classList.toggle('is-open', open);
    if (backdrop instanceof HTMLElement) {
      backdrop.hidden = !open;
    }
    toggle.setAttribute('aria-expanded', String(open));

    if (open) {
      const target = closeButton instanceof HTMLElement
        ? closeButton
        : sidebar.querySelector('a, button');
      if (target instanceof HTMLElement) {
        target.focus();
      }
    }
  };

  toggle.addEventListener('click', () => {
    const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
    setOpen(!isExpanded);
  });

  if (closeButton instanceof HTMLButtonElement) {
    closeButton.addEventListener('click', () => {
      setOpen(false);
      toggle.focus();
    });
  }

  if (backdrop instanceof HTMLElement) {
    backdrop.addEventListener('click', () => {
      setOpen(false);
      toggle.focus();
    });
  }

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
      setOpen(false);
      toggle.focus();
    }
  });

  const desktopQuery = window.matchMedia('(min-width: 1024px)');
  const handleBreakpoint = (event) => {
    if (event.matches && sidebar.classList.contains('is-open')) {
      setOpen(false);
    }
  };

  if (typeof desktopQuery.addEventListener === 'function') {
    desktopQuery.addEventListener('change', handleBreakpoint);
  }
}

function initUserMenu() {
  const container = document.querySelector('[data-user-menu]');
  const toggle = document.querySelector('[data-user-menu-toggle]');

  if (!container || !(toggle instanceof HTMLButtonElement)) {
    return;
  }

  const controlsId = toggle.getAttribute('aria-controls');
  if (!controlsId) {
    return;
  }

  const panel = document.getElementById(controlsId);
  if (!panel) {
    return;
  }

  const setOpen = (open) => {
    panel.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
  };

  toggle.addEventListener('click', (event) => {
    event.stopPropagation();
    const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
    setOpen(!isExpanded);
  });

  document.addEventListener('click', (event) => {
    if (!panel.hidden && event.target instanceof Node && !container.contains(event.target)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !panel.hidden) {
      setOpen(false);
      toggle.focus();
    }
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

function initConfirmActions() {
  document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && event.target.dataset.confirm) {
      if (!window.confirm(event.target.dataset.confirm)) {
        event.preventDefault();
      }
    }
  });

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
      return;
    }

    const trigger = event.target.closest('[data-confirm]:not(form)');
    if (trigger instanceof HTMLElement && trigger.dataset.confirm) {
      if (!window.confirm(trigger.dataset.confirm)) {
        event.preventDefault();
      }
    }
  });
}

function toSlug(value) {
  return value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

function initAutoSlug() {
  const sourceInput = document.querySelector('[data-slug-source]');
  const targetInput = document.querySelector('[data-slug-target]');

  if (!(sourceInput instanceof HTMLInputElement) || !(targetInput instanceof HTMLInputElement)) {
    return;
  }

  targetInput.addEventListener('input', () => {
    const manual = targetInput.value.trim() !== '';
    targetInput.dataset.slugEdited = String(manual);
  });

  sourceInput.addEventListener('input', () => {
    if (targetInput.readOnly || targetInput.disabled) {
      return;
    }
    if (targetInput.dataset.slugEdited === 'true') {
      return;
    }
    targetInput.value = toSlug(sourceInput.value);
  });
}

function initImagePreview(selectors) {
  const fileInput = document.querySelector(selectors.file);
  let previewImg = document.querySelector(selectors.img);
  const emptyEl = document.querySelector(selectors.empty);
  const frameEl = (selectors.frame ? document.querySelector(selectors.frame) : null)
    || (previewImg instanceof HTMLImageElement ? previewImg.parentElement : null)
    || (emptyEl instanceof HTMLElement ? emptyEl.parentElement : null);
  const urlInput = document.querySelector(selectors.url);
  const removeCheckbox = document.querySelector(selectors.remove);

  if (!(frameEl instanceof HTMLElement) && !(previewImg instanceof HTMLImageElement)) {
    return;
  }

  let activeObjectUrl = null;
  const initialUrl = urlInput instanceof HTMLInputElement ? urlInput.value.trim() : '';

  const revokeObjectUrl = () => {
    if (activeObjectUrl !== null) {
      URL.revokeObjectURL(activeObjectUrl);
      activeObjectUrl = null;
    }
  };

  const showPreview = (src) => {
    if (!(previewImg instanceof HTMLImageElement) && frameEl instanceof HTMLElement) {
      previewImg = document.createElement('img');
      if (frameEl.dataset.previewId) {
        previewImg.id = frameEl.dataset.previewId;
      }
      if (frameEl.dataset.previewClass) {
        previewImg.className = frameEl.dataset.previewClass;
      }
      const attrMatch = typeof selectors.img === 'string'
        ? selectors.img.match(/^\[([a-z0-9-]+)\]$/)
        : null;
      if (attrMatch) {
        previewImg.setAttribute(attrMatch[1], '');
      }
      previewImg.alt = frameEl.dataset.previewAlt || '';
      frameEl.prepend(previewImg);
    }
    if (previewImg instanceof HTMLImageElement) {
      previewImg.src = src;
      previewImg.hidden = false;
    }
    if (emptyEl instanceof HTMLElement) {
      emptyEl.hidden = true;
    }
  };

  const clearPreview = () => {
    if (previewImg instanceof HTMLImageElement) {
      previewImg.remove();
      previewImg = null;
    }
    if (emptyEl instanceof HTMLElement) {
      emptyEl.hidden = false;
    }
  };

  const isSafePreviewUrl = (value) => {
    if (value === '') {
      return false;
    }
    if (value.startsWith('/') && !value.startsWith('//') && !value.includes('\\') && !value.includes('..')) {
      return true;
    }
    try {
      const parsed = new URL(value);
      return parsed.protocol === 'http:' || parsed.protocol === 'https:';
    } catch {
      return false;
    }
  };

  if (fileInput instanceof HTMLInputElement) {
    fileInput.addEventListener('change', () => {
      revokeObjectUrl();
      const file = fileInput.files && fileInput.files[0];

      if (file && file.type.startsWith('image/') && file.type !== 'image/svg+xml') {
        activeObjectUrl = URL.createObjectURL(file);
        showPreview(activeObjectUrl);
        if (removeCheckbox instanceof HTMLInputElement) {
          removeCheckbox.checked = false;
        }
        return;
      }

      const fallbackUrl = urlInput instanceof HTMLInputElement ? urlInput.value.trim() : initialUrl;
      if (isSafePreviewUrl(fallbackUrl) && !(removeCheckbox instanceof HTMLInputElement && removeCheckbox.checked)) {
        showPreview(fallbackUrl);
      } else {
        clearPreview();
      }
    });
  }

  if (urlInput instanceof HTMLInputElement) {
    urlInput.addEventListener('input', () => {
      if (fileInput instanceof HTMLInputElement && fileInput.files && fileInput.files.length > 0) {
        return;
      }
      if (removeCheckbox instanceof HTMLInputElement && removeCheckbox.checked) {
        return;
      }

      const candidate = urlInput.value.trim();
      if (isSafePreviewUrl(candidate)) {
        showPreview(candidate);
      } else {
        clearPreview();
      }
    });
  }

  if (removeCheckbox instanceof HTMLInputElement) {
    removeCheckbox.addEventListener('change', () => {
      if (removeCheckbox.checked) {
        if (fileInput instanceof HTMLInputElement) {
          fileInput.value = '';
        }
        revokeObjectUrl();
        clearPreview();
        return;
      }

      const candidate = urlInput instanceof HTMLInputElement ? urlInput.value.trim() : initialUrl;
      if (isSafePreviewUrl(candidate)) {
        showPreview(candidate);
      }
    });
  }

  window.addEventListener('pagehide', revokeObjectUrl);
}

function initTaxonomyEditForm() {
  const form = document.querySelector('[data-taxonomy-form]');
  if (!(form instanceof HTMLFormElement)) {
    return;
  }

  const heading = document.querySelector('[data-taxonomy-heading]');
  const submitBtn = form.querySelector('[data-taxonomy-submit]');
  const cancelBtn = form.querySelector('[data-taxonomy-cancel]');
  const nameInput = form.querySelector('input[name="name"]');
  const slugInput = form.querySelector('input[name="slug"]');
  const descInput = form.querySelector('textarea[name="description"]');

  const clearErrors = () => {
    form.querySelectorAll('.field-error').forEach((el) => el.remove());
    [nameInput, slugInput].forEach((input) => {
      if (input instanceof HTMLInputElement) {
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
      }
    });
  };

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
      return;
    }

    const editTrigger = event.target.closest('[data-taxonomy-edit]');
    if (!(editTrigger instanceof HTMLElement)) {
      return;
    }

    event.preventDefault();
    clearErrors();
    const action = editTrigger.dataset.action || '';
    if (action !== '') {
      form.action = action;
    }

    if (nameInput instanceof HTMLInputElement) {
      nameInput.value = editTrigger.dataset.name || '';
      nameInput.focus();
    }
    if (slugInput instanceof HTMLInputElement) {
      slugInput.value = editTrigger.dataset.slug || '';
      slugInput.dataset.slugEdited = 'true';
    }
    if (descInput instanceof HTMLTextAreaElement) {
      descInput.value = editTrigger.dataset.description || '';
    }
    if (heading instanceof HTMLElement && form.dataset.editHeading) {
      heading.textContent = form.dataset.editHeading;
    }
    if (submitBtn instanceof HTMLElement && form.dataset.editSubmit) {
      submitBtn.textContent = form.dataset.editSubmit;
    }
    if (cancelBtn instanceof HTMLElement) {
      cancelBtn.hidden = false;
    }
  });

  if (cancelBtn instanceof HTMLElement) {
    cancelBtn.addEventListener('click', (event) => {
      event.preventDefault();
      clearErrors();
      if (form.dataset.createAction) {
        form.action = form.dataset.createAction;
      }
      if (nameInput instanceof HTMLInputElement) {
        nameInput.value = '';
      }
      if (slugInput instanceof HTMLInputElement) {
        slugInput.value = '';
        slugInput.dataset.slugEdited = 'false';
      }
      if (descInput instanceof HTMLTextAreaElement) {
        descInput.value = '';
      }
      if (heading instanceof HTMLElement && form.dataset.createHeading) {
        heading.textContent = form.dataset.createHeading;
      }
      if (submitBtn instanceof HTMLElement && form.dataset.createSubmit) {
        submitBtn.textContent = form.dataset.createSubmit;
      }
      cancelBtn.hidden = true;
    });
  }
}

function initPermissionMatrix() {
  const matrix = document.querySelector('[data-permission-matrix]');
  if (!(matrix instanceof HTMLElement)) {
    return;
  }

  const groupToggles = Array.from(matrix.querySelectorAll('[data-perm-group-toggle]'));
  const permItems = Array.from(matrix.querySelectorAll('[data-perm-item]'));

  const syncGroupToggle = (groupKey) => {
    const toggle = matrix.querySelector(`[data-perm-group-toggle="${groupKey}"]`);
    if (!(toggle instanceof HTMLInputElement)) {
      return;
    }

    const items = permItems.filter(
      (item) => item instanceof HTMLInputElement && item.dataset.permItem === groupKey
    );
    if (items.length === 0) {
      toggle.checked = false;
      toggle.indeterminate = false;
      return;
    }

    const checkedCount = items.filter((item) => item.checked).length;
    toggle.checked = checkedCount === items.length;
    toggle.indeterminate = checkedCount > 0 && checkedCount < items.length;
  };

  const syncAllGroupToggles = () => {
    groupToggles.forEach((toggle) => {
      if (toggle instanceof HTMLInputElement && toggle.dataset.permGroupToggle) {
        syncGroupToggle(toggle.dataset.permGroupToggle);
      }
    });
  };

  groupToggles.forEach((toggle) => {
    if (!(toggle instanceof HTMLInputElement)) {
      return;
    }
    toggle.addEventListener('change', () => {
      const groupKey = toggle.dataset.permGroupToggle || '';
      permItems.forEach((item) => {
        if (item instanceof HTMLInputElement && !item.disabled && item.dataset.permItem === groupKey) {
          item.checked = toggle.checked;
        }
      });
      toggle.indeterminate = false;
    });
  });

  permItems.forEach((item) => {
    if (!(item instanceof HTMLInputElement)) {
      return;
    }
    item.addEventListener('change', () => {
      if (item.dataset.permItem) {
        syncGroupToggle(item.dataset.permItem);
      }
    });
  });

  document.querySelectorAll('[data-perm-select-all]').forEach((button) => {
    if (!(button instanceof HTMLButtonElement)) {
      return;
    }
    button.addEventListener('click', () => {
      const checked = button.dataset.permSelectAll === 'true';
      permItems.forEach((item) => {
        if (item instanceof HTMLInputElement && !item.disabled) {
          item.checked = checked;
        }
      });
      syncAllGroupToggles();
    });
  });

  syncAllGroupToggles();
}
