<?php
/**
 * FunTech 社群網站 - 好友頁面
 * 好友列表、搜尋使用者、好友邀請管理
 */

require_once 'config.php';
require_once 'session.php';

// 需要登入才能訪問
requireLogin();

$currentUserId = getCurrentUserId();

// 取得好友列表
$friendsQuery = "SELECT u.id, u.username, u.avatar 
                 FROM users u
                 JOIN friendships f ON (
                     (f.user_id = ? AND f.friend_id = u.id) OR 
                     (f.friend_id = ? AND f.user_id = u.id)
                 )
                 WHERE f.status = 'accepted' AND u.id != ?
                 ORDER BY u.username";
$stmt = $conn->prepare($friendsQuery);
$stmt->bind_param("iii", $currentUserId, $currentUserId, $currentUserId);
$stmt->execute();
$friendsResult = $stmt->get_result();
$stmt->close();

// 取得收到的好友邀請
$incomingQuery = "SELECT u.id, u.username, u.avatar, f.id as friendship_id
                  FROM users u
                  JOIN friendships f ON f.requester_id = u.id
                  WHERE f.friend_id = ? AND f.status = 'pending'
                  ORDER BY f.created_at DESC";
$stmt = $conn->prepare($incomingQuery);
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$incomingResult = $stmt->get_result();
$stmt->close();

// 取得送出的好友申請
$sentQuery = "SELECT u.id, u.username, u.avatar, f.id as friendship_id
              FROM users u
              JOIN friendships f ON f.friend_id = u.id
              WHERE f.requester_id = ? AND f.status = 'pending'
              ORDER BY f.created_at DESC";
$stmt = $conn->prepare($sentQuery);
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$sentResult = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>好友 - FunTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- 好友頁面根容器 -->
    <div id="friends-page">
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
                            <a class="nav-link friends-link active" href="friends.php">好友</a>
                        </nav>
                        
                        <div class="user-area navbar-nav">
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
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <!-- 主要內容區 -->
        <main class="container my-5">
            <!-- 使用者搜尋功能區塊 -->
            <section class="friend-search-section mb-5">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h4 mb-3">搜尋使用者</h2>
                        
                        <!-- 搜尋表單 -->
                        <form class="friend-search-form" onsubmit="searchUsers(event)">
                            <div class="input-group">
                                <input type="text" 
                                       class="form-control search-input" 
                                       id="searchInput"
                                       placeholder="輸入使用者名稱..."
                                       required>
                                <button type="submit" class="btn btn-primary search-submit-button">
                                    搜尋
                                </button>
                            </div>
                        </form>
                        
                        <!-- 搜尋結果列表 -->
                        <div class="search-result-list mt-4" id="searchResults"></div>
                    </div>
                </div>
            </section>

            <div class="row">
                <!-- 我的好友列表區塊 -->
                <div class="col-lg-6 mb-4">
                    <section class="friend-list-section">
                        <div class="card h-100">
                            <div class="card-body">
                                <h2 class="section-title h4 mb-3">好友列表</h2>
                                
                                <div class="friend-list">
                                    <?php if ($friendsResult && $friendsResult->num_rows > 0): ?>
                                        <?php while ($friend = $friendsResult->fetch_assoc()): ?>
                                            <!-- 好友項目 -->
                                            <div class="friend-item d-flex align-items-center p-3 mb-2 border rounded" 
                                                 style="cursor: pointer;"
                                                 onclick="location.href='profile.php?id=<?php echo $friend['id']; ?>'">
                                                <!-- 好友頭像 -->
                                                <img src="<?php echo $friend['avatar'] ?: 'images/default-avatar.png'; ?>" 
                                                     alt="Avatar" 
                                                     class="friend-avatar rounded-circle me-3" 
                                                     style="width: 50px; height: 50px; object-fit: cover;">
                                                
                                                <!-- 好友名稱 -->
                                                <div class="friend-name fw-bold">
                                                    <?php echo htmlspecialchars($friend['username']); ?>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <p class="text-muted">目前沒有好友</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="col-lg-6">
                    <div class="row">
                        <!-- 我收到的好友邀請區塊 -->
                        <div class="col-12 mb-4">
                            <section class="incoming-requests-section">
                                <div class="card">
                                    <div class="card-body">
                                        <h2 class="section-title h4 mb-3">收到的好友申請</h2>
                                        
                                        <div class="request-list">
                                            <?php if ($incomingResult && $incomingResult->num_rows > 0): ?>
                                                <?php while ($request = $incomingResult->fetch_assoc()): ?>
                                                    <!-- 好友申請項目 -->
                                                    <div class="request-item d-flex align-items-center justify-content-between p-3 mb-2 border rounded">
                                                        <div class="d-flex align-items-center">
                                                            <!-- 申請者頭像 -->
                                                            <img src="<?php echo $request['avatar'] ?: 'images/default-avatar.png'; ?>" 
                                                                 alt="Avatar" 
                                                                 class="request-avatar rounded-circle me-3" 
                                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                                            
                                                            <!-- 申請者名稱 -->
                                                            <div class="request-username fw-bold">
                                                                <?php echo htmlspecialchars($request['username']); ?>
                                                            </div>
                                                        </div>
                                                        
                                                        <div>
                                                            <!-- 接受按鈕 -->
                                                            <button class="btn btn-sm btn-success accept-request-button me-2" 
                                                                    onclick="acceptFriendRequest(<?php echo $request['id']; ?>)">
                                                                接受
                                                            </button>
                                                            
                                                            <!-- 拒絕按鈕 -->
                                                            <button class="btn btn-sm btn-outline-danger reject-request-button" 
                                                                    onclick="rejectFriendRequest(<?php echo $request['id']; ?>)">
                                                                拒絕
                                                            </button>
                                                        </div>
                                                    </div>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <p class="text-muted">目前沒有好友申請</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <!-- 我送出的好友申請區塊 -->
                        <div class="col-12 mb-4">
                            <section class="sent-requests-section">
                                <div class="card">
                                    <div class="card-body">
                                        <h2 class="section-title h4 mb-3">發送的好友申請</h2>
                                        
                                        <div class="request-list">
                                            <?php if ($sentResult && $sentResult->num_rows > 0): ?>
                                                <?php while ($request = $sentResult->fetch_assoc()): ?>
                                                    <!-- 好友申請項目 -->
                                                    <div class="request-item d-flex align-items-center justify-content-between p-3 mb-2 border rounded">
                                                        <div class="d-flex align-items-center">
                                                            <!-- 對方頭像 -->
                                                            <img src="<?php echo $request['avatar'] ?: 'images/default-avatar.png'; ?>" 
                                                                 alt="Avatar" 
                                                                 class="request-avatar rounded-circle me-3" 
                                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                                            
                                                            <!-- 對方名稱 -->
                                                            <div class="request-username fw-bold">
                                                                <?php echo htmlspecialchars($request['username']); ?>
                                                            </div>
                                                        </div>
                                                        
                                                        <div>
                                                            <!-- 取消按鈕 -->
                                                            <button class="btn btn-sm btn-outline-danger cancel-request-button" 
                                                                    onclick="cancelFriendRequest(<?php echo $request['id']; ?>)">
                                                                取消
                                                            </button>
                                                        </div>
                                                    </div>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <p class="text-muted">目前沒有發送申請</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>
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
    <script src="js/friends.js"></script>
</body>
</html>
