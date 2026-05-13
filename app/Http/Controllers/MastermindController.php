<?php

namespace App\Http\Controllers;

use App\Models\GameScore;
use Illuminate\Http\Request;

class MastermindController extends Controller
{
    protected array $colors = ['red', 'green', 'blue', 'yellow', 'orange', 'purple'];
    protected int $maxAttempts = 8;

    public function index(Request $request)
    {
        if (!$request->session()->has('secret')) {
            $this->initializeSession($request);
        }

        return view('game', [
            'player_name' => $request->session()->get('player_name', ''),
            'colors' => $this->colors,
            'attempts_left' => $request->session()->get('attempts_left', $this->maxAttempts),
            'history' => $request->session()->get('history', []),
            'game_over' => $request->session()->get('game_over', false),
        ]);
    }

    public function guess(Request $request)
    {
        $payload = $request->validate([
            'guess' => ['required', 'array', 'size:4'],
            'guess.*' => ['required', 'string'],
            'player_name' => ['nullable', 'string', 'max:100'],
        ]);

        $playerName = trim($payload['player_name'] ?? '');
        if ($playerName !== '') {
            $request->session()->put('player_name', $playerName);
        }

        if (!$request->session()->has('secret')) {
            $this->initializeSession($request);
        }

        $gameOver = $request->session()->get('game_over', false);
        $attemptsLeft = $request->session()->get('attempts_left', $this->maxAttempts);

        if ($gameOver || $attemptsLeft <= 0) {
            return response()->json([
                'message' => 'La partida ya terminó. Reinicia para jugar otra vez.',
            ], 400);
        }

        $guess = array_map('strtolower', $payload['guess']);
        if (count(array_diff($guess, $this->colors)) > 0) {
            return response()->json([
                'message' => 'El intento contiene colores no válidos.',
            ], 422);
        }

        $secret = $request->session()->get('secret');
        $exact = 0;
        $colorHits = 0;
        $secretCopy = $secret;
        $guessCopy = $guess;

        foreach ([0, 1, 2, 3] as $index) {
            if ($guessCopy[$index] === $secretCopy[$index]) {
                $exact++;
                $secretCopy[$index] = null;
                $guessCopy[$index] = null;
            }
        }

        foreach ($guessCopy as $color) {
            if ($color === null) {
                continue;
            }

            $matchIndex = array_search($color, $secretCopy, true);
            if ($matchIndex !== false) {
                $colorHits++;
                $secretCopy[$matchIndex] = null;
            }
        }

        $attemptsLeft--;
        $history = $request->session()->get('history', []);
        $history[] = [
            'guess' => $guess,
            'exact' => $exact,
            'color' => $colorHits,
            'created_at' => now()->format('H:i:s'),
        ];

        $win = $exact === 4;
        $gameOver = $win || $attemptsLeft <= 0;

        $request->session()->put('attempts_left', $attemptsLeft);
        $request->session()->put('history', $history);
        $request->session()->put('game_over', $gameOver);

        $message = $win ? '¡Victoria! Adivinaste la combinación secreta.' :
            ($gameOver ? 'Partida terminada. No quedan intentos.' : 'Intento registrado.');

        if ($gameOver && !$request->session()->get('score_saved', false)) {
            $this->saveScore($request, $exact, $attemptsLeft, $win);
        }

        return response()->json([
            'exact' => $exact,
            'color' => $colorHits,
            'gameOver' => $gameOver,
            'win' => $win,
            'message' => $message,
            'attempts_left' => $attemptsLeft,
            'history' => $history,
        ]);
    }

    public function restart(Request $request)
    {
        $this->initializeSession($request);

        return response()->json([
            'message' => 'Partida reiniciada.',
            'attempts_left' => $this->maxAttempts,
            'history' => [],
            'game_over' => false,
        ]);
    }

    public function leaderboard()
    {
        $scores = GameScore::orderBy('score', 'desc')
            ->orderBy('created_at', 'asc')
            ->limit(5)
            ->get(['player_name', 'score', 'attempts_used', 'won', 'created_at']);

        return response()->json($scores);
    }

    protected function saveScore(Request $request, int $exact, int $attemptsLeft, bool $win): void
    {
        $playerName = trim($request->session()->get('player_name', 'Jugador'));
        if ($playerName === '') {
            $playerName = 'Jugador';
        }

        $attemptsUsed = $this->maxAttempts - $attemptsLeft;
        $score = max(0, 100 - ($attemptsUsed * 5) + ($exact * 2));

        GameScore::create([
            'player_name' => $playerName,
            'score' => $score,
            'attempts_used' => $attemptsUsed,
            'won' => $win,
        ]);

        $request->session()->put('score_saved', true);
    }

    protected function initializeSession(Request $request): void
    {
        $request->session()->put([
            'secret' => $this->generateSecret(),
            'attempts_left' => $this->maxAttempts,
            'history' => [],
            'game_over' => false,
            'score_saved' => false,
        ]);
    }

    protected function generateSecret(): array
    {
        $secret = [];
        for ($i = 0; $i < 4; $i++) {
            $secret[] = $this->colors[array_rand($this->colors)];
        }

        return $secret;
    }
}
