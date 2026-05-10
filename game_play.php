<?php
/**
 * FunTech 社群網站 - 遊戲內容頁面
 * 載入遊戲 iframe 並顯示排行榜資料
 */

require_once 'config.php';
require_once 'session.php';

// 取得遊戲 ID
$gameId = intval($_GET['id'] ?? 0);

// 從資料庫取得遊戲資訊
$stmt = $conn->prepare("SELECT * FROM games WHERE id = ?");
$stmt->bind_param("i", $gameId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: games.php');
    exit;
}

$game = $result->fetch_assoc();
$stmt->close();

// 讀取該遊戲的 game.json 設定
$jsonPath  = "games/{$game['game_folder']}/game.json";
$gameConfig = null;

if (file_exists($jsonPath)) {
    $jsonContent = file_get_contents($jsonPath);
    $gameConfig  = json_decode($jsonContent, true);
}

// 取得排行榜欄位（來自 game.json）
$scoreColumns = $gameConfig['score']['columns'] ?? [];
$pullUrl      = $gameConfig['score']['pullUrl']  ?? '';
$entryUrl     = $gameConfig['entry']['url']      ?? '';
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($game['title']); ?> - FunTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- 遊戲內容頁根容器 -->
    <div id="game-play">
        <!-- 頁首導覽列 -->
        <header class="site-header">
            <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
                <div class="container-fluid">
                    <div class="brand">
                        <a class="navbar-brand brand-link" href="index.php">
                            <span class="fw-bold">FunTech</span>
                        </a>
                    </div>

                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarNav">
                        <nav class="main-nav navbar-nav me-auto">
                            <a class="nav-link home-link" href="index.php">首頁</a>
                            <a class="nav-link games-link" href="games.php">遊戲</a>
                            <a class="nav-link friends-link" href="friends.php">好友</a>
                        </nav>

                        <div class="user-area navbar-nav">
                            <?php if (isLoggedIn()): ?>
                                <span class="nav-link user-badge">
                                    <?php echo htmlspecialchars(getCurrentUsername()); ?>
                                </span>
                                <a class="nav-link profile-link" href="profile.php?id=<?php echo getCurrentUserId(); ?>">個人頁面</a>
                                <a class="nav-link logout-link" href="logout.php">登出</a>
                            <?php else: ?>
                                <a class="nav-link login-link" href="login.php">登入</a>
                                <a class="nav-link register-link" href="register.php">註冊</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <!-- 麵包屑 -->
        <div class="container-fluid mt-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="games.php">遊戲大廳</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($game['title']); ?></li>
                </ol>
            </nav>
        </div>

        <!-- 遊戲名稱 -->
        <div class="container-fluid px-4">
            <h1 class="current-game-title h3 mb-3">
                <?php echo htmlspecialchars($game['title']); ?>
            </h1>
        </div>

        <!-- 遊戲主體 + 排行榜（並排） -->
        <div class="container-fluid px-4 pb-4">
            <div class="row g-3">
                <!-- 遊戲區域 -->
                <div class="col-lg-9">
                    <section class="game-area card" style="height:600px;">
                        <?php if ($entryUrl): ?>
                            <!-- 透過 iframe 載入遊戲 -->
                            <iframe class="game-frame w-100 h-100 border-0 rounded"
                                    src="<?php echo htmlspecialchars($entryUrl); ?>"
                                    title="<?php echo htmlspecialchars($game['title']); ?>"
                                    allowfullscreen>
                            </iframe>
                        <?php else: ?>
                            <div class="card-body d-flex align-items-center justify-content-center text-muted">
                                <p>遊戲尚未設定入口</p>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <!-- 排行榜區域 -->
                <div class="col-lg-3">
                    <aside class="game-leaderboard card h-100">
                        <div class="card-body">
                            <h2 class="leaderboard-title h5 border-bottom pb-2 mb-3">🏆 排行榜</h2>

                            <!-- 排行榜資料（由 JS 動態載入） -->
                            <div id="leaderboardContent">
                                <div class="text-center py-3">
                                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                                        <span class="visually-hidden">載入中...</span>
                                    </div>
                                    <p class="text-muted small mt-2 mb-0">載入排行榜資料...</p>
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        /**
         * 排行榜資料設定（由 PHP 傳入）
         * pullUrl     : 分數 API 網址
         * scoreColumns: 欄位名稱陣列（對應 API 回傳 JSON 的 key）
         */
        const PULL_URL      = <?php echo json_encode($pullUrl); ?>;
        const SCORE_COLUMNS = <?php echo json_encode($scoreColumns); ?>;

        /**
         * 從排行榜 API 取得資料並渲染
         */
        async function loadLeaderboard() {
            const container = document.getElementById('leaderboardContent');

            // 若未設定 pullUrl，顯示提示
            if (!PULL_URL) {
                container.innerHTML = '<p class="text-muted small">此遊戲尚未設定排行榜</p>';
                return;
            }

            try {
                const res  = await fetch(PULL_URL);
                const data = await res.json();

                // 若無資料
                if (!Array.isArray(data) || data.length === 0) {
                    container.innerHTML =
                        '<p class="text-muted small text-center">目前尚無分數紀錄</p>';
                    return;
                }

                // 產生排行榜 HTML
                let html = '';
                data.forEach((record, idx) => {
                    html += `
                        <div class="leaderboard-item d-flex align-items-start py-2 border-bottom">
                            <!-- 名次 -->
                            <span class="player-rank badge me-2 flex-shrink-0
                                ${idx === 0 ? 'bg-warning text-dark' :
                                  idx === 1 ? 'bg-secondary' :
                                  idx === 2 ? 'bg-danger'    : 'bg-light text-dark'}"
                                  style="min-width:28px;font-size:.85rem;">
                                ${idx + 1}
                            </span>
                            <!-- 動態欄位 -->
                            <div class="flex-grow-1 small">`;

                    // 依 game.json 定義的 columns 依序顯示
                    SCORE_COLUMNS.forEach(col => {
                        if (record[col] !== undefined) {
                            html += `<div><span class="text-muted">${col}：</span><strong>${record[col]}</strong></div>`;
                        }
                    });

                    html += `       </div>
                        </div>`;
                });

                container.innerHTML = html;

            } catch (err) {
                // API 呼叫失敗時顯示提示
                container.innerHTML =
                    '<p class="text-danger small">排行榜載入失敗，請稍後再試</p>';
                console.error('排行榜 API 錯誤:', err);
            }
        }

        // 頁面載入後取得排行榜，並每 30 秒自動刷新
        loadLeaderboard();
        setInterval(loadLeaderboard, 30000);
    </script>
</body>
</html>
