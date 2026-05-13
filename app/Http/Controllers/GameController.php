<?php

namespace App\Http\Controllers;

use App\Models\Ranking;
use Illuminate\Http\Request;

class GameController extends Controller
{
    protected array $colors = ['red', 'green', 'blue', 'yellow', 'orange', 'purple'];
    protected int $maxAttempts = 8;

    public function index(Request $request)
    {
        if (!$request->session()->has('secret')) {
            $this->initializeSession($request);
        }

        return view('welcome', [
            'player_name' => $request->session()->get('player_name', ''),
            'colors' => $this->colors,
            'attempts_left' => $request->session()->get('attempts_left', $this->maxAttempts),
            'history' => $request->session()->get('history', []),
            'game_over' => $request->session()->get('game_over', false),
        ]);
    }

    public function makeGuess(Request $request)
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
        $color = 0;
        $secretCopy = $secret;
        $guessCopy = $guess;

        foreach ([0, 1, 2, 3] as $index) {
            if ($guessCopy[$index] === $secretCopy[$index]) {
                $exact++;
                $secretCopy[$index] = null;
                $guessCopy[$index] = null;
            }
        }

        foreach ($guessCopy as $colorGuess) {
            if ($colorGuess === null) {
                continue;
            }

            $matchIndex = array_search($colorGuess, $secretCopy, true);
            if ($matchIndex !== false) {
                $color++;
                $secretCopy[$matchIndex] = null;
            }
        }

        $attemptsLeft--;
        $history = $request->session()->get('history', []);
        $history[] = [
            'guess' => $guess,
            'exact' => $exact,
            'color' => $color,
            'created_at' => now()->format('H:i:s'),
        ];

        $win = $exact === 4;
        $gameOver = $win || $attemptsLeft <= 0;

        $request->session()->put('attempts_left', $attemptsLeft);
        $request->session()->put('history', $history);
        $request->session()->put('game_over', $gameOver);

        $message = $win ? '¡Ganaste! Adivinaste la combinación secreta.' :
            ($gameOver ? 'Juego terminado. Ya no quedan intentos.' : 'Intento registrado.');

        if ($win) {
            $this->saveRanking($request, $attemptsLeft, $exact);
        }

        return response()->json([
            'exact' => $exact,
            'color' => $color,
            'gameOver' => $gameOver,
            'win' => $win,
            'message' => $message,
            'attempts_left' => $attemptsLeft,
            'history' => $history,
        ]);
    }

    public function reset(Request $request)
    {
        $this->initializeSession($request);

        return response()->json([
            'message' => 'Partida reiniciada.',
            'attempts_left' => $this->maxAttempts,
            'history' => [],
            'game_over' => false,
        ]);
    }

    public function ranking()
    {
        $ranking = Ranking::orderBy('puntos', 'desc')
            ->orderBy('created_at', 'asc')
            ->limit(5)
            ->get(['nombre', 'intentos', 'puntos']);

        return response()->json($ranking);
    }

    protected function saveRanking(Request $request, int $attemptsLeft, int $exact): void
    {
        $playerName = trim($request->session()->get('player_name', 'Jugador'));
        if ($playerName === '') {
            $playerName = 'Jugador';
        }

        $attemptsUsed = $this->maxAttempts - $attemptsLeft;
        $points = max(0, 100 - ($attemptsUsed * 5) + ($exact * 2));

        Ranking::create([
            'nombre' => $playerName,
            'intentos' => $attemptsUsed,
            'puntos' => $points,
        ]);
    }

    protected function initializeSession(Request $request): void
    {
        $request->session()->put([
            'secret' => $this->generateSecret(),
            'attempts_left' => $this->maxAttempts,
            'history' => [],
            'game_over' => false,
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
