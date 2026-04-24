<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\UserRepository;

final class AdminController
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    private function protectOwner(): void
    {
        if (!Auth::check()) {
            header('Location: /');
            exit;
        }

        if (!Auth::isOwner()) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Apenas o dono do sistema pode acessar esta área.',
            ];
            header('Location: /home');
            exit;
        }
    }

    public function index(): void
    {
        $this->protectOwner();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $role = trim((string) ($_GET['role'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        $perPage = 8;
        $total = $this->users->countAll($role, $search);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);

        View::render('admin/users', [
            'title' => 'Gestão de usuários',
            'users' => $this->users->all($page, $perPage, $role, $search),
            'auditLogs' => $this->users->recentAuditLogs(12),
            'summary' => $this->users->summaryCounts(),
            'filters' => ['role' => $role, 'q' => $search],
            'pagination' => ['page' => $page, 'last' => $lastPage, 'total' => $total],
        ]);
    }

    public function createUser(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /admin/usuarios');
            exit;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ''));
        $babaCode = trim((string) ($_POST['baba_code'] ?? ''));
        $pin = trim((string) ($_POST['pin'] ?? ''));
        $role = trim((string) ($_POST['role'] ?? 'user'));

        if (!Validator::required($name) || !Validator::phone($phone) || !Validator::required($babaCode) || !Validator::pin4($pin)) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Preencha nome, telefone válido, código e PIN de 4 dígitos.',
            ];
            header('Location: /admin/usuarios');
            exit;
        }

        try {
            $this->users->create($name, $phone, $babaCode, $pin, $role);
            $actorId = (int) (Auth::user()['id'] ?? 0);
            $this->users->logAdminAction($actorId, null, 'create_user', [
                'name' => $name,
                'phone' => $phone,
                'role' => $role,
            ]);
            $_SESSION['toast'] = [
                'type' => 'success',
                'message' => 'Login criado e acesso liberado com sucesso.',
            ];
        } catch (\Throwable) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Não foi possível criar o usuário. Telefone já pode estar em uso.',
            ];
        }

        header('Location: /admin/usuarios');
        exit;
    }

    public function updateAccess(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /admin/usuarios');
            exit;
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $active = (int) ($_POST['is_active'] ?? 0) === 1;

        if ($userId <= 0) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Usuário inválido para atualizar acesso.',
            ];
            header('Location: /admin/usuarios');
            exit;
        }

        $targetUser = $this->users->userById($userId);
        if (!$targetUser) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Usuário não encontrado.'];
            header('Location: /admin/usuarios');
            exit;
        }

        if ((int) (Auth::user()['id'] ?? 0) === $userId && !$active) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Você não pode bloquear sua própria conta de dono.',
            ];
            header('Location: /admin/usuarios');
            exit;
        }

        if ((string) $targetUser['role'] === 'owner' && !$active && $this->users->ownerCount() <= 1) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Não é permitido bloquear o último dono do sistema.'];
            header('Location: /admin/usuarios');
            exit;
        }

        $this->users->setAccess($userId, $active);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), $userId, 'update_access', ['is_active' => $active ? 1 : 0]);
        $_SESSION['toast'] = [
            'type' => 'success',
            'message' => $active ? 'Acesso liberado para este usuário.' : 'Acesso bloqueado para este usuário.',
        ];

        header('Location: /admin/usuarios');
        exit;
    }

    public function updateRole(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /admin/usuarios');
            exit;
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = (string) ($_POST['role'] ?? 'user');
        $targetUser = $this->users->userById($userId);
        if (!$targetUser) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Usuário não encontrado.'];
            header('Location: /admin/usuarios');
            exit;
        }

        if ((string) $targetUser['role'] === 'owner' && $role !== 'owner' && $this->users->ownerCount() <= 1) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Não é permitido remover o último dono do sistema.'];
            header('Location: /admin/usuarios');
            exit;
        }

        $this->users->setRole($userId, $role);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), $userId, 'update_role', ['role' => $role]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Perfil do usuário atualizado.'];
        header('Location: /admin/usuarios');
        exit;
    }

    public function resetPin(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /admin/usuarios');
            exit;
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $pin = trim((string) ($_POST['new_pin'] ?? ''));
        if ($userId <= 0 || !Validator::pin4($pin)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'PIN inválido. Use exatamente 4 dígitos.'];
            header('Location: /admin/usuarios');
            exit;
        }

        $this->users->resetPin($userId, $pin);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), $userId, 'reset_pin');
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'PIN redefinido com sucesso.'];
        header('Location: /admin/usuarios');
        exit;
    }
}
