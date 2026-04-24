<section class="header-row">
    <div>
        <p class="eyebrow">Painel principal</p>
        <h1>Olá, <?= htmlspecialchars($user['name'] ?? 'Atleta', ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="muted">Aqui você gerencia presença, equipes e tudo da rodada.</p>
    </div>
    <form method="post" action="/logout">
        <?= \App\Core\Security::csrfInput() ?>
        <button class="btn">Sair</button>
    </form>
</section>
<?php $isOwner = (($_SESSION['user']['role'] ?? 'user') === 'owner'); ?>

<?php if (!empty($showOwnerChecklist)): ?>
<section class="card">
    <h3>Checklist inicial do dono</h3>
    <ul>
        <li>Criar o primeiro usuário atleta</li>
        <li>Validar o código do baba com um login teste</li>
        <li>Definir a capacidade padrão da rodada</li>
    </ul>
    <a href="/admin/usuarios" class="btn btn-primary">Ir para gestão de usuários</a>
</section>
<?php endif; ?>

<section class="card next-round skeleton" data-skeleton>
    <span class="badge">Próxima rodada</span>
    <h2><?= htmlspecialchars($round['title'] ?? 'Rodada da semana', ENT_QUOTES, 'UTF-8') ?></h2>
    <p><?= htmlspecialchars($round['match_date'] ?? '-', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($round['location'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>

    <div class="stats">
        <div><strong><?= (int) ($round['confirmed_count'] ?? 0) ?></strong><small>Confirmados</small></div>
        <div><strong><?= (int) ($round['pending_count'] ?? 0) ?></strong><small>Pendentes</small></div>
        <div><strong><?= (int) ($round['absent_count'] ?? 0) ?></strong><small>Ausentes</small></div>
    </div>
    <p class="muted">Seu status: <strong><?= ($userAvailability ?? null) === 'confirmado' ? 'Confirmado' : (($userAvailability ?? null) === 'ausente' ? 'Ausente' : 'Pendente') ?></strong></p>
    <p class="muted">Vagas restantes: <strong><?= (int) ($round['pending_count'] ?? 0) ?></strong> de <?= (int) ($round['capacity'] ?? 22) ?></p>
    <?php if (!empty($lastAvailabilityUpdate)): ?>
        <p class="muted">Última atualização de presença: <?= htmlspecialchars((string) $lastAvailabilityUpdate, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (!empty($pendingUsers)): ?>
        <p class="muted">Pendentes agora: <?= htmlspecialchars(implode(', ', array_column($pendingUsers, 'name')), ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($isOwner): ?>
            <button class="btn" id="copy-pendings" data-pendings="<?= htmlspecialchars(implode(', ', array_column($pendingUsers, 'name')), ENT_QUOTES, 'UTF-8') ?>">Copiar lista de pendentes</button>
        <?php endif; ?>
    <?php endif; ?>

    <div class="actions">
        <form method="post" action="/rodada/disponibilidade" class="inline-form">
            <?= \App\Core\Security::csrfInput() ?>
            <input type="hidden" name="round_id" value="<?= (int) ($round['id'] ?? 0) ?>">
            <input type="hidden" name="status" value="confirmado">
            <button class="btn success <?= ($userAvailability ?? null) === 'confirmado' ? 'selected' : '' ?>" <?= ((int) ($round['pending_count'] ?? 0) === 0 && ($userAvailability ?? null) !== 'confirmado') ? 'disabled' : '' ?>>Confirmar presença</button>
        </form>
        <form method="post" action="/rodada/disponibilidade" class="inline-form">
            <?= \App\Core\Security::csrfInput() ?>
            <input type="hidden" name="round_id" value="<?= (int) ($round['id'] ?? 0) ?>">
            <input type="hidden" name="status" value="ausente">
            <button class="btn danger <?= ($userAvailability ?? null) === 'ausente' ? 'selected' : '' ?>" <?= ((int) ($round['pending_count'] ?? 0) === 0 && ($userAvailability ?? null) !== 'ausente') ? 'disabled' : '' ?>>Não vou jogar</button>
        </form>
    </div>
    <?php if ((int) ($round['pending_count'] ?? 0) === 0 && ($userAvailability ?? null) === null): ?>
        <p class="muted">A rodada foi fechada e não aceita novas confirmações.</p>
    <?php endif; ?>

    <?php if ($isOwner && !empty($round) && ($round['status'] ?? 'aberta') === 'aberta'): ?>
        <form method="post" action="/rodada/fechar" class="inline-form">
            <?= \App\Core\Security::csrfInput() ?>
            <input type="hidden" name="round_id" value="<?= (int) ($round['id'] ?? 0) ?>">
            <button class="btn">Fechar rodada</button>
        </form>
    <?php endif; ?>
</section>

<section class="skeleton" data-skeleton>
    <h3>Game Center</h3>
    <div class="grid-2">
        <?php foreach ($cards as $card): ?>
            <article class="card tile <?= htmlspecialchars($card['class'], ENT_QUOTES, 'UTF-8') ?>">
                <strong><?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?></strong>
            </article>
        <?php endforeach; ?>
    </div>
</section>
