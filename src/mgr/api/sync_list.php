<?php
/**
 * 文件名：sync_list.php
 * 描述：同步博客列表到 src/main.js
 * 作者：JularDepick
 * 日期：2026-06-18
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/.config.php';

/* 验证权限（修改） */
requireUpdate();

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(1001, '请求方法不允许');
}

try {
  $pagesDir = __DIR__ . '/../../pages';
  $result = updateBlogList($pagesDir);

  jsonResponse(0, '列表同步成功', [
    'count' => $result['count'],
    'path' => 'main.js'
  ]);

} catch (Exception $e) {
  jsonResponse(5013, '列表同步失败：' . $e->getMessage());
}

/**
 * 格式化日期为统一格式：yyyy-MM-dd HH:mm:ss ±HH:mm
 * @param string $dateStr - ISO 8601 日期字符串
 * @return string 格式化后的日期
 */
function formatDate($dateStr) {
  if (empty($dateStr)) return '';
  $date = new DateTime($dateStr);
  $year = $date->format('Y');
  $month = $date->format('m');
  $day = $date->format('d');
  $hours = $date->format('H');
  $minutes = $date->format('i');
  $seconds = $date->format('s');

  /* 获取时区偏移 */
  $offset = $date->getOffset();
  $offsetHours = intdiv(abs($offset), 3600);
  $offsetMinutes = (abs($offset) % 3600) / 60;
  $sign = $offset >= 0 ? '+' : '-';
  $tzOffset = $sign . str_pad($offsetHours, 2, '0', STR_PAD_LEFT) . ':' . str_pad($offsetMinutes, 2, '0', STR_PAD_LEFT);

  return "$year-$month-$day $hours:$minutes:$seconds $tzOffset";
}

/**
 * 更新主博客列表（src/main.js 中的 blogList 数组）
 * @param string $pagesDir - pages 目录路径
 * @return array 包含 count 的结果
 */
function updateBlogList($pagesDir) {
  $mainJsPath = dirname($pagesDir) . '/main.js';

  $db = getPagesMetaDb();
  $result = $db->query('SELECT blog_hash_id, title, topic, content, created_at, updated_at FROM pages_meta ORDER BY updated_at DESC');
  if (!$result) {
    throw new Exception('数据库查询失败');
  }

  $blogs = [];
  while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    /* 生成摘要：内容前100字 */
    $content = $row['content'] ?? '';
    $summary = mb_substr(strip_tags($content), 0, 100);
    if (mb_strlen(strip_tags($content)) > 100) {
      $summary .= '...';
    }

    /* src/main.js 使用更新时间 */
    $blogs[] = [
      'id' => $row['blog_hash_id'],
      'title' => $row['title'],
      'url' => 'pages/' . $row['blog_hash_id'] . '/',
      'date' => formatDate($row['updated_at']),
      'isoDate' => $row['updated_at'],
      'topic' => $row['topic'] ?? '',
      'summary' => $summary
    ];
  }

  $db->close();

  /* 确保目录存在且可写 */
  $dir = dirname($mainJsPath);
  if (!is_dir($dir)) {
    if (!mkdir($dir, 0755, true)) {
      throw new Exception('无法创建目录：' . $dir);
    }
  }

  /* 转义单引号 */
  $escSiteName = addcslashes(SITE_NAME, "'");
  $escAuthorName = addcslashes(AUTHOR_NAME, "'");
  $escAuthorUrl = addcslashes(AUTHOR_URL, "'");
  $escProjectName = addcslashes(PROJECT_NAME, "'");
  $escProjectUrl = addcslashes(PROJECT_URL, "'");

  /* 生成 main.js 内容 */
  $jsContent = "/*
  文件名：main.js
  描述：博客空间主页逻辑（含博客列表数组）
  作者：" . AUTHOR_NAME . "
  日期：" . date('Y-m-d') . "
  注意：此文件由 sync_list.php 自动生成，请勿手动编辑
*/

/* 站点配置 */
const SITE_NAME = '" . $escSiteName . "';
const AUTHOR_NAME = '" . $escAuthorName . "';
const AUTHOR_URL = '" . $escAuthorUrl . "';
const PROJECT_NAME = '" . $escProjectName . "';
const PROJECT_URL = '" . $escProjectUrl . "';
const COPYRIGHT_YEAR = '" . COPYRIGHT_YEAR . "';

/* 博客列表数据 */
const blogList = " . json_encode($blogs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . ";

/**
 * 渲染页面动态内容
 */
function renderPageContent() {
  document.querySelectorAll('[data-site-name]').forEach(el => {
    el.textContent = SITE_NAME;
  });
  document.title = SITE_NAME;

  const footer = document.querySelector('.site-footer p');
  if (footer) {
    footer.innerHTML = '&copy; ' + COPYRIGHT_YEAR + ' <a href=\"' + AUTHOR_URL + '\" target=\"_blank\" rel=\"noopener noreferrer\">' + AUTHOR_NAME + '</a>. Powered by <a href=\"' + PROJECT_URL + '\" target=\"_blank\" rel=\"noopener noreferrer\">' + PROJECT_NAME + '</a>.';
  }
}

/**
 * 渲染博客列表到页面
 */
function renderBlogList() {
  const container = document.getElementById('blogList');
  if (!container) return;

  if (blogList.length === 0) {
    container.innerHTML = `
      <article class=\"blog-empty\">
        <p>暂无博客内容，请前往 <a href=\"mgr/\">管理端</a> 创建。</p>
      </article>
    `;
    return;
  }

  /* 按日期降序排列 */
  const sorted = [...blogList].sort((a, b) => b.date.localeCompare(a.date));

  container.innerHTML = sorted.map(blog => {
    const topicHtml = blog.topic ? blog.topic.split(',').map(t => `<span class=\"topic-tag\">\${escapeHtml(t.trim())}</span>`).join('') : '';
    return `
    <article class=\"blog-card\">
      <h2 class=\"blog-card-title\">
        <a href=\"\${blog.url}\">\${escapeHtml(blog.title)}</a>
      </h2>
      <div class=\"blog-card-meta\">
        <time class=\"blog-card-date\" datetime=\"\${blog.isoDate}\">\${blog.date}</time>
        \${topicHtml ? `<div class=\"blog-card-topics\">\${topicHtml}</div>` : ''}
      </div>
      \${blog.summary ? `<p class=\"blog-card-summary\">\${escapeHtml(blog.summary)}</p>` : ''}
    </article>
    `;
  }).join('');
}

/**
 * HTML 转义，防止 XSS
 * @param {string} str - 需要转义的字符串
 * @returns {string} 转义后的字符串
 */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

/* 页面加载时渲染 */
document.addEventListener('DOMContentLoaded', () => {
  renderPageContent();
  renderBlogList();
});
";

  /* 使用临时文件避免文件锁定问题 */
  $tempPath = $mainJsPath . '.tmp';
  $writeResult = file_put_contents($tempPath, $jsContent, LOCK_EX);
  if ($writeResult === false) {
    throw new Exception('无法写入临时文件');
  }

  /* 原子性替换 */
  if (file_exists($mainJsPath)) {
    if (!unlink($mainJsPath)) {
      usleep(100000);
      unlink($mainJsPath);
    }
  }
  if (!rename($tempPath, $mainJsPath)) {
    throw new Exception('无法替换 main.js 文件');
  }

  return ['count' => count($blogs)];
}
