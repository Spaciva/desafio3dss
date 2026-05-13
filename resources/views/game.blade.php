<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mastermind de Colores</title>
    <style>
        :root {
            --bg: #0f172a;
            --surface: #111827;
            --surface-alt: #1e293b;
            --text: #e2e8f0;
            --accent: #38bdf8;
            --success: #22c55e;
            --danger: #ef4444;
            --border: #334155;
            --light: #f8fafc;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Inter, system-ui, sans-serif;
            background: linear-gradient(135deg, #020617 0%, #0d1224 100%);
            color: var(--text);
        }

        .page {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            text-align: center;
            margin-bottom: 24px;
        }

        h1 {
            margin: 0;
            font-size: clamp(2rem, 3vw, 3rem);
        }

        .board {
            display: grid;
            gap: 24px;
            grid-template-columns: minmax(320px, 1fr) 320px;
        }

        .panel {
            background: rgba(15, 23, 42, 0.92);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
        }

        .panel h2 {
            margin-top: 0;
        }

        .status-row {
            display: grid;
            gap: 14px;
            margin-bottom: 20px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            font-weight: 600;
        }

        input[type="text"], select {
            width: 100%;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            outline: none;
        }

        button {
            border: none;
            border-radius: 14px;
            background: var(--accent);
            color: #0f172a;
            padding: 12px 18px;
            font-weight: 700;
            cursor: pointer;
            transition: transform .15s ease, background .15s ease;
        }

        button:hover {
            transform: translateY(-1px);
            background: #7dd3fc;
        }

        button:disabled {
            background: #334155;
            cursor: not-allowed;
        }

        .selectors {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .selectors select {
            flex: 1 1 calc(50% - 12px);
        }

        .preview {
            margin-top: 18px;
        }

        .preview-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .preview-cell {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            border: 2px solid var(--border);
            background: var(--surface);
        }

        .history-list, .leaderboard-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 12px;
        }

        .history-item, .leaderboard-item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            background: var(--surface-alt);
            border: 1px solid var(--border);
        }

        .badge {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .badge.success {
            background: rgba(34, 197, 94, 0.15);
            color: #a7f3d0;
        }

        .badge.warning {
            background: rgba(251, 191, 36, 0.15);
            color: #fbbf24;
        }

        .message {
            min-height: 44px;
            padding: 14px 16px;
            border-radius: 14px;
            background: rgba(30, 41, 59, 0.85);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
        }

        .message.success {
            border-color: #16a34a;
            color: #a7f3d0;
        }

        .message.error {
            border-color: #dc2626;
            color: #fecaca;
        }

        .leaderboard-panel {
            display: grid;
            gap: 18px;
        }

        .leaderboard-item span {
            font-weight: 600;
        }

        @media (max-width: 900px) {
            .board {
                grid-template-columns: 1fr;
            }
            .selectors select {
                flex: 1 1 100%;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <header>
            <h1>El desafío de los colores</h1>
            <p>Busca la combinación secreta con un máximo de 8 intentos. Todas las acciones son asíncronas.</p>
        </header>

        <div class="board">
            <div class="panel">
                <div class="status-row">
                    <div class="field">
                        <label for="playerName">Nombre del jugador</label>
                        <input id="playerName" type="text" value="{{ $player_name }}" placeholder="Tu nombre">
                    </div>
                    <div class="field">
                        <label>Intentos restantes</label>
                        <div id="attemptsLeft">{{ $attempts_left }}</div>
                    </div>
                    <div class="field">
                        <label>&nbsp;</label>
                        <button id="restartBtn">Nueva partida</button>
                    </div>
                </div>

                <div class="message" id="statusMessage">Bienvenido al juego. Envía tu primer intento.</div>

                <div class="field">
                    <label>Tu intento</label>
                    <div class="selectors" id="selectors">
                        @for ($i = 0; $i < 4; $i++)
                            <select class="guess-select">
                                @foreach ($colors as $color)
                                    <option value="{{ $color }}">{{ ucfirst($color) }}</option>
                                @endforeach
                            </select>
                        @endfor
                    </div>
                </div>

                <button id="submitGuessBtn">Enviar intento</button>

                <div class="preview">
                    <h2>Previsualización</h2>
                    <div class="preview-grid" id="preview"></div>
                </div>

                <div class="field" style="margin-top:24px;">
                    <h2>Historial de intentos</h2>
                    <ul class="history-list" id="historyList"></ul>
                </div>
            </div>

            <div class="panel leaderboard-panel">
                <h2>Ranking top 5</h2>
                <ol class="leaderboard-list" id="leaderboardList"></ol>
            </div>
        </div>
    </div>

    <script>
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const allowedColors = @json($colors);
        const maxAttempts = {{ $attempts_left }};
        const selectors = Array.from(document.querySelectorAll('.guess-select'));
        const statusMessage = document.getElementById('statusMessage');
        const attemptsLeftDisplay = document.getElementById('attemptsLeft');
        const historyList = document.getElementById('historyList');
        const leaderboardList = document.getElementById('leaderboardList');
        const playerNameInput = document.getElementById('playerName');
        const previewContainer = document.getElementById('preview');
        const submitBtn = document.getElementById('submitGuessBtn');
        const restartBtn = document.getElementById('restartBtn');

        const initialHistory = @json($history);
        let gameOver = {{ $game_over ? 'true' : 'false' }};

        function createPreview() {
            previewContainer.innerHTML = '';
            selectors.forEach(select => {
                const color = select.value;
                const cell = document.createElement('div');
                cell.className = 'preview-cell';
                cell.style.background = color;
                previewContainer.appendChild(cell);
            });
        }

        function updateHistory(items) {
            historyList.innerHTML = '';
            items.slice().reverse().forEach(item => {
                const li = document.createElement('li');
                li.className = 'history-item';
                li.innerHTML = `
                    <div><strong>${item.created_at}</strong><br>${item.guess.map(c => c.charAt(0).toUpperCase() + c.slice(1)).join(' | ')}</div>
                    <div class="badge ${item.exact === 4 ? 'success' : 'warning'}">${item.exact} exactos, ${item.color} color</div>
                `;
                historyList.appendChild(li);
            });
        }

        function showMessage(text, type = 'info') {
            statusMessage.textContent = text;
            statusMessage.className = 'message';
            if (type === 'success') statusMessage.classList.add('success');
            if (type === 'error') statusMessage.classList.add('error');
        }

        function disableControls(value) {
            selectors.forEach(select => select.disabled = value);
            submitBtn.disabled = value;
        }

        function getGuess() {
            return selectors.map(select => select.value);
        }

        async function refreshLeaderboard() {
            try {
                const response = await fetch('/leaderboard');
                const data = await response.json();
                leaderboardList.innerHTML = '';
                if (!Array.isArray(data) || data.length === 0) {
                    leaderboardList.innerHTML = '<li class="leaderboard-item">No hay resultados aún.</li>';
                    return;
                }
                data.forEach((score, index) => {
                    const li = document.createElement('li');
                    li.className = 'leaderboard-item';
                    li.innerHTML = `
                        <div>${index + 1}. ${score.player_name}</div>
                        <div><span>${score.score}</span> pts</div>
                    `;
                    leaderboardList.appendChild(li);
                });
            } catch (error) {
                console.warn('Error cargando ranking', error);
            }
        }

        async function postGuess() {
            if (gameOver) {
                showMessage('La partida terminó. Reinicia para jugar otra vez.', 'error');
                return;
            }

            const payload = {
                guess: getGuess(),
                player_name: playerNameInput.value.trim(),
            };

            try {
                const response = await fetch('/guess', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify(payload),
                });

                if (!response.ok) {
                    const err = await response.json();
                    showMessage(err.message || 'Error al procesar el intento.', 'error');
                    return;
                }

                const result = await response.json();
                attemptsLeftDisplay.textContent = result.attempts_left;
                updateHistory(result.history);
                gameOver = result.gameOver;
                if (result.win) {
                    showMessage(result.message, 'success');
                } else if (result.gameOver) {
                    showMessage(result.message, 'error');
                } else {
                    showMessage(result.message, 'info');
                }

                if (gameOver) {
                    disableControls(true);
                    await refreshLeaderboard();
                }
            } catch (error) {
                showMessage('Error en la conexión. Intenta de nuevo.', 'error');
            }
        }

        async function restartGame() {
            try {
                const response = await fetch('/restart', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                });
                const result = await response.json();
                gameOver = result.game_over;
                attemptsLeftDisplay.textContent = result.attempts_left;
                updateHistory(result.history);
                disableControls(false);
                showMessage(result.message, 'success');
            } catch (error) {
                showMessage('No se pudo reiniciar la partida.', 'error');
            }
        }

        selectors.forEach(select => {
            select.addEventListener('change', createPreview);
        });

        submitBtn.addEventListener('click', postGuess);
        restartBtn.addEventListener('click', restartGame);

        createPreview();
        updateHistory(initialHistory);
        refreshLeaderboard();
        setInterval(refreshLeaderboard, 30000);

        if ({{ $game_over ? 'true' : 'false' }}) {
            disableControls(true);
        }
    </script>
</body>
</html>
