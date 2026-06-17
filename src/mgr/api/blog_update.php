<?php
/**
 * 文件名：blog_update.php
 * 描述：更新博客 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/blog_list_helper.php';

/* 验证权限（修改） */
requireUpdate();

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(1001, '请求方法不允许');
}

/* 解析请求体 */
$input = json_decode(file_get_contents('php://input'), true);
$blogId = $input['blog_hash_id'] ?? '';
$title = trim($input['title'] ?? '');
$topic = trim($input['topic'] ?? '');
$content = $input['content'] ?? '';
$className = trim($input['class_name'] ?? '');
$mode = $input['mode'] ?? 'spa';

/* 参数验证 */
if (empty($blogId)) {
  jsonResponse(1008, '博客ID不能为空');
}

if (empty($title)) {
  jsonResponse(1005, '博客标题不能为空');
}

if (empty($className)) {
  jsonResponse(1006, '请选择模板分类');
}

if (!in_array($mode, ['spa', 'dependent'])) {
  jsonResponse(1007, '无效的生成模式');
}

/* 基于 __DIR__ 构建路径 */
$blankDir = __DIR__ . '/../blank/' . $className;

/* 检查模板是否存在 */
if (!is_dir($blankDir)) {
  jsonResponse(4002, '指定的模板分类不存在');
}

try {
  $db = getPagesMetaDb();

  /* 检查博客是否存在 */
  $stmt = $db->prepare('SELECT id FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $blogId, SQLITE3_TEXT);
  $result = $stmt->execute();
  if (!$result->fetchArray()) {
    $db->close();
    jsonResponse(4004, '博客不存在');
  }

  $now = date('c');

  /* 更新博客元数据 */
  $stmt = $db->prepare('UPDATE pages_meta SET title = :title, topic = :topic, content = :content, class_name = :class_name, mode = :mode, updated_at = :updated_at WHERE blog_hash_id = :id');
  $stmt->bindValue(':title', $title, SQLITE3_TEXT);
  $stmt->bindValue(':topic', $topic, SQLITE3_TEXT);
  $stmt->bindValue(':content', $content, SQLITE3_TEXT);
  $stmt->bindValue(':class_name', $className, SQLITE3_TEXT);
  $stmt->bindValue(':mode', $mode, SQLITE3_TEXT);
  $stmt->bindValue(':updated_at', $now, SQLITE3_TEXT);
  $stmt->bindValue(':id', $blogId, SQLITE3_TEXT);
  $stmt->execute();

  $db->close();

  /* 同步列表到前端 */
  syncBlogList();

  jsonResponse(0, '博客更新成功');

} catch (Exception $e) {
  jsonResponse(5008, '更新博客失败：' . $e->getMessage());
}
