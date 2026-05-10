/**
 * JS ligero: mostrar/ocultar contraseña en formularios con [data-password-toggle="#id"]
 */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const sel = btn.getAttribute('data-password-toggle');
      const input = sel ? document.querySelector(sel) : null;
      if (!input || input.tagName !== 'INPUT') {
        return;
      }
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      btn.textContent = visible ? 'Ocultar' : 'Mostrar';
      btn.setAttribute('aria-pressed', visible ? 'true' : 'false');
    });
  });
});
