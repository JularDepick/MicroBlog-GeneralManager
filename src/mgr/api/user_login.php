<?php
/**
 * 文件名：user_login.php
 * 描述：用户登录认证 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/account.php';
require_once __DIR__ . '/db_helper.php';

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['code' => 1001, 'message' => '请求方法不允许', 'data' => []]);
  exit;
}

/* 解析请求体 */
$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

/* 参数验证 */
if (empty($username) || empty($password)) {
  echo json_encode(['code' => 1002, 'message' => '用户名和密码不能为空', 'data' => []]);
  exit;
}

/* 验证账户（纯 PHP，不读写数据库） */
if (!verifyAccount($username, $password)) {
  echo json_encode(['code' => 2001, 'message' => '用户名或密码错误', 'data' => []]);
  exit;
}

/* 生成 Token */
$now = date('c');
$deadline = date('c', strtotime('+7 days'));

/* 生成 token：SHA-512(username + '|' + now + '|' + deadline + '|' + random()) */
$tokenInput = $username . '|' . $now . '|' . $deadline . '|' . bin2hex(random_bytes(16));
$token = hash('sha512', $tokenInput);

try {
  $tokenDb = getTokenDb();

  /* 清除该用户的旧 token */
  $stmt = $tokenDb->prepare('DELETE FROM tokens WHERE username = :username');
  $stmt->bindValue(':username', $username, SQLITE3_TEXT);
  $stmt->execute();

  /* 插入新 token */
  $stmt = $tokenDb->prepare('INSERT INTO tokens (username, deadline, token) VALUES (:username, :deadline, :token)');
  $stmt->bindValue(':username', $username, SQLITE3_TEXT);
  $stmt->bindValue(':deadline', $deadline, SQLITE3_TEXT);
  $stmt->bindValue(':token', $token, SQLITE3_TEXT);
  $stmt->execute();

  $tokenDb->close();
} catch (Exception $e) {
  echo json_encode(['code' => 5003, 'message' => '登录失败：' . $e->getMessage(), 'data' => []]);
  exit;
}

echo json_encode([
  'code' => 0,
  'message' => '登录成功',
  'data' => [
    'token' => $token,
    'deadline' => $deadline,
    'permission' => getPermission($username)
  ]
]);
