<section class="header-row">
    <div>
        <p class="eyebrow">Conexões</p>
        <h1>Mercado de contratações</h1>
    </div>
</section>
<?php $isOwner = (($_SESSION['user']['role'] ?? 'user') === 'owner'); ?>

<?php if ($isOwner): ?>
<section class="card">
    <h2>Abrir nova demanda</h2>
    <form method="post" action="/mercado/demandas" class="form-grid">
        <?= \App\Core\Security::csrfInput() ?>
        <label>Time</label>
        <input name="team_name" type="text" required>
        <label>Nível</label>
        <input name="level" type="text" placeholder="NÍVEL AMADOR" required>
        <label>Data e horário</label>
        <input name="demand_datetime" type="datetime-local" required>
        <label>Local</label>
        <input name="location" type="text" required>
        <label>Vagas necessárias</label>
        <input name="needs" type="text" placeholder="1 goleiro + 1 juiz" required>
        <label>Recompensa</label>
        <input name="reward" type="text" placeholder="Cachê R$ 50 + resenha">
        <button type="submit" class="btn btn-primary">Publicar demanda</button>
    </form>
</section>
<?php endif; ?>

<?php if (empty($demands)): ?>
    <article class="card empty-state">
        <strong>Nenhuma demanda aberta no momento</strong>
        <p class="muted">Assim que algum time solicitar goleiro ou juiz, você verá aqui.</p>
        <a href="/home" class="btn">Abrir nova demanda</a>
    </article>
<?php else: ?>
    <?php foreach ($demands as $demand): ?>
        <article class="card">
            <div class="header-row">
                <strong><?= htmlspecialchars($demand['team_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="badge"><?= htmlspecialchars($demand['level'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p class="muted"><?= htmlspecialchars($demand['demand_date'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($demand['location'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Vagas:</strong> <?= htmlspecialchars($demand['needs'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Recompensa:</strong> <?= htmlspecialchars($demand['reward'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="actions">
                <button class="btn btn-primary">Tenho interesse</button>
                <button class="btn">Falar com organizador</button>
            </div>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
