<?php
/**
 * FunTech 社群網站 - Web API 開發（項目 5）
 * 所有回應使用 JSON 格式
 * 支援文章、使用者、通知、遊戲的 RESTful 端點
 */

require_once 'config.php';
require_once 'session.php';

// 設定 JSON 回應標頭
header('Content-Type: application/json; charset=utf-8');
// 允許跨域請求（開發方便）
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// 處理 OPTIONS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 取得請求路徑（由 $_GET['endpoint'] 決定）
$endpoint = $_GET['endpoint'] ?? '';
$method   = $_SERVER['REQUEST_METHOD'];

/**
 * 回傳 JSON 成功回應
 */
function apiSuccess($data, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => true,
        'data'    => $data
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * 回傳 JSON 錯誤回應
 */
function apiError($message, $code = 400) {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ============================================================
// 路由分派
// ============================================================

switch ($endpoint) {

    // ----------------------------------------------------------
    // GET /webapi.php?endpoint=articles
    // GET /webapi.php?endpoint=articles&id=N
    // ----------------------------------------------------------
    case 'articles':
        if ($method === 'GET') {
            $id = intval($_GET['id'] ?? 0);

            if ($id > 0) {
                // 單篇文章
                $stmt = $conn->prepare(
                    "SELECT a.id, a.title, a.content, a.excerpt, a.created_at,
                            u.id AS user_id, u.username
                     FROM articles a
                     JOIN users u ON a.user_id = u.id
                     WHERE a.id = ?"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$row) apiError('文章不存在', 404);
                apiSuccess($row);

            } else {
                // 文章列表
                $limit  = min(intval($_GET['limit'] ?? 20), 100);
                $offset = intval($_GET['offset'] ?? 0);

                $stmt = $conn->prepare(
                    "SELECT a.id, a.title, a.excerpt, a.created_at,
                            u.id AS user_id, u.username
                     FROM articles a
                     JOIN users u ON a.user_id = u.id
                     ORDER BY a.created_at DESC
                     LIMIT ? OFFSET ?"
                );
                $stmt->bind_param("ii", $limit, $offset);
                $stmt->execute();
                $res = $stmt->get_result();

                $articles = [];
                while ($row = $res->fetch_assoc()) {
                    $articles[] = $row;
                }
                $stmt->close();

                apiSuccess(['articles' => $articles, 'count' => count($articles)]);
            }
        } else {
            apiError('不支援此 HTTP 方法', 405);
        }
        break;

    // ----------------------------------------------------------
    // GET /webapi.php?endpoint=users
    // GET /webapi.php?endpoint=users&id=N
    // ----------------------------------------------------------
    case 'users':
        if ($method === 'GET') {
            $id = intval($_GET['id'] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare(
                    "SELECT id, username, bio, avatar, created_at FROM users WHERE id = ?"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$row) apiError('使用者不存在', 404);
                apiSuccess($row);

            } else {
                $stmt = $conn->prepare(
                    "SELECT id, username, bio, avatar, created_at FROM users ORDER BY created_at DESC"
                );
                $stmt->execute();
                $res   = $stmt->get_result();
                $users = [];
                while ($row = $res->fetch_assoc()) {
                    $users[] = $row;
                }
                $stmt->close();

                apiSuccess(['users' => $users, 'count' => count($users)]);
            }
        } else {
            apiError('不支援此 HTTP 方法', 405);
        }
        break;

    // ----------------------------------------------------------
    // GET /webapi.php?endpoint=notifications
    // ----------------------------------------------------------
    case 'notifications':
        if ($method === 'GET') {
            $stmt = $conn->prepare(
                "SELECT id, title, content, created_at FROM notifications ORDER BY created_at DESC"
            );
            $stmt->execute();
            $res   = $stmt->get_result();
            $items = [];
            while ($row = $res->fetch_assoc()) {
                $items[] = $row;
            }
            $stmt->close();

            apiSuccess(['notifications' => $items, 'count' => count($items)]);
        } else {
            apiError('不支援此 HTTP 方法', 405);
        }
        break;

    // ----------------------------------------------------------
    // GET /webapi.php?endpoint=games
    // GET /webapi.php?endpoint=games&id=N
    // ----------------------------------------------------------
    case 'games':
        if ($method === 'GET') {
            $id = intval($_GET['id'] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare("SELECT * FROM games WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$row) apiError('遊戲不存在', 404);

                // 附加 game.json 設定
                $jsonPath = "games/{$row['game_folder']}/game.json";
                $row['config'] = file_exists($jsonPath)
                    ? json_decode(file_get_contents($jsonPath), true)
                    : null;

                apiSuccess($row);

            } else {
                $stmt = $conn->prepare("SELECT * FROM games ORDER BY id ASC");
                $stmt->execute();
                $res   = $stmt->get_result();
                $games = [];
                while ($row = $res->fetch_assoc()) {
                    $jsonPath = "games/{$row['game_folder']}/game.json";
                    $row['config'] = file_exists($jsonPath)
                        ? json_decode(file_get_contents($jsonPath), true)
                        : null;
                    $games[] = $row;
                }
                $stmt->close();

                apiSuccess(['games' => $games, 'count' => count($games)]);
            }
        } else {
            apiError('不支援此 HTTP 方法', 405);
        }
        break;

    // ----------------------------------------------------------
    // 404
    // ----------------------------------------------------------
    default:
        apiError('找不到此 API 端點', 404);
        break;
}
?>
