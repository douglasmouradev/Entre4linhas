<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Core\Validator;
use App\Core\View;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function showLogin(?string $error = null): void
    {
        if (Auth::check()) {
            header('Location: /home');
            exit;
        }

        View::render('auth/login', [
            'title' => 'Entrar no Baba',
            'error' => $error,
        ]);
    }

    public function login(): void
    {
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $this->showLogin('Sessão inválida. Atualize a página e tente novamente.');
            return;
        }

        $rateKey = 'login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (Security::tooManyAttemptsPersistent($rateKey, 5, 300)) {
            $this->showLogin('Muitas tentativas. Aguarde 5 minutos e tente novamente.');
            return;
        }

        $phone = preg_replace('/\D+/', '', $_POST['phone'] ?? '');
        $babaCode = trim((string) ($_POST['baba_code'] ?? ''));
        $pin = trim((string) ($_POST['pin'] ?? ''));

        if (!Validator::phone($phone) || !Validator::required($babaCode) || !Validator::pin4($pin)) {
            Security::addAttemptPersistent($rateKey);
            $this->showLogin('Preencha telefone, código e PIN (4 dígitos).');
            return;
        }

        $user = $this->authService->attempt($phone, $babaCode, $pin);
        if (!$user) {
            Security::addAttemptPersistent($rateKey);
            $this->showLogin('Não encontramos esse acesso. Confira telefone, código e PIN.');
            return;
        }

        Security::clearAttemptsPersistent($rateKey);
        Auth::login($user);
        $_SESSION['toast'] = [
            'type' => 'success',
            'message' => 'Login realizado com sucesso. Bom jogo!',
        ];
        header('Location: /home');
        exit;
    }

    public function logout(): void
    {
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Sessão inválida para logout. Tente novamente.',
            ];
            header('Location: /home');
            exit;
        }

        Auth::logout();
        $_SESSION['toast'] = [
            'type' => 'info',
            'message' => 'Você saiu da conta com segurança.',
        ];
        header('Location: /');
        exit;
    }
}
