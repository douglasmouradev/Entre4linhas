<?php

declare(strict_types=1);

namespace App\Services;

final class TeamDrawService
{
    public function generate(array $players, int $teamsCount): array
    {
        $teamsCount = max(2, min(4, $teamsCount));

        usort($players, static fn(array $a, array $b): int => $b['overall_rating'] <=> $a['overall_rating']);

        $teams = [];
        for ($i = 0; $i < $teamsCount; $i++) {
            $teams[$i] = [
                'name' => 'Time ' . ($i + 1),
                'players' => [],
                'overall' => 0,
                'positions' => [],
            ];
        }

        foreach ($players as $player) {
            $bestTeamIndex = $this->findBestTeamIndex($teams, $player);
            $teams[$bestTeamIndex]['players'][] = $player;
            $teams[$bestTeamIndex]['overall'] += (int) $player['overall_rating'];

            $position = (string) $player['position'];
            $teams[$bestTeamIndex]['positions'][$position] = ($teams[$bestTeamIndex]['positions'][$position] ?? 0) + 1;
        }

        return $teams;
    }

    private function findBestTeamIndex(array $teams, array $player): int
    {
        $bestIndex = 0;
        $bestScore = PHP_INT_MAX;

        foreach ($teams as $index => $team) {
            $overallScore = (int) $team['overall'];
            $position = (string) $player['position'];
            $positionCount = (int) ($team['positions'][$position] ?? 0);
            $teamSize = count($team['players']);

            $score = ($overallScore * 2) + ($positionCount * 40) + ($teamSize * 12);

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestIndex = $index;
            }
        }

        return $bestIndex;
    }
}
