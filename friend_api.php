<?php
/**
 * FunTech 社群網站 - 好友系統 API
 * 處理好友搜尋、發送/接受/拒絕/取消/移除好友請求等 AJAX 操作
 */

require_once 'config.php';
require_once 'session.php';

header('Content-Type: application/json');

// 確認使用者已登入
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => '請先登入']);
    exit;
}

$currentUserId = getCurrentUserId();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

/**
 * 搜尋使用者
 * GET /friend_api.php?action=search&keyword=關鍵字
 */
if ($action === 'search') {
    $keyword = trim($_GET['keyword'] ?? '');

    if (empty($keyword)) {
        echo json_encode(['success' => false, 'message' => '請輸入搜尋關鍵字']);
        exit;
    }

    $like = '%' . $keyword . '%';
    $stmt = $conn->prepare(
        "SELECT id, username, avatar FROM users 
         WHERE username LIKE ? AND id != ? 
         ORDER BY username LIMIT 20"
    );
    $stmt->bind_param("si", $like, $currentUserId);
    $stmt->execute();
    $result = $stmt->get_result();

    $users = [];
    while ($row = $result->fetch_assoc()) {
        // 取得好友狀態
        $stmtF = $conn->prepare(
            "SELECT status, requester_id FROM friendships 
             WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)"
        );
        $stmtF->bind_param("iiii", $currentUserId, $row['id'], $row['id'], $currentUserId);
        $stmtF->execute();
        $fResult = $stmtF->get_result();

        $friendStatus = null;
        $isSender = false;
        if ($fResult->num_rows > 0) {
            $f = $fResult->fetch_assoc();
            $friendStatus = $f['status'];
            $isSender = ($f['requester_id'] == $currentUserId);
        }
        $stmtF->close();

        $users[] = [
            'id'          => $row['id'],
            'username'    => $row['username'],
            'avatar'      => $row['avatar'] ?: 'images/default-avatar.png',
            'friendStatus'=> $friendStatus,
            'isSender'    => $isSender,
        ];
    }
    $stmt->close();

    echo json_encode(['success' => true, 'users' => $users]);
}

/**
 * 送出好友邀請
 * POST /friend_api.php?action=send
 * Body: target_id=使用者ID
 */
elseif ($action === 'send') {
    $targetId = intval($_POST['target_id'] ?? 0);

    if ($targetId <= 0 || $targetId === $currentUserId) {
        echo json_encode(['success' => false, 'message' => '無效的使用者']);
        exit;
    }

    // 確認對方存在
    $stmtU = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmtU->bind_param("i", $targetId);
    $stmtU->execute();
    if ($stmtU->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => '使用者不存在']);
        exit;
    }
    $stmtU->close();

    // 確認尚未有關係
    $stmtC = $conn->prepare(
        "SELECT id FROM friendships 
         WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)"
    );
    $stmtC->bind_param("iiii", $currentUserId, $targetId, $targetId, $currentUserId);
    $stmtC->execute();
    if ($stmtC->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => '好友申請已存在或已是好友']);
        exit;
    }
    $stmtC->close();

    // 建立好友邀請記錄（user_id=發送者, friend_id=接收者）
    $stmtI = $conn->prepare(
        "INSERT INTO friendships (user_id, friend_id, requester_id, status) VALUES (?, ?, ?, 'pending')"
    );
    $stmtI->bind_param("iii", $currentUserId, $targetId, $currentUserId);

    if ($stmtI->execute()) {
        echo json_encode(['success' => true, 'message' => '好友邀請已送出']);
    } else {
        echo json_encode(['success' => false, 'message' => '送出失敗']);
    }
    $stmtI->close();
}

/**
 * 接受好友邀請
 * POST /friend_api.php?action=accept
 * Body: user_id=申請者ID
 */
elseif ($action === 'accept') {
    $requesterId = intval($_POST['user_id'] ?? 0);

    $stmt = $conn->prepare(
        "UPDATE friendships SET status = 'accepted' 
         WHERE requester_id = ? AND friend_id = ? AND status = 'pending'"
    );
    $stmt->bind_param("ii", $requesterId, $currentUserId);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => '已接受好友邀請']);
    } else {
        echo json_encode(['success' => false, 'message' => '操作失敗']);
    }
    $stmt->close();
}

/**
 * 拒絕好友邀請
 * POST /friend_api.php?action=reject
 * Body: user_id=申請者ID
 */
elseif ($action === 'reject') {
    $requesterId = intval($_POST['user_id'] ?? 0);

    $stmt = $conn->prepare(
        "DELETE FROM friendships 
         WHERE requester_id = ? AND friend_id = ? AND status = 'pending'"
    );
    $stmt->bind_param("ii", $requesterId, $currentUserId);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => '已拒絕好友邀請']);
    } else {
        echo json_encode(['success' => false, 'message' => '操作失敗']);
    }
    $stmt->close();
}

/**
 * 取消已送出的好友申請
 * POST /friend_api.php?action=cancel
 * Body: target_id=對方ID
 */
elseif ($action === 'cancel') {
    $targetId = intval($_POST['target_id'] ?? 0);

    $stmt = $conn->prepare(
        "DELETE FROM friendships 
         WHERE requester_id = ? AND friend_id = ? AND status = 'pending'"
    );
    $stmt->bind_param("ii", $currentUserId, $targetId);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => '已取消好友申請']);
    } else {
        echo json_encode(['success' => false, 'message' => '操作失敗']);
    }
    $stmt->close();
}

/**
 * 移除好友
 * POST /friend_api.php?action=remove
 * Body: target_id=對方ID
 */
elseif ($action === 'remove') {
    $targetId = intval($_POST['target_id'] ?? 0);

    $stmt = $conn->prepare(
        "DELETE FROM friendships 
         WHERE status = 'accepted' 
           AND ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?))"
    );
    $stmt->bind_param("iiii", $currentUserId, $targetId, $targetId, $currentUserId);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => '已移除好友']);
    } else {
        echo json_encode(['success' => false, 'message' => '操作失敗']);
    }
    $stmt->close();
}

/**
 * 未知動作
 */
else {
    echo json_encode(['success' => false, 'message' => '未知的動作']);
}
?>
