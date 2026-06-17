<?php
/**
 * 文件名：blog_detail.php
 * 描述：获取博客详情 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';

/* 验证权限（查看） */
requireView();

/* 仅接受 GET 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  jsonResponse(1001, '请求方法不允许');
}

$blogId = $_GET['id'] ?? '';

if (empty($blogId)) {
  jsonResponse(1008, '博客ID不能为空');
}

try {
  $db = getPagesMetaDb();

  $stmt = $db->prepare('SELECT * FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $blogId, SQLITE3_TEXT);
  $result = $stmt->execute();
  $blog = $result->fetchArray(SQLITE3_ASSOC);

  if (!$blog) {
    $db->close();
    jsonResponse(4004, '博客不存在');
  }

  $db->close();

  jsonResponse(0, 'success', $blog);

} catch (Exception $e) {
  jsonResponse(5007, '获取博客详情失败：' . $e->getMessage());
}
