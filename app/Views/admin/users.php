<section class="header-row">
    <div>
        <p class="eyebrow">Dono do sistema</p>
        <h1>Gestão de usuários</h1>
        <p class="muted">Crie logins, defina perfil e controle quem pode acessar.</p>
    </div>
</section>

<section class="grid-2">
    <article class="card">
        <h3>Total de usuários</h3>
        <strong><?= (int) ($summary['total'] ?? 0) ?></strong>
    </article>
    <article class="card">
        <h3>Ativos</h3>
        <strong><?= (int) ($summary['active_total'] ?? 0) ?></strong>
    </article>
    <article class="card">
        <h3>Bloqueados</h3>
        <strong><?= (int) ($summary['blocked_total'] ?? 0) ?></strong>
    </article>
    <article class="card">
        <h3>Donos</h3>
        <strong><?= (int) ($summary['owner_total'] ?? 0) ?></strong>
    </article>
</section>

<section class="card">
    <h2>Filtro de usuários</h2>
    <form method="get" action="/admin/usuarios" class="form-grid" id="admin-filter-form">
        <label for="q">Busca por nome ou telefone</label>
        <input id="q" name="q" type="text" value="<?= htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Douglas">

        <label for="role_filter">Perfil</label>
        <select id="role_filter" name="role">
            <option value="">Todos</option>
            <option value="owner" <?= (($filters['role'] ?? '') === 'owner') ? 'selected' : '' ?>>Dono</option>
            <option value="user" <?= (($filters['role'] ?? '') === 'user') ? 'selected' : '' ?>>Usuário</option>
        </select>

        <button type="submit" class="btn">Filtrar</button>
    </form>
</section>

<section class="card">
    <h2>Criar novo acesso</h2>
    <form method="post" action="/admin/usuarios" class="form-grid" autocomplete="off">
        <?= \App\Core\Security::csrfInput() ?>
        <label for="name">Nome completo *</label>
        <input id="name" name="name" type="text" required>

        <label for="phone">Telefone *</label>
        <input id="phone" name="phone" type="tel" inputmode="numeric" placeholder="(71) 99999-9999" required>

        <label for="baba_code">Código do baba *</label>
        <input id="baba_code" name="baba_code" type="text" placeholder="BABA10" required>

        <label for="pin">PIN (4 dígitos) *</label>
        <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="4" pattern="\d{4}" required>

        <label for="role">Perfil *</label>
        <select id="role" name="role">
            <option value="user" selected>Usuário padrão</option>
            <option value="owner">Dono do sistema</option>
        </select>

        <button type="submit" class="btn btn-primary">Criar login</button>
    </form>
</section>

<section>
    <h3>Usuários cadastrados (<?= (int) (($pagination['total'] ?? 0)) ?>)</h3>
    <?php if (empty($users)): ?>
        <article class="card empty-state">
            <strong>Nenhum usuário encontrado</strong>
            <p class="muted">Crie o primeiro login usando o formulário acima.</p>
        </article>
    <?php else: ?>
        <?php foreach ($users as $userItem): ?>
            <article class="card list-item">
                <div>
                    <strong><?= htmlspecialchars((string) $userItem['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p class="muted"><?= htmlspecialchars((string) $userItem['phone'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $userItem['baba_code'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="muted">Perfil: <?= htmlspecialchars((string) $userItem['role'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="actions admin-actions">
                    <span class="badge <?= (int) $userItem['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                        <?= (int) $userItem['is_active'] === 1 ? 'Acesso liberado' : 'Bloqueado' ?>
                    </span>
                    <form method="post" action="/admin/usuarios/acesso">
                        <?= \App\Core\Security::csrfInput() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $userItem['id'] ?>">
                        <input type="hidden" name="is_active" value="<?= (int) $userItem['is_active'] === 1 ? '0' : '1' ?>">
                        <button type="submit" class="btn <?= (int) $userItem['is_active'] === 1 ? 'danger' : 'success' ?>">
                            <?= (int) $userItem['is_active'] === 1 ? 'Bloquear' : 'Liberar' ?>
                        </button>
                    </form>
                    <form method="post" action="/admin/usuarios/perfil" class="inline-admin-form">
                        <?= \App\Core\Security::csrfInput() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $userItem['id'] ?>">
                        <select name="role">
                            <option value="user" <?= $userItem['role'] === 'user' ? 'selected' : '' ?>>Usuário</option>
                            <option value="owner" <?= $userItem['role'] === 'owner' ? 'selected' : '' ?>>Dono</option>
                        </select>
                        <button type="submit" class="btn">Salvar perfil</button>
                    </form>
                    <form method="post" action="/admin/usuarios/pin" class="inline-admin-form">
                        <?= \App\Core\Security::csrfInput() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $userItem['id'] ?>">
                        <input type="password" name="new_pin" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="Novo PIN" required>
                        <button type="submit" class="btn">Resetar PIN</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php if (($pagination['last'] ?? 1) > 1): ?>
<section class="actions">
    <?php for ($p = 1; $p <= (int) $pagination['last']; $p++): ?>
        <a class="btn <?= ((int) $pagination['page'] === $p) ? 'btn-primary' : '' ?>"
           href="/admin/usuarios?page=<?= $p ?>&role=<?= urlencode((string) ($filters['role'] ?? '')) ?>&q=<?= urlencode((string) ($filters['q'] ?? '')) ?>">
            <?= $p ?>
        </a>
    <?php endfor; ?>
</section>
<?php endif; ?>

<section>
    <h3>Auditoria recente</h3>
    <?php if (empty($auditLogs)): ?>
        <article class="card empty-state">
            <strong>Sem eventos de auditoria</strong>
            <p class="muted">As ações administrativas aparecerão aqui.</p>
        </article>
    <?php else: ?>
        <?php foreach ($auditLogs as $log): ?>
            <article class="card list-item">
                <div>
                    <strong><?= htmlspecialchars((string) $log['action'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p class="muted">Por: <?= htmlspecialchars((string) ($log['actor_name'] ?? 'Sistema'), ENT_QUOTES, 'UTF-8') ?> · Alvo: <?= htmlspecialchars((string) ($log['target_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (!empty($log['meta_json'])): ?>
                        <small class="muted"><?= htmlspecialchars((string) $log['meta_json'], ENT_QUOTES, 'UTF-8') ?></small>
                    <?php endif; ?>
                </div>
                <small class="muted"><?= htmlspecialchars((string) $log['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
