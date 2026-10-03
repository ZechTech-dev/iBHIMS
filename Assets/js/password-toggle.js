(() => {
  document.querySelectorAll('input[type="password"]').forEach(input => {
    const button = document.createElement('button');
    button.type = 'button'; button.className = 'password-toggle';
    button.setAttribute('aria-controls', input.id);
    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('aria-pressed', 'false');
    button.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m3 3 18 18"/></svg>';
    input.parentElement.classList.add('has-password-toggle');
    input.after(button);
    button.addEventListener('click', () => {
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
      button.setAttribute('aria-pressed', String(visible));
    });
  });
  const password = document.getElementById('new_password');
  const confirm = document.getElementById('confirm_password');
  if (password && confirm) {
    const validate = () => {
      const value = password.value;
      const valid = Array.from(value).length >= 8 && new TextEncoder().encode(value).length <= 72
        && /[A-Z]/.test(value) && /[a-z]/.test(value) && /[0-9]/.test(value)
        && /[^a-zA-Z0-9\s]/.test(value) && !/\s/.test(value);
      password.setCustomValidity(value && !valid ? 'Use at least 8 characters (maximum 72 bytes) with uppercase, lowercase, a number and a symbol, without spaces.' : '');
      confirm.setCustomValidity(confirm.value && confirm.value !== value ? 'Passwords do not match.' : '');
    };
    password.addEventListener('input', validate); confirm.addEventListener('input', validate);
    password.form.addEventListener('submit', event => { validate(); if (!password.form.reportValidity()) event.preventDefault(); });
  }
  window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
})();
