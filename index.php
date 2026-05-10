<?php
/**
 * FunTech 社群網站 - 首頁
 * 顯示文章列表和通知公告
 */

require_once 'config.php';
require_once 'session.php';

// 取得文章列表（最新10筆）
$articlesQuery = "SELECT a.*, u.username, u.avatar 
                  FROM articles a 
                  JOIN users u ON a.user_id = u.id 
                  ORDER BY a.created_at DESC 
                  LIMIT 10";
$articlesResult = $conn->query($articlesQuery);

// 取得通知列表（最新5筆）
$notificationsQuery = "SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5";
$notificationsResult = $conn->query($notificationsQuery);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FunTech 社群網站</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- 首頁根容器 -->
    <div id="home">
        <!-- 頁首導覽列 -->
        <header class="site-header">
            <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
                <div class="container">
                    <!-- Logo 品牌 -->
                    <div class="brand">
                        <a class="navbar-brand brand-link" href="index.php">
                            <img src="images/logo.png" alt="FunTech Logo" height="40" class="d-inline-block align-top me-2" onerror="this.style.display='none'">
                            <span class="fw-bold">FunTech</span>
                        </a>
                    </div>
                    
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <!-- 主要導覽列 -->
                        <nav class="main-nav navbar-nav me-auto">
                            <a class="nav-link home-link active" href="index.php">首頁</a>
                            <a class="nav-link games-link" href="games.php">遊戲</a>
                            <a class="nav-link friends-link" href="friends.php">好友</a>
                        </nav>
                        
                        <!-- 使用者區域 -->
                        <div class="user-area navbar-nav">
                            <?php if (isLoggedIn()): ?>
                                <!-- 已登入狀態 -->
                                <span class="nav-link user-badge">
                                    <?php if (getCurrentUserAvatar()): ?>
                                        <img src="<?php echo htmlspecialchars(getCurrentUserAvatar()); ?>" 
                                             alt="Avatar" class="rounded-circle me-2" 
                                             style="width: 30px; height: 30px; object-fit: cover;">
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars(getCurrentUsername()); ?>
                                </span>
                                <a class="nav-link profile-link" href="profile.php?id=<?php echo getCurrentUserId(); ?>">個人頁面</a>
                                <a class="nav-link logout-link" href="logout.php">登出</a>
                            <?php else: ?>
                                <!-- 未登入狀態 -->
                                <a class="nav-link login-link" href="login.php">登入</a>
                                <a class="nav-link register-link" href="register.php">註冊</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <!-- 主要內容區 -->
        <main class="container my-5">
            <div class="row">
                <!-- 文章列表區（左側） -->
                <div class="col-lg-8">
                    <section class="articles">
                        <h2 class="mb-4">最新文章</h2>
                        
                        <?php if ($articlesResult && $articlesResult->num_rows > 0): ?>
                            <?php while ($article = $articlesResult->fetch_assoc()): ?>
                                <!-- 文章項目 -->
                                <article class="article-item card mb-3">
                                    <div class="card-body">
                                        <!-- 文章作者資訊 -->
                                        <div class="d-flex align-items-center mb-2">
                                            <?php if ($article['avatar']): ?>
                                                <img src="<?php echo htmlspecialchars($article['avatar']); ?>" 
                                                     alt="Avatar" class="rounded-circle me-2" 
                                                     style="width: 32px; height: 32px; object-fit: cover;">
                                            <?php endif; ?>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($article['username']); ?>
                                            </small>
                                        </div>
                                        
                                        <!-- 文章標題 -->
                                        <h3 class="article-title h5">
                                            <?php echo htmlspecialchars($article['title']); ?>
                                        </h3>
                                        
                                        <!-- 發佈日期 -->
                                        <time class="article-date text-muted small d-block mb-2" 
                                              datetime="<?php echo $article['created_at']; ?>">
                                            <?php echo date('Y-m-d H:i', strtotime($article['created_at'])); ?>
                                        </time>
                                        
                                        <!-- 文章摘要 -->
                                        <p class="article-excerpt">
                                            <?php 
                                            $excerpt = $article['excerpt'] ?: mb_substr(strip_tags($article['content']), 0, 150);
                                            echo htmlspecialchars($excerpt); 
                                            ?>...
                                        </p>
                                        
                                        <!-- 閱讀更多連結 -->
                                        <a href="article.php?id=<?php echo $article['id']; ?>" 
                                           class="article-readmore btn btn-sm btn-outline-primary">
                                            閱讀更多
                                        </a>
                                    </div>
                                </article>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">目前尚無文章</p>
                        <?php endif; ?>
                    </section>
                </div>
                
                <!-- 通知公告區（右側） -->
                <div class="col-lg-4">
                    <aside class="notifications">
                        <h2 class="mb-4">通知 / 公告</h2>
                        
                        <?php if ($notificationsResult && $notificationsResult->num_rows > 0): ?>
                            <?php while ($notification = $notificationsResult->fetch_assoc()): ?>
                                <!-- 通知項目 -->
                                <div class="notification-item card mb-3">
                                    <div class="card-body">
                                        <!-- 通知標題 -->
                                        <h5 class="notification-title card-title h6">
                                            <?php echo htmlspecialchars($notification['title']); ?>
                                        </h5>
                                        
                                        <!-- 發佈日期 -->
                                        <time class="notification-date text-muted small d-block mb-2" 
                                              datetime="<?php echo $notification['created_at']; ?>">
                                            <?php echo date('Y-m-d', strtotime($notification['created_at'])); ?>
                                        </time>
                                        
                                        <!-- 通知內容 -->
                                        <?php if ($notification['content']): ?>
                                            <p class="card-text small">
                                                <?php echo htmlspecialchars($notification['content']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">目前無通知</p>
                        <?php endif; ?>
                    </aside>
                </div>
            </div>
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
