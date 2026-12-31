(() => {
  'use strict';

  const toggle = document.querySelector('[data-nav-toggle]');
  const menu = document.querySelector('[data-nav-menu]');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));
      menu.classList.toggle('is-open', !expanded);
    });
    menu.addEventListener('click', (event) => {
      if (event.target instanceof HTMLAnchorElement) {
        menu.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const id = button.getAttribute('data-password-toggle');
      const input = id ? document.getElementById(id) : null;
      if (!(input instanceof HTMLInputElement)) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Ẩn' : 'Hiện';
      button.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
  });

  const optionList = document.querySelector('[data-option-list]');
  const addOption = document.querySelector('[data-add-option]');
  if (optionList instanceof HTMLElement && addOption instanceof HTMLButtonElement) {
    addOption.addEventListener('click', () => {
      const row = document.createElement('div');
      row.className = 'dv-option-input-row';
      const input = document.createElement('input');
      input.className = 'dv-input';
      input.name = 'options[]';
      input.maxLength = 255;
      input.required = true;
      input.placeholder = `Phương án ${optionList.children.length + 1}`;
      const remove = document.createElement('button');
      remove.className = 'dv-btn dv-btn-ghost dv-btn-sm';
      remove.type = 'button';
      remove.dataset.removeOption = '';
      remove.textContent = 'Xóa';
      row.append(input, remove);
      optionList.append(row);
      input.focus();
    });

    optionList.addEventListener('click', (event) => {
      const target = event.target;
      if (!(target instanceof HTMLElement) || !target.matches('[data-remove-option]')) return;
      if (optionList.children.length <= 2) {
        window.alert('Một cuộc biểu quyết cần ít nhất hai lựa chọn.');
        return;
      }
      target.closest('.dv-option-input-row')?.remove();
    });
  }

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.getAttribute('data-confirm') || 'Bạn có chắc muốn thực hiện thao tác này?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });
})();
