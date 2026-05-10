<?php
/**
 * FunTech 社群網站 - 遊戲列表頁面
 * 從資料庫取得遊戲清單並讀取各遊戲的 game.json 設定顯示
 */

require_once 'config.php';
require_once 'session.php';

// 從資料庫取得遊戲列表
$stmt = $conn->prepare("SELECT * FROM games ORDER BY id ASC");
$stmt->execute();
$gamesResult = $stmt->get_result();
$games = [];

while ($game = $gamesResult->fetch_assoc()) {
    // 讀取各遊戲的 game.json 設定檔
    $jsonPath = "games/{$game['game_folder']}/game.json";

    if (file_exists($jsonPath)) {
        $jsonContent = file_get_contents($jsonPath);
        $gameConfig  = json_decode($jsonContent, true);
        $game['config'] = $gameConfig;
    } else {
        $game['config'] = null;
    }

    $games[] = $game;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>遊戲 - FunTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- 遊戲列表頁根容器 -->
    <div id="games">
        <!-- 頁首導覽列 -->
        <header class="site-header">
            <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
                <div class="container">
                    <div class="brand">
                        <a class="navbar-brand brand-link" href="index.php">
                            <img src="images/logo.png" alt="FunTech Logo" height="40"
                                 class="d-inline-block align-top me-2" onerror="this.style.display='none'">
                            <span class="fw-bold">FunTech</span>
                        </a>
                    </div>

                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarNav">
                        <nav class="main-nav navbar-nav me-auto">
                            <a class="nav-link home-link" href="index.php">首頁</a>
                            <a class="nav-link games-link active" href="games.php">遊戲</a>
                            <a class="nav-link friends-link" href="friends.php">好友</a>
                        </nav>

                        <div class="user-area navbar-nav">
                            <?php if (isLoggedIn()): ?>
                                <span class="nav-link user-badge">
                                    <?php if (getCurrentUserAvatar()): ?>
                                        <img src="<?php echo htmlspecialchars(getCurrentUserAvatar()); ?>"
                                             alt="Avatar" class="rounded-circle me-2"
                                             style="width:30px;height:30px;object-fit:cover;">
                                    <?php endif; ?>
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

        <!-- 主要內容 -->
        <main class="container my-5">
            <h1 class="mb-4">遊戲大廳</h1>

            <!-- 遊戲列表容器 -->
            <section class="game-list">
                <div class="row g-4">
                    <?php if (!empty($games)): ?>
                        <?php foreach ($games as $game): ?>
                            <!-- 遊戲卡片 -->
                            <div class="col-md-4">
                                <div class="game-item card h-100 shadow-sm">
                                    <!-- 遊戲封面圖 -->
                                    <img src="<?php echo $game['cover_image'] ? 'images/games/'.$game['cover_image'] : 'images/game-default.png'; ?>"
                                         class="game-cover card-img-top"
                                         alt="<?php echo htmlspecialchars($game['title']); ?>"
                                         style="height:200px;object-fit:cover;"
                                         onerror="this.src='images/game-default.png'">

                                    <div class="card-body d-flex flex-column">
                                        <!-- 遊戲名稱 -->
                                        <h3 class="game-title card-title h5">
                                            <?php echo htmlspecialchars($game['title']); ?>
                                        </h3>

                                        <!-- 遊戲簡介 -->
                                        <p class="game-description card-text text-muted small flex-grow-1">
                                            <?php echo htmlspecialchars($game['description']); ?>
                                        </p>

                                        <!-- 開始遊戲連結 -->
                                        <a href="game_play.php?id=<?php echo $game['id']; ?>"
                                           class="play-game-link btn btn-primary mt-auto">
                                            ▶ 開始遊戲
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <p class="text-muted">目前尚無可用遊戲</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>

        <!-- 頁尾 -->
        <footer class="bg-light py-4 mt-5">
            <div class="container text-center">
                <p class="text-muted mb-0">&copy; 2024 FunTech 社群網站. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
