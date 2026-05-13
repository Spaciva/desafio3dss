<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mastermind Express</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        :root {
            --bg: #08121f;
            --card: rgba(255,255,255,0.04);
            --card-border: rgba(148,163,184,0.18);
            --text: #e2e8f0;
            --muted: #94a3b8;
            --success: #22c55e;
            --warning: #facc15;
            --danger: #ef4444;
            --accent: #38bdf8;
            --surface: #0f172a;
            --surface-strong: #111827;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: Inter, system-ui, sans-serif; background: radial-gradient(circle at top, #1e293b 0%, #020617 60%); color: var(--text); }
        .page { width: min(1200px, calc(100% - 32px)); margin: 0 auto; padding: 24px 0; }
        .header { display: grid; gap: 12px; text-align: center; margin-bottom: 24px; }
        .header h1 { margin: 0; font-size: clamp(2rem, 4vw, 3.5rem); letter-spacing: -0.04em; }
        .header p { margin: 0; color: var(--muted); font-size: 1rem; }
        .layout { display: grid; gap: 24px; grid-template-columns: 1.7fr 1fr; }
        .panel { background: var(--card); border: 1px solid var(--card-border); border-radius: 24px; padding: 26px; backdrop-filter: blur(18px); }
        .panel h2 { margin-top: 0; font-size: 1.25rem; }
        .field { display: grid; gap: 10px; margin-bottom: 18px; }
        .field label { font-size: 0.95rem; color: var(--muted); }
        .field input[type="text"] { width: 100%; border-radius: 16px; border: 1px solid rgba(148,163,184,0.18); background: rgba(15,23,42,0.94); color: var(--text); padding: 14px 16px; font-size: 1rem; }
        .button { border: none; border-radius: 16px; padding: 14px 18px; font-weight: 700; cursor: pointer; transition: transform .15s ease, background .2s ease; }
        .button:hover { transform: translateY(-1px); }
        .button.primary { background: linear-gradient(135deg, #38bdf8, #2563eb); color: #020617; }
        .button.secondary { background: rgba(148,163,184,0.12); color: var(--text); }
        .button.danger { background: #ef4444; color: white; }
        .button:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }
        .status { border-radius: 18px; padding: 16px; border: 1px solid rgba(148,163,184,0.16); color: var(--text); background: rgba(15,23,42,0.8); min-height: 64px; display: flex; align-items: center; justify-content: center; text-align: center; }
        .status.info { color: #93c5fd; }
        .status.success { color: #bbf7d0; background: rgba(16,185,129,0.1); border-color: rgba(34,197,94,0.22); }
        .status.error { color: #fecaca; background: rgba(239,68,68,0.12); border-color: rgba(239,68,68,0.22); }
        .board { display: grid; gap: 18px; }
        .slot-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
        .slot { border-radius: 18px; border: 1px solid rgba(148,163,184,0.18); background: rgba(15,23,42,0.8); min-height: 84px; display: grid; place-items: center; cursor: pointer; transition: border-color .2s ease, transform .15s ease; }
        .slot:hover { transform: translateY(-1px); }
        .slot.selected { border-color: #38bdf8; box-shadow: 0 0 0 4px rgba(56,189,248,0.12); }
        .slot-label { font-size: 0.75rem; color: var(--muted); margin-bottom: 6px; }
        .peg { width: 44px; height: 44px; border-radius: 999px; border: 2px solid rgba(148,163,184,0.18); background: #0f172a; box-shadow: inset 0 0 0 1px rgba(255,255,255,0.08); }
        .palette { display: grid; gap: 12px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .palette-button { border: 1px solid rgba(148,163,184,0.18); border-radius: 16px; min-height: 54px; display: grid; place-items: center; cursor: pointer; color: var(--text); font-weight: 700; transition: transform .15s ease, border-color .2s ease; }
        .palette-button:hover { transform: translateY(-1px); border-color: #38bdf8; }
        .palette-button.selected { border-color: #38bdf8; box-shadow: 0 0 0 4px rgba(56,189,248,0.12); }
        .palette-color { width: 22px; height: 22px; border-radius: 999px; margin-right: 10px; border: 1px solid rgba(255,255,255,0.12); }
        .history-list, .ranking-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 12px; }
        .history-item, .ranking-item { border-radius: 18px; background: rgba(15,23,42,0.9); border: 1px solid rgba(148,163,184,0.16); padding: 16px; }
        .history-row, .ranking-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .badge { display: inline-flex; gap: 6px; align-items: center; padding: 6px 12px; border-radius: 999px; background: rgba(56,189,248,0.12); color: #bfdbfe; font-size: 0.9rem; }
        .legend { display: flex; align-items: center; gap: 10px; color: var(--muted); font-size: 0.95rem; }
        .legend span { display: inline-flex; align-items: center; gap: 8px; }
        .circle { width: 12px; height: 12px; border-radius: 999px; display: inline-block; }
        .empty-state { color: var(--muted); font-size: 0.95rem; }
        @media (max-width: 920px) { .layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <main class="page">
        <section class="header">
            <h1>Mastermind Express</h1>
            <p>Descubre la combinaci�n secreta de 4 colores y guarda tu puntaje en el ranking.</p>
        </section>

        <section class="layout">
            <article class="panel">
                <h2>Juego</h2>
                <div class="field">
                    <label for="playerName">Nombre del jugador</label>
                    <input id="playerName" type="text" value="{{ $player_name }}" placeholder="Ingresa tu nombre">
                </div>
                <div class="field">
                    <div class="legend">
                        <span>Intentos restantes: <strong id="attemptsLeft">{{ $attempts_left }}</strong></span>
                        <span>Juego: <strong id="gameStatus">{{ $game_over ? 'Finalizado' : 'Activo' }}</strong></span>
                    </div>
                </div>
                <div class="status info" id="statusMessage">Selecciona los colores para cada posición y haz tu intento.</div>

                <div class="board">
                    <div class="field">
                        <label>Casillas de intento</label>
                        <div class="slot-row" id="slotRow">
                            @for ($i = 0; $i < 4; $i++)
                                <button type="button" class="slot" data-index="{{ $i }}">
                                    <span class="slot-label">Posición {{ $i + 1 }}</span>
                                    <span class="peg" id="slotPeg{{ $i }}"></span>
                                </button>
                            @endfor
                        </div>
                    </div>

                    <div class="field">
                        <label>Paleta de colores</label>
                        <div class="palette" id="palette">
                            @foreach ($colors as $color)
                                <button type="button" class="palette-button" data-color="{{ $color }}">
                                    <span class="palette-color" style="background: {{ $color }}"></span>
                                    {{ ucfirst($color) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="field" style="display:grid; gap:12px; grid-template-columns: 1fr 1fr;">
                        <button type="button" class="button primary" id="sendGuess">Enviar intento</button>
                        <button type="button" class="button secondary" id="resetGame">Nueva partida</button>
                    </div>
                </div>

                <div class="field">
                    <h2>Historial de intentos</h2>
                    <ul class="history-list" id="historyList">
                        <li class="history-item empty-state">Aún no hay intentos.</li>
                    </ul>
                </div>
            </article>

            <aside class="panel">
                <h2>Ranking top 5</h2>
                <ul class="ranking-list" id="rankingList">
                    <li class="ranking-item empty-state">El ranking se carga automáticamente.</li>
                </ul>
                <div class="field">
                    <h2>Cómo jugar</h2>
                    <p class="empty-state">El objetivo es adivinar la combinación secreta de 4 colores. Cada intento te dará pistas:</p>
                    <div class="legend"><span><span class="circle" style="background:#22c55e"></span> Exactos</span><span><span class="circle" style="background:#facc15"></span> Color</span></div>
                </div>
            </aside>
        </section>
    </main>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const baseUrl = '{{ url('') }}';
        const slotButtons = Array.from(document.querySelectorAll('.slot'));
        const paletteButtons = Array.from(document.querySelectorAll('.palette-button'));
        const statusMessage = document.getElementById('statusMessage');
        const attemptsLeft = document.getElementById('attemptsLeft');
        const historyList = document.getElementById('historyList');
        const rankingList = document.getElementById('rankingList');
        const playerName = document.getElementById('playerName');
        const sendGuess = document.getElementById('sendGuess');
        const resetButton = document.getElementById('resetGame');
        const gameStatus = document.getElementById('gameStatus');
        const slotPegs = Array.from({ length: 4 }, (_, index) => document.getElementById(`slotPeg${index}`));

        const colors = @json($colors);
        const history = @json($history);
        let selectedSlot = 0;
        let slots = ['red', 'green', 'blue', 'yellow'];
        let gameOver = {{ $game_over ? 'true' : 'false' }};

        function updateSlotDisplay() {
            slotButtons.forEach((button, index) => {
                const color = slots[index] || colors[0];
                button.classList.toggle('selected', index === selectedSlot);
                slotPegs[index].style.background = color;
            });
        }

        function updatePaletteSelection(color) {
            paletteButtons.forEach(button => {
                button.classList.toggle('selected', button.dataset.color === color);
            });
        }

        function setMessage(text, type = 'info') {
            statusMessage.textContent = text;
            statusMessage.className = `status ${type}`;
        }

        function selectSlot(index) {
            selectedSlot = index;
            updateSlotDisplay();
        }

        function pickColor(color) {
            slots[selectedSlot] = color;
            updateSlotDisplay();
            updatePaletteSelection(color);
        }

        function updateHistory(items) {
            historyList.innerHTML = '';
            if (!items.length) {
                historyList.innerHTML = '<li class="history-item empty-state">A�n no hay intentos.</li>';
                return;
            }
            items.slice().reverse().forEach(item => {
                const li = document.createElement('li');
                li.className = 'history-item';
                li.innerHTML = `
                    <div class="history-row">
                        <span><strong>${item.created_at}</strong></span>
                        <span class="badge">${item.exact} exactos</span>
                        <span class="badge">${item.color} color</span>
                    </div>
                    <div>${item.guess.map(c => c.charAt(0).toUpperCase() + c.slice(1)).join(' • ')}</div>
                `;
                historyList.appendChild(li);
            });
        }

        function updateRanking(items) {
            rankingList.innerHTML = '';
            if (!items.length) {
                rankingList.innerHTML = '<li class="ranking-item empty-state">No hay resultados todav�a.</li>';
                return;
            }
            items.forEach((row, index) => {
                const li = document.createElement('li');
                li.className = 'ranking-item';
                li.innerHTML = `
                    <div class="ranking-row">
                        <span>${index + 1}. ${row.nombre}</span>
                        <span class="badge">${row.puntos} pts</span>
                    </div>
                    <div>Intentos: ${row.intentos}</div>
                `;
                rankingList.appendChild(li);
            });
        }

        function getGuess() {
            return slots.map(color => color || colors[0]);
        }

        async function sendAttempt() {
            if (gameOver) {
                setMessage('La partida ya terminó. Reinicia para comenzar otra.', 'error');
                return;
            }
            const payload = { guess: getGuess(), player_name: playerName.value.trim() };
            try {
                const response = await fetch(`${baseUrl}/guess`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });
                const result = await response.json();
                if (!response.ok) {
                    setMessage(result.message || 'Error al procesar el intento.', 'error');
                    return;
                }
                attemptsLeft.textContent = result.attempts_left;
                updateHistory(result.history);
                gameOver = result.gameOver;
                gameStatus.textContent = gameOver ? 'Finalizado' : 'Activo';
                setMessage(result.message, result.win ? 'success' : gameOver ? 'error' : 'info');
                if (gameOver) {
                    disableControls(true);
                    loadRanking();
                }
            } catch (error) {
                setMessage('Error de conexión. Intenta de nuevo.', 'error');
            }
        }

        async function loadRanking() {
            try {
                const response = await fetch(`${baseUrl}/ranking`);
                const result = await response.json();
                updateRanking(result);
            } catch (error) {
                console.warn('No se pudo cargar el ranking', error);
            }
        }

        async function resetMatch() {
            try {
                const response = await fetch(`${baseUrl}/reset`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                const result = await response.json();
                attemptsLeft.textContent = result.attempts_left;
                updateHistory(result.history);
                gameOver = result.game_over;
                gameStatus.textContent = 'Activo';
                setMessage(result.message, 'success');
                disableControls(false);
                loadRanking();
            } catch (error) {
                setMessage('No se pudo reiniciar la partida.', 'error');
            }
        }

        function disableControls(value) {
            sendGuess.disabled = value;
            paletteButtons.forEach(button => button.disabled = value);
            slotButtons.forEach(button => button.disabled = value);
        }

        slotButtons.forEach(button => {
            button.addEventListener('click', () => selectSlot(Number(button.dataset.index)));
        });

        paletteButtons.forEach(button => {
            button.addEventListener('click', () => pickColor(button.dataset.color));
        });

        sendGuess.addEventListener('click', sendAttempt);
        resetButton.addEventListener('click', resetMatch);

        updateSlotDisplay();
        updateHistory(history);
        loadRanking();

        if (gameOver) {
            disableControls(true);
            setMessage('La partida ya terminó. Reinicia para comenzar otra.', 'error');
        }
    </script>
</body>
</html>
