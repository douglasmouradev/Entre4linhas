<section class="card auth-card">
    <p class="eyebrow">Entre4Linhas</p>
    <h1>Acessar minha pelada</h1>
    <p class="muted">Entre com seus dados para confirmar presença, acompanhar eventos e organizar os times.</p>

    <?php if (!empty($error)): ?>
        <div class="alert" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="/login" class="form-grid" id="login-form" autocomplete="on" novalidate>
        <?= \App\Core\Security::csrfInput() ?>
        <label for="phone">
            Telefone *
            <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" placeholder="(71) 98832-9107" required autofocus>
        </label>
        <p class="field-error" id="phone-error" aria-live="polite"></p>
        <p class="helper-text">Use o mesmo número cadastrado no baba.</p>

        <label for="baba_code">
            Código do Baba *
            <input id="baba_code" name="baba_code" type="text" autocomplete="off" placeholder="BABA10" required>
        </label>
        <p class="field-error" id="baba-code-error" aria-live="polite"></p>
        <p class="helper-text">Código enviado pelo organizador.</p>

        <label for="pin">
            PIN (4 dígitos) *
            <div class="input-with-action">
                <input id="pin" name="pin" type="password" inputmode="numeric" autocomplete="one-time-code" maxlength="4" pattern="\d{4}" required>
                <button type="button" class="input-action" id="toggle-pin" aria-label="Mostrar ou ocultar PIN">Mostrar</button>
            </div>
        </label>
        <p class="field-error" id="pin-error" aria-live="polite"></p>
        <p class="helper-text">Informe 4 números para validar seu acesso.</p>

        <button type="submit" class="btn btn-primary">ENTRAR</button>
    </form>
</section>
