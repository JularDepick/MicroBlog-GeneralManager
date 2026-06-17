<?php
/**
 * 文件名：auth_helper.php
 * 描述：认证辅助函数
 * 作者：JularDepick
 * 日期：2026-06-17
 */

require_once __DIR__ . '/account.php';
require_once __DIR__ . '/db_helper.php';

/**
 * 验证 Token 并返回用户名
 * @return string|false 验证成功返回用户名，失败返回 false
 */
function verifyToken() {
  $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

  if (!preg_match('/^Bearer\s+(.+)$/', $authHeader, $matches)) {
    return false;
  }

  $token = $matches[1];

  try {
    $db = getTokenDb();

    /* 查询 token 并检查是否过期 */
    $stmt = $db->prepare('SELECT username, deadline FROM tokens WHERE token = :token');
    $stmt->bindValue(':token', $token, SQLITE3_TEXT);
    $result = $stmt->execute();
    $record = $result->fetchArray(SQLITE3_ASSOC);

    if (!$record) {
      $db->close();
      return false;
    }

    /* 检查 token 是否过期 */
    $deadline = new DateTime($record['deadline']);
    $now = new DateTime();

    if ($now > $deadline) {
      /* 清除过期 token */
      $stmt = $db->prepare('DELETE FROM tokens WHERE token = :token');
      $stmt->bindValue(':token', $token, SQLITE3_TEXT);
      $stmt->execute();
      $db->close();
      return false;
    }

    $db->close();
    return $record['username'];

  } catch (Exception $e) {
    return false;
  }
}

/**
 * 输出 JSON 响应并终止
 * @param int $code - 状态码
 * @param string $message - 消息
 * @param array $data - 数据
 */
function jsonResponse($code, $message, $data = []) {
  echo json_encode([
    'code' => $code,
    'message' => $message,
    'data' => $data
  ]);
  exit;
}

/**
 * 要求认证，未认证则终止
 * @return string 认证用户名
 */
function requireAuth() {
  $username = verifyToken();
  if ($username === false) {
    jsonResponse(2003, '未授权，请先登录');
  }
  return $username;
}

/**
 * 要求查看权限，无权限则终止
 * @return string 认证用户名
 */
function requireView() {
  $username = requireAuth();
  if (!canView($username)) {
    jsonResponse(3002, '权限不足，无法查看');
  }
  return $username;
}

/**
 * 要求创建权限，无权限则终止
 * @return string 认证用户名
 */
function requireCreate() {
  $username = requireAuth();
  if (!canCreate($username)) {
    jsonResponse(3003, '权限不足，无法创建');
  }
  return $username;
}

/**
 * 要求修改权限，无权限则终止
 * @return string 认证用户名
 */
function requireUpdate() {
  $username = requireAuth();
  if (!canUpdate($username)) {
    jsonResponse(3004, '权限不足，无法修改');
  }
  return $username;
}

/**
 * 要求删除权限，无权限则终止
 * @return string 认证用户名
 */
function requireDelete() {
  $username = requireAuth();
  if (!canDelete($username)) {
    jsonResponse(3005, '权限不足，无法删除');
  }
  return $username;
}
