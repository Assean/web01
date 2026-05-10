<?php
/**
 * 遊戲1 - 打磚塊 - 分數排行榜 API
 * 回傳靜態示範分數資料（JSON 格式）
 * 實際競賽中此檔案由主辦單位提供
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// 示範排行榜資料（符合 game.json 的 columns: ["玩家名稱", "分數"]）
$scores = [
    ['玩家名稱' => '磚塊大師',  '分數' => 98000],
    ['玩家名稱' => '彈球達人',  '分數' => 87500],
    ['玩家名稱' => '反射王',    '分數' => 76200],
    ['玩家名稱' => '速度狂',    '分數' => 65800],
    ['玩家名稱' => '新手玩家',  '分數' => 42000],
];

echo json_encode($scores, JSON_UNESCAPED_UNICODE);
?>
