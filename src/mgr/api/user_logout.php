<?php
/**
 * 文件名：user_logout.php
 * 描述：用户退出登录 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_helper.php';

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['code' => 1001, 'message' => '请求方法不允许', 'data' => []]);
  exit;
}

/* 获取 Token */
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token = '';

if (preg_match('/^Bearer\s+(.+)$/', $authHeader, $matches)) {
  $token = $matches[1];
} else {
  $input = json_decode(file_get_contents('php://input'), true);
  $token = $input['token'] ?? '';
}

if (empty($token)) {
  echo json_encode(['code' => 2002, 'message' => '未提供 Token', 'data' => []]);
  exit;
}

try {
  $db = getTokenDb();

  /* 删除 token */
  $stmt = $db->prepare('DELETE FROM tokens WHERE token = :token');
  $stmt->bindValue(':token', $token, SQLITE3_TEXT);
  $stmt->execute();

  $db->close();

  echo json_encode([
    'code' => 0,
    'message' => '退出成功',
    'data' => []
  ]);

} catch (Exception $e) {
  echo json_encode([
    'code' => 5004,
    'message' => '退出失败：' . $e->getMessage(),
    'data' => []
  ]);
}
