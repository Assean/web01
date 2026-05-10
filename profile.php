<?php
/**
 * FunTech 社群網站 - 個人頁面
 * 顯示使用者個人資訊、文章列表和好友互動功能
 */

require_once 'config.php';
require_once 'session.php';

// 取得要查看的使用者 ID
$profileUserId = $_GET['id'] ?? 0;

// 查詢使用者資料
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $profileUserId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit;
}

$profileUser = $result->fetch_assoc();
$stmt->close();

// 判斷是否為自己的頁面
$isOwnProfile = isLoggedIn() && getCurrentUserId() == $profileUserId;

// 取得該使用者的文章列表
$stmt = $conn->prepare("SELECT * FROM articles WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $profileUserId);
$stmt->execute();
$articlesResult = $stmt->get_result();
$stmt->close();

// 如果已登入且不是自己的頁面，檢查好友狀態
$friendStatus = null;
$friendshipId = null;

if (isLoggedIn() && !$isOwnProfile) {
    $currentUserId = getCurrentUserId();
    
    // 查詢好友關係
    $stmt = $conn->prepare("SELECT id, status, requester_id 
                           FROM friendships 
                           WHERE (user_id = ? AND friend_id = ?) 
                              OR (user_id = ? AND friend_id = ?)");
    $stmt->bind_param("iiii", $currentUserId, $profileUserId, $profileUserId, $currentUserId);
    $stmt->execute();
    $friendResult = $stmt->get_result();
    
    if ($friendResult->num_rows > 0) {
        $friendship = $friendResult->fetch_assoc();
        $friendStatus = $friendship['status'];
        $friendshipId = $friendship['id'];
        
        // 判斷是誰發送的好友請求
        if ($friendship['requester_id'] == $currentUserId) {
            $isSender = true;
        } else {
            $isSender = false;
        }
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profileUser['username']); ?> - FunTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- 個人頁面根容器 -->
    <div id="profile-page">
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
            <!-- 使用者資訊區 -->
            <section class="profile-header card mb-4">
                <div class="card-body p-4">
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <!-- 使用者頭像 -->
                            <img src="<?php echo $profileUser['avatar'] ?: 'images/default-avatar.png'; ?>" 
                                 alt="Avatar" 
                                 class="profile-avatar rounded-circle img-fluid mb-3" 
                                 style="width: 150px; height: 150px; object-fit: cover; cursor: <?php echo $isOwnProfile ? 'pointer' : 'default'; ?>;"
                                 id="profileAvatar"
                                 onclick="<?php echo $isOwnProfile ? 'document.getElementById(\'avatarUpload\').click()' : ''; ?>">
                            
                            <!-- 頭像上傳（隱藏的 input） -->
                            <?php if ($isOwnProfile): ?>
                                <input type="file" 
                                       id="avatarUpload" 
                                       style="display: none;" 
                                       accept="image/*"
                                       onchange="uploadAvatar(this)">
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-9">
                            <!-- 使用者名稱 -->
                            <h1 class="profile-username h3 mb-3">
                                <?php echo htmlspecialchars($profileUser['username']); ?>
                            </h1>
                            
                            <!-- 簡介文字 -->
                            <div class="profile-bio-container">
                                <p class="profile-bio mb-0" 
                                   id="profileBio"
                                   <?php echo $isOwnProfile ? 'onclick="editBio()"' : ''; ?>
                                   style="cursor: <?php echo $isOwnProfile ? 'pointer' : 'default'; ?>;">
                                    <?php echo $profileUser['bio'] ? htmlspecialchars($profileUser['bio']) : '尚未填寫自我介紹'; ?>
                                </p>
                                
                                <!-- 簡介編輯框（隱藏） -->
                                <?php if ($isOwnProfile): ?>
                                    <textarea class="form-control profile-bio-input d-none" 
                                              id="bioInput"
                                              rows="3"
                                              onkeypress="if(event.key==='Enter' && !event.shiftKey){event.preventDefault(); saveBio();}"><?php echo htmlspecialchars($profileUser['bio'] ?: ''); ?></textarea>
                                <?php endif; ?>
                            </div>
                            
                            <!-- 發表文章連結 -->
                            <?php if ($isOwnProfile): ?>
                                <div class="mt-3">
                                    <a href="#newPost" class="new-post-link btn btn-primary" onclick="showNewPostForm()">
                                        發表新文章
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 文章發布區（預設隱藏） -->
            <?php if ($isOwnProfile): ?>
            <section id="newPostSection" class="mb-4" style="display: none;">
                <div class="card">
                    <div class="card-body">
                        <h3 class="h5 mb-3">發表新文章</h3>
                        <form class="article-create-form" id="articleForm" onsubmit="submitArticle(event)">
                            <!-- 文章標題 -->
                            <div class="mb-3">
                                <label for="articleTitle" class="form-label">標題</label>
                                <input type="text" 
                                       class="form-control article-title-input" 
                                       id="articleTitle" 
                                       required>
                            </div>
                            
                            <!-- 文章內容 -->
                            <div class="mb-3">
                                <label for="articleContent" class="form-label">內容</label>
                                <textarea class="form-control article-content-input" 
                                          id="articleContent" 
                                          rows="5" 
                                          required></textarea>
                            </div>
                            
                            <!-- 發布按鈕 -->
                            <button type="submit" class="btn btn-primary article-submit-button">
                                發布文章
                            </button>
                            <button type="button" class="btn btn-secondary ms-2" onclick="hideNewPostForm()">
                                取消
                            </button>
                        </form>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- 好友互動操作區塊 -->
            <?php if (!$isOwnProfile && isLoggedIn()): ?>
            <section class="profile-friend-actions mb-4">
                <div class="card">
                    <div class="card-body">
                        <?php if ($friendStatus === 'accepted'): ?>
                            <!-- 已經是好友 -->
                            <button class="btn btn-success" disabled>✓ 已是好友</button>
                            <button class="btn btn-outline-danger ms-2" onclick="removeFriend(<?php echo $profileUserId; ?>)">
                                移除好友
                            </button>
                        <?php elseif ($friendStatus === 'pending'): ?>
                            <?php if (isset($isSender) && $isSender): ?>
                                <!-- 已發送好友邀請 -->
                                <button class="btn btn-secondary" disabled>已送出好友邀請</button>
                                <button class="btn btn-outline-danger ms-2" onclick="cancelFriendRequest(<?php echo $profileUserId; ?>)">
                                    取消邀請
                                </button>
                            <?php else: ?>
                                <!-- 收到好友邀請 -->
                                <button class="btn btn-primary" onclick="acceptFriendRequest(<?php echo $profileUserId; ?>)">
                                    接受好友邀請
                                </button>
                                <button class="btn btn-outline-danger ms-2" onclick="rejectFriendRequest(<?php echo $profileUserId; ?>)">
                                    拒絕
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <!-- 尚未建立關係 -->
                            <button class="btn btn-primary" onclick="sendFriendRequest(<?php echo $profileUserId; ?>)">
                                加為好友
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- 使用者文章區 -->
            <section class="profile-articles">
                <h2 class="h4 mb-3">文章列表</h2>
                
                <?php if ($articlesResult && $articlesResult->num_rows > 0): ?>
                    <?php while ($article = $articlesResult->fetch_assoc()): ?>
                        <!-- 文章項目 -->
                        <article class="article-item card mb-3">
                            <div class="card-body">
                                <!-- 文章標題 -->
                                <h3 class="article-title h5">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </h3>
                                
                                <!-- 發佈日期 -->
                                <time class="article-date text-muted small d-block mb-2" 
                                      datetime="<?php echo $article['created_at']; ?>">
                                    <?php echo date('Y-m-d H:i', strtotime($article['created_at'])); ?>
                                </time>
                                
                                <!-- 閱讀文章連結 -->
                                <a href="article.php?id=<?php echo $article['id']; ?>" 
                                   class="article-readmore btn btn-sm btn-outline-primary">
                                    閱讀更多
                                </a>
                            </div>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="empty-article-message text-muted">目前尚無文章</p>
                <?php endif; ?>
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
    <script src="js/profile.js"></script>
</body>
</html>
