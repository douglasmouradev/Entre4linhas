<section class="header-row">
    <div>
        <p class="eyebrow">Inteligência de times</p>
        <h1>Sorteador Pro</h1>
    </div>
</section>

<section class="card">
    <form method="post" action="/sorteio">
        <?= \App\Core\Security::csrfInput() ?>
        <label for="teams_count">Quantidade de times</label>
        <select id="teams_count" name="teams_count" class="input-inline">
            <option value="2" <?= $teamsCount === 2 ? 'selected' : '' ?>>2 times</option>
            <option value="3" <?= $teamsCount === 3 ? 'selected' : '' ?>>3 times</option>
            <option value="4" <?= $teamsCount === 4 ? 'selected' : '' ?>>4 times</option>
        </select>

        <?php if (empty($players)): ?>
            <article class="card empty-state">
                <strong>Sem atletas cadastrados</strong>
                <p class="muted">Adicione jogadores para gerar confrontos equilibrados.</p>
            </article>
        <?php else: ?>
            <h3>Escalar atletas</h3>
            <div class="player-list">
                <?php foreach ($players as $player): ?>
                    <label class="player-item">
                        <input type="checkbox" name="players[]" value="<?= (int) $player['id'] ?>" checked>
                        <span><?= htmlspecialchars($player['name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <small><?= htmlspecialchars($player['position'], ENT_QUOTES, 'UTF-8') ?> · OVR <?= (int) $player['overall_rating'] ?></small>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary">Gerar confronto equilibrado</button>
        <?php endif; ?>
    </form>
</section>

<?php if (!empty($warnings)): ?>
    <section class="card">
        <h3>Atenção antes do sorteio</h3>
        <ul>
            <?php foreach ($warnings as $warning): ?>
                <li><?= htmlspecialchars((string) $warning, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if (!empty($teams)): ?>
    <section>
        <h3>Resultado do sorteio</h3>
        <div class="grid-2">
            <?php foreach ($teams as $team): ?>
                <article class="card">
                    <strong><?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p class="muted">Overall total: <?= (int) $team['overall'] ?></p>
                    <ul>
                        <?php foreach ($team['players'] as $teamPlayer): ?>
                            <li><?= htmlspecialchars($teamPlayer['name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($teamPlayer['position'], ENT_QUOTES, 'UTF-8') ?> - <?= (int) $teamPlayer['overall_rating'] ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($comparison)): ?>
            <section class="card">
                <h3>Comparativo rápido</h3>
                <?php foreach ($comparison as $line): ?>
                    <p class="muted"><?= htmlspecialchars((string) $line['name'], ENT_QUOTES, 'UTF-8') ?> · Média OVR <?= htmlspecialchars((string) $line['overall_avg'], ENT_QUOTES, 'UTF-8') ?> · Atletas <?= (int) $line['players_count'] ?></p>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
        <form method="post" action="/sorteio" class="actions">
            <?= \App\Core\Security::csrfInput() ?>
            <input type="hidden" name="save_version" value="1">
            <button class="btn">Salvar versão do sorteio</button>
        </form>
    </section>
<?php endif; ?>

<?php if (!empty($savedDraws)): ?>
    <section class="card">
        <h3>Versões salvas</h3>
        <?php foreach ($savedDraws as $version): ?>
            <p class="muted">Versão de <?= htmlspecialchars((string) $version['created_at'], ENT_QUOTES, 'UTF-8') ?> com <?= count($version['teams'] ?? []) ?> times.</p>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
