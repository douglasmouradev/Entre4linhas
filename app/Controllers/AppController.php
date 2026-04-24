<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Core\View;
use App\Repositories\DashboardRepository;
use App\Repositories\UserRepository;
use App\Services\TeamDrawService;

final class AppController
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly TeamDrawService $drawService,
        private readonly UserRepository $users,
    ) {
    }

    private function protect(): void
    {
        if (!Auth::check()) {
            header('Location: /');
            exit;
        }
    }

    private function protectOwner(): void
    {
        $this->protect();
        if (!Auth::isOwner()) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Ação exclusiva para dono do sistema.'];
            header('Location: /home');
            exit;
        }
    }

    public function home(): void
    {
        $this->protect();
        $user = Auth::user();
        $round = $this->repository->nextRound();
        $userAvailability = null;
        if (!empty($round) && isset($round['id']) && isset($user['id'])) {
            $userAvailability = $this->repository->userAvailability((int) $round['id'], (int) $user['id']);
        }
        $pendingUsers = [];
        $lastAvailabilityUpdate = null;
        if (!empty($round) && isset($round['id'])) {
            $pendingUsers = $this->repository->pendingUsersForRound((int) $round['id'], 6);
            $lastAvailabilityUpdate = $this->repository->lastAvailabilityUpdate((int) $round['id']);
        }
        $showOwnerChecklist = Auth::isOwner() && $this->users->countAll('user') === 0;

        View::render('home/index', [
            'title' => 'Home',
            'user' => $user,
            'round' => $round,
            'userAvailability' => $userAvailability,
            'pendingUsers' => $pendingUsers,
            'lastAvailabilityUpdate' => $lastAvailabilityUpdate,
            'showOwnerChecklist' => $showOwnerChecklist,
            'cards' => $this->repository->gameCenterCards(),
        ]);
    }

    public function updateAvailability(): void
    {
        $this->protect();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Sessão inválida. Atualize a página e tente novamente.',
            ];
            header('Location: /home');
            exit;
        }

        $user = Auth::user();

        $roundId = (int) ($_POST['round_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');

        if ($roundId <= 0 || !in_array($status, ['confirmado', 'ausente'], true) || !isset($user['id'])) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Não foi possível atualizar sua presença. Tente novamente.',
            ];
            header('Location: /home');
            exit;
        }

        try {
            $this->repository->saveAvailability($roundId, (int) $user['id'], $status);
        } catch (\Throwable) {
            $_SESSION['toast'] = [
                'type' => 'info',
                'message' => 'Esta rodada já foi fechada e não aceita novas respostas.',
            ];
            header('Location: /home');
            exit;
        }

        $_SESSION['toast'] = [
            'type' => 'success',
            'message' => $status === 'confirmado'
                ? 'Presença confirmada com sucesso.'
                : 'Você marcou que não vai jogar nesta rodada.',
        ];

        header('Location: /home');
        exit;
    }

    public function calendar(): void
    {
        $this->protect();

        View::render('calendar/index', [
            'title' => 'Calendário',
            'events' => $this->repository->nextEvents(),
        ]);
    }

    public function market(): void
    {
        $this->protect();

        View::render('market/index', [
            'title' => 'Mercado',
            'demands' => $this->repository->marketDemands(),
        ]);
    }

    public function finance(): void
    {
        $this->protect();

        View::render('finance/index', [
            'title' => 'Financeiro',
            'payments' => $this->repository->payments(),
        ]);
    }

    public function draw(): void
    {
        $this->protect();

        $players = $this->repository->players();
        $teamsCount = (int) ($_POST['teams_count'] ?? 2);

        $teams = [];
        $warnings = [];
        $comparison = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
                $_SESSION['toast'] = [
                    'type' => 'info',
                    'message' => 'Sessão inválida. Atualize a página e tente novamente.',
                ];
                header('Location: /sorteio');
                exit;
            }

            $selectedIds = $_POST['players'] ?? [];
            $selectedIds = array_map('intval', $selectedIds);
            $selectedPlayers = array_values(array_filter(
                $players,
                static fn(array $player): bool => in_array((int) $player['id'], $selectedIds, true)
            ));

            if (count($selectedPlayers) >= $teamsCount) {
                $positionsCount = [];
                foreach ($selectedPlayers as $player) {
                    $pos = (string) $player['position'];
                    $positionsCount[$pos] = ($positionsCount[$pos] ?? 0) + 1;
                }
                if (($positionsCount['GOL'] ?? 0) < $teamsCount) {
                    $warnings[] = 'Faltam goleiros para equilibrar todos os times.';
                }
                if (($positionsCount['ZAG'] ?? 0) < $teamsCount) {
                    $warnings[] = 'Poucos zagueiros para a quantidade de times escolhida.';
                }

                $teams = $this->drawService->generate($selectedPlayers, $teamsCount);
                $_SESSION['last_draw'] = $teams;
            } else {
                $warnings[] = 'Selecione ao menos o mesmo número de atletas da quantidade de times.';
            }

            if (isset($_POST['save_version']) && $_POST['save_version'] === '1' && isset($_SESSION['last_draw'])) {
                $_SESSION['draw_versions'] ??= [];
                $_SESSION['draw_versions'][] = [
                    'created_at' => date('d/m H:i'),
                    'teams' => $_SESSION['last_draw'],
                ];
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Versão do sorteio salva com sucesso.'];
                header('Location: /sorteio');
                exit;
            }
        }

        if (!empty($teams)) {
            foreach ($teams as $team) {
                $size = max(1, count($team['players']));
                $comparison[] = [
                    'name' => $team['name'],
                    'overall_total' => (int) $team['overall'],
                    'overall_avg' => round((int) $team['overall'] / $size, 1),
                    'players_count' => $size,
                ];
            }
        }

        View::render('draw/index', [
            'title' => 'Sorteador Pro',
            'players' => $players,
            'teams' => $teams,
            'teamsCount' => $teamsCount,
            'warnings' => $warnings,
            'comparison' => $comparison,
            'savedDraws' => $_SESSION['draw_versions'] ?? [],
        ]);
    }

    public function closeRound(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /home');
            exit;
        }

        $roundId = (int) ($_POST['round_id'] ?? 0);
        if ($roundId <= 0) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Rodada inválida para fechamento.'];
            header('Location: /home');
            exit;
        }
        $this->repository->closeRound($roundId);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), null, 'close_round', ['round_id' => $roundId]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Rodada fechada com sucesso.'];
        header('Location: /home');
        exit;
    }

    public function createRound(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /calendario');
            exit;
        }
        $title = trim((string) ($_POST['title'] ?? 'Nova rodada'));
        $location = trim((string) ($_POST['location'] ?? ''));
        $matchDateTime = (string) ($_POST['match_datetime'] ?? '');
        $capacity = max(2, (int) ($_POST['capacity'] ?? 22));
        if ($location === '' || $matchDateTime === '') {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Informe local e data da rodada.'];
            header('Location: /calendario');
            exit;
        }
        $this->repository->createRound($title, $location, $matchDateTime, $capacity);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), null, 'create_round', [
            'title' => $title,
            'location' => $location,
            'capacity' => $capacity,
        ]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Rodada criada com sucesso.'];
        header('Location: /calendario');
        exit;
    }

    public function createEvent(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /calendario');
            exit;
        }
        $title = trim((string) ($_POST['title'] ?? 'Evento'));
        $eventDateTime = (string) ($_POST['event_datetime'] ?? '');
        $status = (string) ($_POST['status'] ?? 'agendado');
        if ($title === '' || $eventDateTime === '') {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Informe título e data do evento.'];
            header('Location: /calendario');
            exit;
        }
        $this->repository->createEvent($title, $eventDateTime, $status);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), null, 'create_event', ['title' => $title, 'status' => $status]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Evento criado com sucesso.'];
        header('Location: /calendario');
        exit;
    }

    public function createDemand(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /mercado');
            exit;
        }
        $teamName = trim((string) ($_POST['team_name'] ?? ''));
        $level = trim((string) ($_POST['level'] ?? 'NÍVEL AMADOR'));
        $dateTime = (string) ($_POST['demand_datetime'] ?? '');
        $location = trim((string) ($_POST['location'] ?? ''));
        $needs = trim((string) ($_POST['needs'] ?? ''));
        $reward = trim((string) ($_POST['reward'] ?? ''));
        if ($teamName === '' || $dateTime === '' || $location === '' || $needs === '') {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Preencha nome do time, data, local e vagas.'];
            header('Location: /mercado');
            exit;
        }
        $this->repository->createDemand($teamName, $level, $dateTime, $location, $needs, $reward);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), null, 'create_demand', ['team_name' => $teamName, 'level' => $level]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Demanda aberta no mercado.'];
        header('Location: /mercado');
        exit;
    }

    public function createPayment(): void
    {
        $this->protectOwner();
        if (!Security::validateCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Sessão inválida. Atualize a página.'];
            header('Location: /financeiro');
            exit;
        }
        $description = trim((string) ($_POST['description'] ?? 'Cobrança'));
        $dateTime = (string) ($_POST['payment_datetime'] ?? '');
        $amount = (float) ($_POST['amount'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'pendente');
        if ($description === '' || $dateTime === '' || $amount <= 0) {
            $_SESSION['toast'] = ['type' => 'info', 'message' => 'Preencha descrição, data e valor da cobrança.'];
            header('Location: /financeiro');
            exit;
        }
        $this->repository->createPayment($description, $dateTime, $amount, $status);
        $this->users->logAdminAction((int) (Auth::user()['id'] ?? 0), null, 'create_payment', ['description' => $description, 'amount' => $amount, 'status' => $status]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Cobrança registrada com sucesso.'];
        header('Location: /financeiro');
        exit;
    }
}
