<?php
/**
 * 文件名：blog_copy.php
 * 描述：复制博客 API（重新生成 hash ID）
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/blog_list_helper.php';

/* 验证权限（创建） */
requireCreate();

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(1001, '请求方法不允许');
}

/* 解析请求体 */
$input = json_decode(file_get_contents('php://input'), true);
$sourceId = $input['blog_hash_id'] ?? '';

if (empty($sourceId)) {
  jsonResponse(1008, '博客ID不能为空');
}

try {
  $db = getPagesMetaDb();

  /* 查询源博客 */
  $stmt = $db->prepare('SELECT * FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $sourceId, SQLITE3_TEXT);
  $result = $stmt->execute();
  $source = $result->fetchArray(SQLITE3_ASSOC);

  if (!$source) {
    $db->close();
    jsonResponse(4004, '源博客不存在');
  }

  /* 生成新的 blog_hash_id */
  $newHashId = substr(hash('sha512', $source['title'] . '|' . time() . '|' . bin2hex(random_bytes(8))), 0, 32);

  /* 检查 hash 冲突 */
  $stmt = $db->prepare('SELECT id FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $newHashId, SQLITE3_TEXT);
  $result = $stmt->execute();
  if ($result->fetchArray()) {
    $db->close();
    jsonResponse(4003, '生成的博客ID冲突，请重试');
  }

  $now = date('c');

  /* 插入新博客（复制源博客数据） */
  $stmt = $db->prepare('INSERT INTO pages_meta (blog_hash_id, title, topic, content, class_name, mode, created_at, updated_at) VALUES (:id, :title, :topic, :content, :class_name, :mode, :created_at, :updated_at)');
  $stmt->bindValue(':id', $newHashId, SQLITE3_TEXT);
  $stmt->bindValue(':title', $source['title'] . '（副本）', SQLITE3_TEXT);
  $stmt->bindValue(':topic', $source['topic'] ?? '', SQLITE3_TEXT);
  $stmt->bindValue(':content', $source['content'] ?? '', SQLITE3_TEXT);
  $stmt->bindValue(':class_name', $source['class_name'], SQLITE3_TEXT);
  $stmt->bindValue(':mode', $source['mode'], SQLITE3_TEXT);
  $stmt->bindValue(':created_at', $now, SQLITE3_TEXT);
  $stmt->bindValue(':updated_at', $now, SQLITE3_TEXT);
  $stmt->execute();

  $db->close();

  /* 同步列表到前端 */
  syncBlogList();

  jsonResponse(0, '博客复制成功', [
    'blog_hash_id' => $newHashId,
    'title' => $source['title'] . '（副本）'
  ]);

} catch (Exception $e) {
  jsonResponse(5011, '复制博客失败：' . $e->getMessage());
}
