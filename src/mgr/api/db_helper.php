<?php
/**
 * 文件名：db_helper.php
 * 描述：数据库自动初始化辅助函数
 * 作者：JularDepick
 * 日期：2026-06-17
 */

/* 基于 __DIR__ 构建数据库目录路径 */
define('DB_DIR', __DIR__ . '/sqlite-db');

/**
 * 确保数据库目录存在
 */
function ensureDbDir() {
  if (!is_dir(DB_DIR)) {
    mkdir(DB_DIR, 0755, true);
  }
}

/**
 * 获取 Token 数据库连接（自动初始化表结构）
 * @return SQLite3 数据库连接
 */
function getTokenDb() {
  ensureDbDir();
  $db = new SQLite3(DB_DIR . '/mbgmgr-token.db');
  $db->exec("
    CREATE TABLE IF NOT EXISTS tokens (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      username CHAR(32) UNIQUE NOT NULL,
      deadline TIMESTAMP NOT NULL,
      token CHAR(128) NOT NULL
    )
  ");
  return $db;
}

/**
 * 获取博客元数据数据库连接（自动初始化表结构）
 * @return SQLite3 数据库连接
 */
function getPagesMetaDb() {
  ensureDbDir();
  $dbPath = DB_DIR . '/pages-meta.db';

  try {
    $db = new SQLite3($dbPath);
    $db->exec("
      CREATE TABLE IF NOT EXISTS pages_meta (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        blog_hash_id CHAR(32) UNIQUE NOT NULL,
        title VARCHAR(255) NOT NULL,
        topic TEXT,
        content TEXT,
        class_name VARCHAR(64) NOT NULL,
        mode CHAR(10) NOT NULL DEFAULT 'spa',
        created_at TIMESTAMP NOT NULL,
        updated_at TIMESTAMP NOT NULL
      )
    ");

    /* 兼容旧表结构：添加缺失的列 */
    $columns = [];
    $result = $db->query("PRAGMA table_info(pages_meta)");
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
      $columns[] = $row['name'];
    }

    if (!in_array('topic', $columns)) {
      $db->exec("ALTER TABLE pages_meta ADD COLUMN topic TEXT");
    }
    if (!in_array('content', $columns)) {
      $db->exec("ALTER TABLE pages_meta ADD COLUMN content TEXT");
    }
    /* 如果存在旧的 description 列，将数据迁移到 content */
    if (in_array('description', $columns) && in_array('content', $columns)) {
      $db->exec("UPDATE pages_meta SET content = description WHERE content IS NULL AND description IS NOT NULL");
    }

    return $db;
  } catch (Exception $e) {
    throw new Exception('数据库连接失败：' . $e->getMessage());
  }
}
