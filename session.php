<?php
/**
 * Session 管理功能
 * 處理使用者登入狀態管理
 */

// 啟動 Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * 檢查使用者是否已登入
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * 取得目前登入使用者的 ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * 取得目前登入使用者的名稱
 * @return string|null
 */
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * 取得目前登入使用者的頭像
 * @return string|null
 */
function getCurrentUserAvatar() {
    return $_SESSION['avatar'] ?? null;
}

/**
 * 設定使用者登入 Session
 * @param int $userId 使用者 ID
 * @param string $username 使用者名稱
 * @param string|null $avatar 使用者頭像
 */
function setUserSession($userId, $username, $avatar = null) {
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['avatar'] = $avatar;
}

/**
 * 清除使用者 Session（登出）
 */
function clearUserSession() {
    session_unset();
    session_destroy();
}

/**
 * 更新 Session 中的使用者頭像
 * @param string $avatar
 */
function updateSessionAvatar($avatar) {
    $_SESSION['avatar'] = $avatar;
}

/**
 * 更新 Session 中的使用者簡介
 * @param string $bio
 */
function updateSessionBio($bio) {
    $_SESSION['bio'] = $bio;
}

/**
 * 要求使用者必須登入，否則導向登入頁
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}
?>
