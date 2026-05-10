<?php
/**
 * FunTech 社群網站 - 文章內容頁
 * 顯示單一文章的完整內容
 */

require_once 'config.php';
require_once 'session.php';

// 取得文章 ID
$articleId = $_GET['id'] ?? 0;

// 查詢文章資料
$stmt = $conn->prepare("SELECT a.*, u.username, u.avatar 
                        FROM articles a 
                        JOIN users u ON a.user_id = u.id 
                        WHERE a.id = ?");
$stmt->bind_param("i", $articleId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit;
}

$article = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['title']); ?> - FunTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- 文章頁面根容器 -->
    <div id="article">
        <!-- 頁首導覽列 -->
        <header class="site-header">
            <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
                <div class="container">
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
                        <nav class="main-nav navbar-nav me-auto">
                            <a class="nav-link home-link" href="index.php">首頁</a>
                            <a class="nav-link games-link" href="games.php">遊戲</a>
                            <a class="nav-link friends-link" href="friends.php">好友</a>
                        </nav>
                        
                        <div class="user-area navbar-nav">
                            <?php if (isLoggedIn()): ?>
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
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- 文章標題區塊 -->
                    <header class="article-header mb-4">
                        <h1 class="article-title">
                            <?php echo htmlspecialchars($article['title']); ?>
                        </h1>
                        
                        <div class="d-flex align-items-center mt-3">
                            <!-- 作者頭像 -->
                            <?php if ($article['avatar']): ?>
                                <img src="<?php echo htmlspecialchars($article['avatar']); ?>" 
                                     alt="Avatar" class="rounded-circle me-2" 
                                     style="width: 40px; height: 40px; object-fit: cover;">
                            <?php endif; ?>
                            
                            <div>
                                <div class="fw-bold">
                                    <a href="profile.php?id=<?php echo $article['user_id']; ?>" 
                                       class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($article['username']); ?>
                                    </a>
                                </div>
                                
                                <!-- 文章發布日期 -->
                                <time class="article-date text-muted small" 
                                      datetime="<?php echo $article['created_at']; ?>">
                                    <?php echo date('Y-m-d H:i', strtotime($article['created_at'])); ?>
                                </time>
                            </div>
                        </div>
                    </header>

                    <!-- 文章內容區塊 -->
                    <section class="article-body">
                        <div class="card">
                            <div class="card-body p-4">
                                <?php echo nl2br(htmlspecialchars($article['content'])); ?>
                            </div>
                        </div>
                    </section>

                    <!-- 返回按鈕 -->
                    <div class="mt-4">
                        <a href="javascript:history.back()" class="btn btn-outline-secondary">
                            &larr; 返回
                        </a>
                    </div>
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
