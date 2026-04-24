<section class="header-row">
    <div>
        <p class="eyebrow">Organização</p>
        <h1>Calendário e eventos</h1>
    </div>
</section>
<?php $isOwner = (($_SESSION['user']['role'] ?? 'user') === 'owner'); ?>

<section class="card">
    <h2>Meta da vaquinha do churrasco</h2>
    <div class="progress-wrap">
        <div class="progress" style="width: 62%"></div>
    </div>
    <p class="muted">R$ 745 arrecadados · Meta R$ 1200</p>
</section>

<?php if ($isOwner): ?>
<section class="card">
    <h2>Criar próxima rodada</h2>
    <form method="post" action="/rodadas" class="form-grid">
        <?= \App\Core\Security::csrfInput() ?>
        <label>Título</label>
        <input name="title" type="text" placeholder="Rodada 11 - Arena Inter" required>
        <label>Local</label>
        <input name="location" type="text" placeholder="Arena Inter" required>
        <label>Data e horário</label>
        <input name="match_datetime" type="datetime-local" required>
        <label>Capacidade</label>
        <input name="capacity" type="number" min="2" value="22" required>
        <button type="submit" class="btn btn-primary">Criar rodada</button>
    </form>
</section>

<section class="card">
    <h2>Criar evento</h2>
    <form method="post" action="/eventos" class="form-grid">
        <?= \App\Core\Security::csrfInput() ?>
        <label>Título do evento</label>
        <input name="title" type="text" placeholder="Treino tático" required>
        <label>Data e horário</label>
        <input name="event_datetime" type="datetime-local" required>
        <label>Status inicial</label>
        <select name="status">
            <option value="agendado">Agendado</option>
            <option value="pendente">Pendente</option>
            <option value="confirmado">Confirmado</option>
        </select>
        <button type="submit" class="btn">Criar evento</button>
    </form>
</section>
<?php endif; ?>

<section>
    <h3>Próximos compromissos</h3>
    <?php if (empty($events)): ?>
        <article class="card empty-state">
            <strong>Nenhum evento programado</strong>
            <p class="muted">Quando a próxima rodada for marcada, ela aparece aqui.</p>
            <a href="/home" class="btn">Criar próxima rodada</a>
        </article>
    <?php else: ?>
        <?php foreach ($events as $event): ?>
            <article class="card list-item">
                <div>
                    <strong><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p class="muted"><?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span class="badge status-<?= htmlspecialchars($event['status'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(strtoupper($event['status']), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
