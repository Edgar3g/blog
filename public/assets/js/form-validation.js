'use strict';

document.addEventListener('DOMContentLoaded', () => {
  initFormValidation();
});

function initFormValidation() {
  const forms = document.querySelectorAll('form');

  forms.forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
      return;
    }

    if (form.method.toLowerCase() === 'get' || !form.querySelector('.form-field')) {
      return;
    }

    form.noValidate = true;

    const controls = Array.from(form.elements).filter(isValidatableControl);

    controls.forEach((control) => {
      control.addEventListener('blur', () => {
        if (control.value !== '' || control.getAttribute('aria-invalid') === 'true') {
          validateControl(form, control);
        }
      });

      control.addEventListener('input', () => {
        if (control.getAttribute('aria-invalid') === 'true') {
          validateControl(form, control);
        }

        if (control.name) {
          const dependents = form.querySelectorAll(`[data-match="${CSS.escape(control.name)}"]`);
          dependents.forEach((dependent) => {
            if (isValidatableControl(dependent) && dependent.value !== '') {
              validateControl(form, dependent);
            }
          });
        }
      });
    });

    form.addEventListener('submit', (event) => {
      let firstInvalid = null;

      controls.forEach((control) => {
        const valid = validateControl(form, control);
        if (!valid && !firstInvalid) {
          firstInvalid = control;
        }
      });

      if (firstInvalid) {
        event.preventDefault();
        event.stopImmediatePropagation();
        firstInvalid.focus();
      }
    });
  });
}

function isValidatableControl(element) {
  if (
    !(element instanceof HTMLInputElement) &&
    !(element instanceof HTMLTextAreaElement) &&
    !(element instanceof HTMLSelectElement)
  ) {
    return false;
  }

  if (element.disabled || element.type === 'hidden' || element.type === 'submit' || element.type === 'button') {
    return false;
  }

  return element.closest('.form-field') !== null;
}

function validateControl(form, control) {
  syncMatchValidity(form, control);

  const isValid = control.checkValidity();
  const field = control.closest('.form-field');
  if (!field) {
    return isValid;
  }

  let errorEl = field.querySelector('.field-error[data-js-error="true"]') || field.querySelector('.field-error');

  if (isValid) {
    control.removeAttribute('aria-invalid');
    if (errorEl) {
      if (errorEl.id) {
        removeDescribedBy(control, errorEl.id);
      }
      errorEl.remove();
    }
    return true;
  }

  control.setAttribute('aria-invalid', 'true');

  if (!errorEl) {
    errorEl = document.createElement('p');
    errorEl.className = 'field-error';
    errorEl.dataset.jsError = 'true';
    errorEl.setAttribute('role', 'alert');
    field.appendChild(errorEl);
  }

  if (!errorEl.id && control.id) {
    errorEl.id = `${control.id}-error`;
  }

  if (errorEl.id) {
    addDescribedBy(control, errorEl.id);
  }

  errorEl.textContent = control.validationMessage;
  return false;
}

function syncMatchValidity(form, control) {
  const matchTargetName = control.dataset.match;
  if (!matchTargetName) {
    return;
  }

  const target = form.elements.namedItem(matchTargetName);
  if (!(target instanceof HTMLInputElement)) {
    return;
  }

  if (control.value !== '' && control.value !== target.value) {
    control.setCustomValidity(control.dataset.matchMessage || 'Values do not match.');
  } else {
    control.setCustomValidity('');
  }
}

function addDescribedBy(control, id) {
  const current = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
  if (!current.includes(id)) {
    current.push(id);
    control.setAttribute('aria-describedby', current.join(' '));
  }
}

function removeDescribedBy(control, id) {
  const current = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter((token) => token && token !== id);
  if (current.length > 0) {
    control.setAttribute('aria-describedby', current.join(' '));
  } else {
    control.removeAttribute('aria-describedby');
  }
}
