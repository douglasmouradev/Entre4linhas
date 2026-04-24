</main>
<?php
$hasAuth = isset($_SESSION['user']);
if ($hasAuth):
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $isOwner = (($_SESSION['user']['role'] ?? 'user') === 'owner');
?>
<nav class="bottom-nav" aria-label="Navegação principal">
    <a class="<?= $path === '/home' ? 'active' : '' ?>" href="/home" aria-label="Ir para Home">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-8.5z"/></svg>
        <span>Home</span>
    </a>
    <a class="<?= $path === '/calendario' ? 'active' : '' ?>" href="/calendario" aria-label="Ir para Calendário">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2h2v2h6V2h2v2h3a1 1 0 0 1 1 1v15a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a1 1 0 0 1 1-1h3V2zm13 8H4v10h16V10z"/></svg>
        <span>Calendário</span>
    </a>
    <a class="<?= $path === '/sorteio' ? 'active' : '' ?>" href="/sorteio" aria-label="Ir para Sorteio">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zm4 4a1.6 1.6 0 1 0 0 3.2A1.6 1.6 0 0 0 10 7zm4 6a1.6 1.6 0 1 0 0 3.2A1.6 1.6 0 0 0 14 13zm-5 1a1.6 1.6 0 1 0 0 3.2A1.6 1.6 0 0 0 9 14z"/></svg>
        <span>Sorteio</span>
    </a>
    <a class="<?= $path === '/mercado' ? 'active' : '' ?>" href="/mercado" aria-label="Ir para Mercado">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16l-1.2 5.1a3 3 0 0 1-2.9 2.3H8.1a3 3 0 0 1-2.9-2.3L4 6zm1 9h14v5a2 2 0 0 1-2 2h-2v-3H9v3H7a2 2 0 0 1-2-2v-5z"/></svg>
        <span>Mercado</span>
    </a>
    <a class="<?= $path === '/financeiro' ? 'active' : '' ?>" href="/financeiro" aria-label="Ir para Financeiro">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6zm3 3v2h12V9H6zm0 4v2h8v-2H6z"/></svg>
        <span>Financeiro</span>
    </a>
    <?php if ($isOwner): ?>
    <a class="<?= $path === '/admin/usuarios' ? 'active' : '' ?>" href="/admin/usuarios" aria-label="Ir para Administração">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a5 5 0 0 1 4.9 6.1A5 5 0 1 1 12 2zm-7 18a7 7 0 0 1 14 0H5zm14-9a3 3 0 0 1 3 3v6h-2v-6a1 1 0 0 0-1-1h-2v-2h2zM3 20v-6a3 3 0 0 1 3-3h2v2H6a1 1 0 0 0-1 1v6H3z"/></svg>
        <span>Admin</span>
    </a>
    <?php endif; ?>
</nav>
<?php endif; ?>
<?php
$toast = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);
if (is_array($toast) && isset($toast['message'])):
?>
<div class="toast toast-<?= htmlspecialchars((string) ($toast['type'] ?? 'info'), ENT_QUOTES, 'UTF-8') ?>" id="global-toast" role="status" aria-live="polite">
    <?= htmlspecialchars((string) $toast['message'], ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>
<script>
(() => {
  const toast = document.getElementById('global-toast');
  if (toast) {
    requestAnimationFrame(() => toast.classList.add('visible'));
    setTimeout(() => {
      toast.classList.remove('visible');
      setTimeout(() => toast.remove(), 220);
    }, 3200);
  }

  const skeletonItems = document.querySelectorAll('[data-skeleton]');
  if (skeletonItems.length > 0) {
    setTimeout(() => {
      skeletonItems.forEach((item) => item.classList.remove('skeleton'));
    }, 350);
  }

  const loginForm = document.getElementById('login-form');
  const adminFilterForm = document.getElementById('admin-filter-form');
  const adminSearchInput = document.getElementById('q');
  const adminRoleFilter = document.getElementById('role_filter');
  if (adminFilterForm && adminSearchInput) {
    let timer = null;
    adminSearchInput.addEventListener('input', () => {
      if (timer) clearTimeout(timer);
      timer = setTimeout(() => adminFilterForm.submit(), 350);
    });
    adminRoleFilter?.addEventListener('change', () => adminFilterForm.submit());
  }

  const copyPendingsButton = document.getElementById('copy-pendings');
  copyPendingsButton?.addEventListener('click', async () => {
    const text = copyPendingsButton.getAttribute('data-pendings') || '';
    if (!text) return;
    try {
      await navigator.clipboard.writeText(text);
      copyPendingsButton.textContent = 'Pendentes copiados!';
      setTimeout(() => { copyPendingsButton.textContent = 'Copiar lista de pendentes'; }, 1800);
    } catch (_) {
      copyPendingsButton.textContent = 'Não foi possível copiar';
    }
  });

  if (!loginForm) return;

  const phoneInput = document.getElementById('phone');
  const codeInput = document.getElementById('baba_code');
  const pinInput = document.getElementById('pin');
  const togglePinButton = document.getElementById('toggle-pin');
  const submitBtn = loginForm.querySelector('button[type="submit"]');

  const setError = (input, id, message) => {
    const el = document.getElementById(id);
    if (!el) return false;
    el.textContent = message;
    input.classList.toggle('input-error', Boolean(message));
    return !message;
  };

  const validatePhone = () => {
    const digits = (phoneInput?.value || '').replace(/\D+/g, '');
    return setError(phoneInput, 'phone-error', (digits.length < 10 || digits.length > 12) ? 'Informe um telefone válido com DDD.' : '');
  };

  const validateCode = () => {
    const code = (codeInput?.value || '').trim();
    return setError(codeInput, 'baba-code-error', code.length < 4 ? 'Código do baba inválido.' : '');
  };

  const validatePin = () => {
    const pin = (pinInput?.value || '').trim();
    return setError(pinInput, 'pin-error', !/^\d{4}$/.test(pin) ? 'PIN deve ter exatamente 4 dígitos.' : '');
  };

  phoneInput?.addEventListener('blur', validatePhone);
  phoneInput?.addEventListener('input', () => {
    const digits = phoneInput.value.replace(/\D+/g, '').slice(0, 12);
    if (digits.length > 11) {
      phoneInput.value = digits;
      return;
    }
    if (digits.length <= 10) {
      phoneInput.value = digits.replace(/(\d{2})(\d{0,4})(\d{0,4})/, (_, ddd, n1, n2) => {
        return `(${ddd}${n1 ? `) ${n1}` : ''}${n2 ? `-${n2}` : ''}`;
      });
    } else {
      phoneInput.value = digits.replace(/(\d{2})(\d{0,5})(\d{0,4})/, (_, ddd, n1, n2) => {
        return `(${ddd}${n1 ? `) ${n1}` : ''}${n2 ? `-${n2}` : ''}`;
      });
    }
  });
  codeInput?.addEventListener('blur', validateCode);
  pinInput?.addEventListener('blur', validatePin);
  pinInput?.addEventListener('input', () => {
    pinInput.value = pinInput.value.replace(/\D+/g, '').slice(0, 4);
  });

  togglePinButton?.addEventListener('click', () => {
    const show = pinInput?.getAttribute('type') === 'password';
    if (!pinInput) return;
    pinInput.setAttribute('type', show ? 'text' : 'password');
    togglePinButton.textContent = show ? 'Ocultar' : 'Mostrar';
  });

  loginForm.addEventListener('submit', (event) => {
    const valid = [validatePhone(), validateCode(), validatePin()].every(Boolean);
    if (!valid) {
      event.preventDefault();
      return;
    }
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'ENTRANDO...';
    }
  });

  document.querySelectorAll('form[action="/admin/usuarios/acesso"] .danger').forEach((button) => {
    button.addEventListener('click', (event) => {
      if (!window.confirm('Tem certeza que deseja bloquear este usuário?')) {
        event.preventDefault();
      }
    });
  });
})();
</script>
</body>
</html>
