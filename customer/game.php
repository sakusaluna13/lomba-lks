
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$page_title = 'Game KALA-RASA';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="game-page">

    <div class="game-heading">
        <div>
            <span class="game-label">MINI GAME KALA-RASA</span>
            <h2>Slingshot Adventure!</h2>
            <p>Tarik katapel, bidik target, dan menangkan voucher diskon!</p>
        </div>

        <div class="game-trophy">
            🏆
        </div>
    </div>

    <div class="game-stats">
        <div class="stat-card">
            <span>⭐ Skor</span>
            <strong id="score">0</strong>
        </div>

        <div class="stat-card">
            <span>🎯 Tembakan</span>
            <strong id="shots">5</strong>
        </div>

        <div class="stat-card">
            <span>🏆 Target</span>
            <strong id="targets">0/5</strong>
        </div>
    </div>

    <div class="game-container">

        <div class="game-toolbar">
            <span id="level-name">LEVEL 1 - PEMULA</span>
            <span id="game-message">Siap bermain?</span>
        </div>

        <div class="game-canvas-wrapper">
            <canvas id="gameCanvas" width="1000" height="550">
                Browser kamu tidak mendukung Canvas.
            </canvas>
        </div>

        <div class="game-controls">
            <div class="game-instruction">
                <span>🕹️</span>
                <div>
                    <strong>Cara bermain</strong>
                    <p>
                        Tarik bola dari katapel ke arah berlawanan,
                        lalu lepaskan untuk menghancurkan target!
                    </p>
                </div>
            </div>

            <button type="button" id="startGame" class="btn-game">
                ▶ Mulai Bermain
            </button>

            <button type="button" id="resetGame" class="btn-reset">
                ↻ Ulangi
            </button>
        </div>

    </div>

    <div class="game-reward" id="rewardPanel" style="display:none;">
        <div class="reward-icon">🎉</div>
        <h3>Selamat! Kamu Menang!</h3>
        <p id="rewardDescription">
            Kamu berhasil menyelesaikan tantangan!
        </p>
        <div id="rewardResult"></div>
    </div>

    <div class="game-tips">
        <h5>💡 Tips Bermain</h5>
        <ul>
            <li>Tarik katapel lebih jauh untuk menghasilkan tembakan lebih kuat.</li>
            <li>Bidik bagian bawah tumpukan agar target mudah roboh.</li>
            <li>Gunakan tembakan dengan cermat karena kesempatan terbatas.</li>
        </ul>
    </div>

</div>

<link rel="stylesheet"
      href="<?= e(base_url('assets/css/game.css')) ?>">

<script>
const GAME_CONFIG = {
    csrfToken: <?= json_encode(csrf_token()) ?>,
    rewardUrl: <?= json_encode(base_url('process/proses_hadiah_game.php')) ?>
};
</script>

<script src="<?= e(base_url('assets/js/game.js')) ?>"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
