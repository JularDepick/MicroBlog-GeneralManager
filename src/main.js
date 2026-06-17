/*
  文件名：main.js
  描述：博客空间主页逻辑（含博客列表数组）
  作者：JularDepick
  日期：2026-06-18
  注意：此文件由 generate.php 自动生成，请勿手动编辑
*/

/* 站点配置 */
const SITE_NAME = 'MicroBlog';
const AUTHOR_NAME = 'JularDepick';
const AUTHOR_URL = 'https://github.com/JularDepick';
const PROJECT_NAME = 'MicroBlog-GeneralManager';
const PROJECT_URL = 'https://github.com/JularDepick/MicroBlog-GeneralManager';
const COPYRIGHT_YEAR = '2026';

/* 博客列表数据 */
const blogList = [
    {
        "id": "84b431a179f003b2e95d68770e5067c4",
        "title": "Hello, MicroBlog-GeneralManager !",
        "url": "pages\/84b431a179f003b2e95d68770e5067c4\/",
        "date": "2026-06-18 01:42:46 +08:00",
        "isoDate": "2026-06-18T01:42:46+08:00",
        "topic": "Hello,Welcome",
        "summary": "Hello, MicroBlog-GeneralManager !"
    }
];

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
    footer.innerHTML = '&copy; ' + COPYRIGHT_YEAR + ' <a href="' + AUTHOR_URL + '" target="_blank" rel="noopener noreferrer">' + AUTHOR_NAME + '</a>. Powered by <a href="' + PROJECT_URL + '" target="_blank" rel="noopener noreferrer">' + PROJECT_NAME + '</a>.';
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
      <article class="blog-empty">
        <p>暂无博客内容，请前往 <a href="mgr/">管理端</a> 创建。</p>
      </article>
    `;
    return;
  }

  /* 按日期降序排列 */
  const sorted = [...blogList].sort((a, b) => b.date.localeCompare(a.date));

  container.innerHTML = sorted.map(blog => {
    const topicHtml = blog.topic ? blog.topic.split(',').map(t => `<span class="topic-tag">${escapeHtml(t.trim())}</span>`).join('') : '';
    return `
    <article class="blog-card">
      <h2 class="blog-card-title">
        <a href="${blog.url}">${escapeHtml(blog.title)}</a>
      </h2>
      <div class="blog-card-meta">
        <time class="blog-card-date" datetime="${blog.isoDate}">${blog.date}</time>
        ${topicHtml ? `<div class="blog-card-topics">${topicHtml}</div>` : ''}
      </div>
      ${blog.summary ? `<p class="blog-card-summary">${escapeHtml(blog.summary)}</p>` : ''}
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
