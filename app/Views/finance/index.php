<section class="card finance-highlight">
    <small>SEU SALDO ATUAL</small>
    <h1>R$ 50,00</h1>
    <span class="badge">EM ABERTO HÁ 15 DIAS</span>
</section>
<?php $isOwner = (($_SESSION['user']['role'] ?? 'user') === 'owner'); ?>

<section class="card">
    <h2>Pagar agora via Pix</h2>
    <div class="actions">
        <button class="btn">Copiar chave</button>
        <button class="btn success">Confirmar pagamento</button>
    </div>
</section>

<?php if ($isOwner): ?>
<section class="card">
    <h2>Registrar cobrança</h2>
    <form method="post" action="/financeiro/cobrancas" class="form-grid">
        <?= \App\Core\Security::csrfInput() ?>
        <label>Descrição</label>
        <input name="description" type="text" placeholder="Mensalidade Novembro" required>
        <label>Data e horário</label>
        <input name="payment_datetime" type="datetime-local" required>
        <label>Valor (R$)</label>
        <input name="amount" type="number" min="0.01" step="0.01" required>
        <label>Status</label>
        <select name="status">
            <option value="pendente">Pendente</option>
            <option value="pago">Pago</option>
            <option value="vencido">Vencido</option>
        </select>
        <button type="submit" class="btn btn-primary">Salvar cobrança</button>
    </form>
</section>
<?php endif; ?>

<section>
    <h3>Histórico financeiro</h3>
    <?php if (empty($payments)): ?>
        <article class="card empty-state">
            <strong>Sem lançamentos por enquanto</strong>
            <p class="muted">Quando houver movimentações, elas vão aparecer nesta área.</p>
            <a href="/financeiro" class="btn">Registrar cobrança</a>
        </article>
    <?php else: ?>
        <?php foreach ($payments as $payment): ?>
            <article class="card list-item">
                <div>
                    <strong><?= htmlspecialchars($payment['description'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p class="muted"><?= htmlspecialchars($payment['payment_date'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="text-right">
                    <strong>R$ <?= number_format((float) $payment['amount'], 2, ',', '.') ?></strong>
                    <p class="status-<?= htmlspecialchars($payment['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(strtoupper($payment['status']), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
