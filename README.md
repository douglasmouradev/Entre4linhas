# Entre4Linhas - PHP 8.5 + MySQL 9

Sistema web inspirado no vídeo enviado, com módulos:

- Login por Telefone + Código do Baba + PIN
- Home com próxima rodada e Game Center
- Calendário com eventos e vaquinha
- Sorteador Pro com equilíbrio por posição/overall
- Mercado de contratações
- Financeiro com pagamentos

## Segurança e governança

- CSRF em todos os formulários `POST`
- Rate-limit no login (anti brute-force)
- Regeneração de sessão após autenticação
- Logs de erro em `storage/logs/app.log`
- Página amigável para erro 500
- Auditoria administrativa (`admin_audit_logs`)

## Requisitos

- PHP 8.5+
- MySQL 9+

## Setup rápido

1. Copie o ambiente:

```bash
cp .env.example .env
```

2. Crie o banco e rode migrações versionadas:

```bash
php scripts/migrate.php
```

3. Suba o servidor local:

```bash
php -S localhost:8000 -t public
```

4. Acesse:

- http://localhost:8000

## Credenciais seed

- Dono (admin)
  - Telefone: `71997087082`
  - Código do Baba: `BABA10`
  - PIN: `1234`
- Usuário teste
  - Telefone: `71999990000`
  - Código do Baba: `BABA10`
  - PIN: `1234`

## Área do dono do sistema

- Rota: `http://localhost:8000/admin/usuarios`
- O dono pode:
  - criar novos logins
  - definir perfil (`owner` ou `user`)
  - liberar ou bloquear acesso de usuários
  - resetar PIN de qualquer usuário
  - filtrar/paginar usuários
  - acompanhar ações na trilha de auditoria

## Operações reais (CTAs)

- Calendário:
  - criar rodada (`POST /rodadas`)
  - criar evento (`POST /eventos`)
- Mercado:
  - abrir demanda (`POST /mercado/demandas`)
- Financeiro:
  - registrar cobrança (`POST /financeiro/cobrancas`)
- Home:
  - fechar rodada (`POST /rodada/fechar`)

## Ambiente Docker (pronto para deploy local)

1. Suba os containers:

```bash
docker compose up -d --build
```

2. Ajuste `.env` para o ambiente Docker:

```env
DB_HOST=db
DB_PORT=3306
DB_DATABASE=entre4linhas
DB_USERNAME=app_user
DB_PASSWORD=app_pass
```

3. Execute migrações no container app:

```bash
docker compose exec app php scripts/migrate.php
```

4. Acesse:

- http://localhost:8080

## Estrutura

- `public/index.php`: front controller e rotas
- `app/Controllers`: controladores
- `app/Services`: regras de negócio (auth + sorteio)
- `app/Repositories`: leitura de dados MySQL
- `app/Views`: telas
- `database/schema.sql`: esquema e seed
