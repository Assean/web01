<?php
/**
 * FunTech 社群網站 - API 處理
 * 處理 AJAX 請求（頭像上傳、簡介更新、文章發表等）
 */

require_once 'config.php';
require_once 'session.php';

header('Content-Type: application/json');

// 取得請求動作
$action = $_GET['action'] ?? '';

// 檢查是否登入
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => '請先登入']);
    exit;
}

$currentUserId = getCurrentUserId();

/**
 * 頭像上傳
 */
if ($action === 'upload_avatar') {
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        $file = $_FILES['avatar'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        // 檢查檔案類型
        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => '不支援的圖片格式']);
            exit;
        }
        
        // 檢查檔案大小（限制 5MB）
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => '檔案大小不能超過 5MB']);
            exit;
        }
        
        // 建立上傳目錄
        $uploadDir = 'uploads/avatars/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // 生成唯一檔名
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'avatar_' . $currentUserId . '_' . time() . '.' . $extension;
        $uploadPath = $uploadDir . $fileName;
        
        // 移動上傳檔案
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            // 更新資料庫
            $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->bind_param("si", $uploadPath, $currentUserId);
            
            if ($stmt->execute()) {
                // 更新 Session
                updateSessionAvatar($uploadPath);
                
                echo json_encode([
                    'success' => true,
                    'avatar' => $uploadPath
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => '資料庫更新失敗']);
            }
            
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => '檔案上傳失敗']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => '沒有選擇檔案']);
    }
}

/**
 * 更新簡介
 */
elseif ($action === 'update_bio') {
    $bio = $_POST['bio'] ?? '';
    
    $stmt = $conn->prepare("UPDATE users SET bio = ? WHERE id = ?");
    $stmt->bind_param("si", $bio, $currentUserId);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'bio' => $bio
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => '更新失敗']);
    }
    
    $stmt->close();
}

/**
 * 發表文章
 */
elseif ($action === 'create_article') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    if (empty($title) || empty($content)) {
        echo json_encode(['success' => false, 'message' => '標題和內容不能為空']);
        exit;
    }
    
    // 生成摘要（前150個字元）
    $excerpt = mb_substr(strip_tags($content), 0, 150);
    
    $stmt = $conn->prepare("INSERT INTO articles (user_id, title, content, excerpt) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $currentUserId, $title, $content, $excerpt);
    
    if ($stmt->execute()) {
        $articleId = $conn->insert_id;
        echo json_encode([
            'success' => true,
            'article_id' => $articleId,
            'message' => '發表成功'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => '發表失敗']);
    }
    
    $stmt->close();
}

/**
 * 錯誤處理
 */
else {
    echo json_encode(['success' => false, 'message' => '未知的動作']);
}
?>
