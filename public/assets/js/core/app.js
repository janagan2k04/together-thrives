document.addEventListener('click', (e) => {
  if (e.target.matches('[data-dismiss]')) {
    e.target.closest('.alert')?.remove();
  }

  const trigger = e.target.closest('[data-confirm]');
  if (trigger && !confirm(trigger.dataset.confirm)) {
    e.preventDefault();
  }

  const reload = e.target.closest('[data-keep-draft]');
  if (reload) {
    const typed = [...document.querySelectorAll('[data-draft]')].some((f) => f.value.trim() !== '');
    if (typed && !confirm('Discard your unsent message?')) {
      e.preventDefault();
    }
  }

  const reveal = e.target.closest('[data-reveal-contact]');
  if (reveal) {
    const value = reveal.parentElement.querySelector('.reveal-contact__value');
    if (value) {
      value.hidden = false;
      reveal.remove();
    }
  }

  const eye = e.target.closest('[data-toggle-password]');
  if (eye) {
    const input = eye.parentElement.querySelector('input');
    if (input) {
      const hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      eye.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
    }
  }

  const demo = e.target.closest('[data-demo-fill]');
  if (demo) {
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    if (email && password) {
      email.value = demo.dataset.demoEmail;
      password.value = demo.dataset.demoPassword;
      [email, password].forEach((f) => f.dispatchEvent(new Event('input', { bubbles: true })));
      email.form?.querySelector('button[type="submit"]')?.focus();
    }
  }
});

const fileSize = (bytes) => {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

document.addEventListener('change', (e) => {
  const input = e.target;
  if (!input.matches || !input.matches('input[type=file]')) return;

  const files = Array.from(input.files || []);

  if (input.hasAttribute('data-auto-submit')) {
    if (files.length) input.form?.submit();
    return;
  }

  const named = input.closest('.dropzone')?.querySelector('[data-file-name]');
  if (named) {
    named.textContent = files.map((f) => f.name).join(', ');
    named.hidden = files.length === 0;
  }

  const anchor = input.closest('label') || input;
  let receipt = anchor.nextElementSibling;
  if (!receipt || !receipt.classList.contains('file-chosen')) {
    receipt = document.createElement('ul');
    receipt.className = 'file-chosen';
    anchor.after(receipt);
  }

  receipt.innerHTML = '';
  receipt.hidden = files.length === 0;
  files.forEach((f) => {
    const li = document.createElement('li');
    li.innerHTML = '<span class="file-chosen__tick">&#10003;</span>';
    li.append(f.name + ' (' + fileSize(f.size) + ')');
    receipt.append(li);
  });
});

document.addEventListener('change', (e) => {
  const chosen = e.target.closest('[data-type-switch]');
  if (!chosen) return;

  document.querySelectorAll('[data-type-panel]').forEach((panel) => {
    panel.hidden = panel.dataset.typePanel !== chosen.value;
  });

  document.querySelectorAll('[data-type-switch]').forEach((radio) => {
    radio.closest('label')?.classList.toggle('is-active', radio === chosen);
  });
});

document.addEventListener('change', (e) => {
  const box = e.target;
  if (!box.matches || !box.matches('input[type=checkbox][id]')) return;

  document.querySelectorAll(`[data-required-when="${box.id}"]`).forEach((field) => {
    field.required = box.checked;
  });
});

function syncAddRow(button) {
  const body = button.previousElementSibling?.tBodies?.[0];
  if (!body) return null;
  button.disabled = body.rows.length >= Number(button.dataset.max || Infinity);
  return body;
}

document.addEventListener('click', (e) => {
  const button = e.target.closest('[data-add-row]');
  if (!button) return;
  const body = syncAddRow(button);
  const last = body?.rows[body.rows.length - 1];
  if (!last || button.disabled) return;

  const row = last.cloneNode(true);
  row.querySelectorAll('input').forEach((input) => { input.value = ''; });
  body.append(row);
  row.querySelector('input')?.focus();
  syncAddRow(button);
});

document.querySelectorAll('[data-add-row]').forEach(syncAddRow);

function checkDateRange(end) {
  const start = document.getElementById(end.dataset.dateAfter);
  if (!start) return;

  end.min = start.value || '';
  end.setCustomValidity(
    start.value && end.value && end.value < start.value
      ? 'The end date cannot be before the start date.'
      : ''
  );
}

document.addEventListener('input', (e) => {
  const field = e.target;
  if (!(field instanceof HTMLInputElement)) return;

  if (field.dataset.dateAfter) checkDateRange(field);
  document.querySelectorAll(`[data-date-after="${field.id}"]`).forEach(checkDateRange);
});

document.querySelectorAll('[data-date-after]').forEach(checkDateRange);

function checkTimeRange(end) {
  const start = document.getElementById(end.dataset.timeAfter);
  if (!start) return;

  end.setCustomValidity(
    start.value && end.value && end.value <= start.value
      ? 'The end time must be after the start time.'
      : ''
  );
}

document.addEventListener('input', (e) => {
  const field = e.target;
  if (!(field instanceof HTMLInputElement)) return;

  if (field.dataset.timeAfter) checkTimeRange(field);
  document.querySelectorAll(`[data-time-after="${field.id}"]`).forEach(checkTimeRange);
});

document.querySelectorAll('[data-time-after]').forEach(checkTimeRange);

document.addEventListener('input', (e) => {
  const area = e.target.closest('[data-count-for]');
  if (!area) return;

  const out = document.getElementById(area.dataset.countFor);
  if (out) out.textContent = `${area.value.length}/${area.maxLength}`;
});

document.addEventListener('click', (e) => {
  if (!e.target.closest('[data-sidebar-toggle]')) return;
  const collapsed = document.body.classList.toggle('is-nav-collapsed');
  const key = document.body.dataset.navKey || 'tt_nav';
  document.cookie = key + '=' + (collapsed ? 'collapsed' : 'open')
    + '; path=/; max-age=31536000; SameSite=Lax';
});

document.addEventListener('click', (e) => {
  if (!e.target.closest('[data-theme-toggle]')) return;
  const root = document.documentElement;
  const dark = root.getAttribute('data-theme') !== 'dark';
  if (dark) root.setAttribute('data-theme', 'dark'); else root.removeAttribute('data-theme');
  document.cookie = 'tt_theme=' + (dark ? 'dark' : 'light')
    + '; path=/; max-age=31536000; SameSite=Lax';
});

function fillDsDivisions(select) {
  const district = document.getElementById(select.dataset.dsFor);
  if (!district) return;
  const map = JSON.parse(select.dataset.dsMap || '{}');
  const names = map[district.value] || [];
  const keep = select.dataset.dsSelected || select.value;
  const placeholder = select.options[0];
  select.innerHTML = '';
  select.appendChild(placeholder);
  placeholder.textContent = names.length ? 'Select DS division' : 'Select a district first';
  names.forEach((name) => {
    const opt = document.createElement('option');
    opt.value = name;
    opt.textContent = name;
    if (name === keep) opt.selected = true;
    select.appendChild(opt);
  });
  if (!names.includes(keep)) placeholder.selected = true;
  select.disabled = names.length === 0;
  select.dataset.dsSelected = '';
}

document.querySelectorAll('[data-ds-map]').forEach((select) => {
  fillDsDivisions(select);
  const district = document.getElementById(select.dataset.dsFor);
  if (district) district.addEventListener('change', () => fillDsDivisions(select));
});

document.querySelectorAll('[data-scroll-end]').forEach((log) => { log.scrollTop = log.scrollHeight; });

setTimeout(() => document.querySelectorAll('.alert--success').forEach(a => a.remove()), 6000);
