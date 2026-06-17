/*
  文件名：main.js
  描述：管理端前端主逻辑
  作者：JularDepick
  日期：2026-06-17
*/

/* 调试模式 */
const _debug = true;

/**
 * 输出调试信息
 * @param {string} module - 模块名称（中文）
 * @param {string} message - 调试信息
 * @param {*} data - 附加数据
 */
function debugLog(module, message, data = null) {
  if (!_debug) return;
  const prefix = `[${module}]`;
  if (data !== null) {
    console.log(`${prefix} ${message}`, data);
  } else {
    console.log(`${prefix} ${message}`);
  }
}

/**
 * 输出调试警告
 * @param {string} module - 模块名称（中文）
 * @param {string} message - 警告信息
 * @param {*} data - 附加数据
 */
function debugWarn(module, message, data = null) {
  if (!_debug) return;
  const prefix = `[${module}]`;
  if (data !== null) {
    console.warn(`${prefix} ${message}`, data);
  } else {
    console.warn(`${prefix} ${message}`);
  }
}

/**
 * 输出调试错误
 * @param {string} module - 模块名称（中文）
 * @param {string} message - 错误信息
 * @param {*} data - 附加数据
 */
function debugError(module, message, data = null) {
  if (!_debug) return;
  const prefix = `[${module}]`;
  if (data !== null) {
    console.error(`${prefix} ${message}`, data);
  } else {
    console.error(`${prefix} ${message}`);
  }
}

debugLog('初始化', '管理端初始化开始');

/* 站点配置 */
const SITE_NAME = 'MicroBlog';
const AUTHOR_NAME = 'JularDepick';
const AUTHOR_URL = 'https://github.com/JularDepick';
const PROJECT_NAME = 'MicroBlog-GeneralManager';
const PROJECT_URL = 'https://github.com/JularDepick/MicroBlog-GeneralManager';
const VERSION = 'v1.0';
const COPYRIGHT_YEAR = '2026';

/* API 基础路径 */
const API_BASE = 'api';

/* Token 存储键名（仅 token 和 username 存入 localStorage） */
const TOKEN_KEY = 'mbgmgr_token';
const USERNAME_KEY = 'mbgmgr_username';

/* 当前用户权限（内存变量，页面刷新后需重新获取） */
let currentPermission = null;

/* 当前话题列表 */
let topicList = [];

/* 二次确认定时器 */
let confirmTimers = {};

/* 当前排序状态 */
let sortState = {
  field: 'created_at',
  order: 'desc'
};

/**
 * 发送 API 请求
 * @param {string} endpoint - API 端点路径
 * @param {Object} options - 请求选项
 * @returns {Promise<Object>} 响应数据
 */
async function apiRequest(endpoint, options = {}) {
  const token = localStorage.getItem(TOKEN_KEY);
  debugLog('接口', `请求 ${options.method || 'GET'} ${endpoint}`, { token: token ? '***' : null });

  const headers = {
    'Content-Type': 'application/json',
    ...options.headers
  };
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const startTime = Date.now();
  const response = await fetch(`${API_BASE}/${endpoint}`, {
    ...options,
    headers
  });

  const data = await response.json();
  const duration = Date.now() - startTime;

  debugLog('接口', `响应 ${endpoint} (${duration}ms)`, { code: data.code, message: data.message });

  if (data.code !== 0) {
    debugError('接口', `请求失败: ${endpoint}`, data);
    throw new Error(data.message || '请求失败');
  }
  return data;
}

/**
 * 显示消息提示
 * @param {HTMLElement} element - 消息元素
 * @param {string} message - 消息内容
 * @param {string} type - 消息类型：success 或 error
 */
function showMessage(element, message, type = 'error') {
  element.textContent = message;
  element.className = `auth-message ${type}`;
  element.style.display = 'block';
}

/**
 * 清除消息提示
 * @param {HTMLElement} element - 消息元素
 */
function clearMessage(element) {
  element.textContent = '';
  element.style.display = 'none';
}

/**
 * 显示 Toast 提示
 * @param {string} message - 提示内容
 * @param {string} type - 类型：success、error、info
 * @param {number} duration - 显示时长（毫秒）
 */
function showToast(message, type = 'info', duration = 3000) {
  const container = document.getElementById('toastContainer');
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  container.appendChild(toast);

  /* 触发动画 */
  requestAnimationFrame(() => {
    toast.classList.add('toast-show');
  });

  /* 自动关闭 */
  setTimeout(() => {
    toast.classList.remove('toast-show');
    toast.addEventListener('transitionend', () => toast.remove());
  }, duration);
}

/**
 * 检查登录状态
 * @returns {boolean} 是否已登录
 */
function isLoggedIn() {
  const token = localStorage.getItem(TOKEN_KEY);
  const username = localStorage.getItem(USERNAME_KEY);
  return !!(token && username);
}

/**
 * 检查是否有创建权限（第1位）
 * @returns {boolean}
 */
function canCreate() {
  return currentPermission !== null && currentPermission[0] === '1';
}

/**
 * 检查是否有删除权限（第2位）
 * @returns {boolean}
 */
function canDelete() {
  return currentPermission !== null && currentPermission[1] === '1';
}

/**
 * 检查是否有查看权限（第3位）
 * @returns {boolean}
 */
function canView() {
  return currentPermission !== null && currentPermission[2] === '1';
}

/**
 * 检查是否有修改权限（第4位）
 * @returns {boolean}
 */
function canUpdate() {
  return currentPermission !== null && currentPermission[3] === '1';
}

/**
 * 获取当前用户权限
 */
async function loadPermission() {
  debugLog('认证', '加载用户权限');
  try {
    const data = await apiRequest('user_info.php');
    currentPermission = data.data.permission;
    debugLog('认证', '权限加载成功', { permission: currentPermission });
  } catch (error) {
    currentPermission = null;
    debugError('认证', '权限加载失败', error);
  }
}

/**
 * 渲染页面动态内容
 */
function renderPageContent() {
  /* 站点名称 */
  document.querySelectorAll('[data-site-name]').forEach(el => {
    el.textContent = SITE_NAME;
  });

  /* Footer 内容 */
  const footer = document.querySelector('.admin-footer p');
  if (footer) {
    footer.innerHTML = `&copy; ${COPYRIGHT_YEAR} <a href="${AUTHOR_URL}" target="_blank" rel="noopener noreferrer">${AUTHOR_NAME}</a>. <a href="${PROJECT_URL}" target="_blank" rel="noopener noreferrer">${PROJECT_NAME}</a> ${VERSION}`;
  }
}

/**
 * 切换面板显示
 * @param {string} panelId - 要显示的面板 ID
 */
function showPanel(panelId) {
  debugLog('界面', `切换面板: ${panelId}`);
  const panels = ['authPanel', 'blogListPanel', 'blogEditorPanel'];
  panels.forEach(id => {
    document.getElementById(id).style.display = id === panelId ? 'block' : 'none';
  });
}

/**
 * 更新 UI 登录状态
 */
async function updateAuthUI() {
  debugLog('界面', '更新登录状态 UI');

  const adminUser = document.getElementById('adminUser');
  const usernameDisplay = document.getElementById('usernameDisplay');
  const createBlogBtn = document.getElementById('createBlogBtn');

  if (isLoggedIn()) {
    debugLog('界面', '用户已登录', { username: localStorage.getItem(USERNAME_KEY) });
    showPanel('blogListPanel');
    adminUser.style.display = 'flex';
    usernameDisplay.textContent = localStorage.getItem(USERNAME_KEY);

    /* 加载权限 */
    await loadPermission();

    /* 根据权限显示/隐藏新建按钮 */
    const canCreateBlog = canCreate();
    createBlogBtn.style.display = canCreateBlog ? 'inline-flex' : 'none';
    debugLog('界面', '权限应用完成', { canCreate: canCreateBlog, permission: currentPermission });

    loadBlogList();
  } else {
    debugLog('界面', '用户未登录');
    showPanel('authPanel');
    adminUser.style.display = 'none';
    currentPermission = null;
  }
}

/**
 * 处理登录
 * @param {Event} event - 表单提交事件
 */
async function handleLogin(event) {
  event.preventDefault();
  const form = event.target;
  const messageEl = document.getElementById('loginMessage');
  clearMessage(messageEl);

  const username = form.username.value.trim();
  const password = form.password.value;

  debugLog('认证', `登录尝试: ${username}`);

  if (!username || !password) {
    debugWarn('认证', '登录失败: 用户名或密码为空');
    showMessage(messageEl, '请填写用户名和密码');
    return;
  }

  try {
    const data = await apiRequest('user_login.php', {
      method: 'POST',
      body: JSON.stringify({ username, password })
    });

    localStorage.setItem(TOKEN_KEY, data.data.token);
    localStorage.setItem(USERNAME_KEY, username);
    debugLog('认证', `登录成功: ${username}`, { token: '***', deadline: data.data.deadline });
    form.reset();
    await updateAuthUI();
    showToast('登录成功', 'success');
  } catch (error) {
    debugError('认证', `登录失败: ${username}`, error);
    showMessage(messageEl, error.message);
  }
}

/**
 * 处理退出登录
 */
function handleLogout() {
  debugLog('认证', '退出登录');
  const token = localStorage.getItem(TOKEN_KEY);
  /* 调用退出 API 清除 token */
  apiRequest('user_logout.php', {
    method: 'POST',
    body: JSON.stringify({ token })
  }).catch(() => { /* 忽略退出失败 */ });

  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USERNAME_KEY);
  currentPermission = null;
  debugLog('认证', '退出完成，清除本地状态');
  updateAuthUI();
}

/**
 * 返回博客列表
 */
function backToList() {
  showPanel('blogListPanel');
  loadBlogList();
}

/**
 * 加载博客列表
 */
async function loadBlogList() {
  debugLog('博客', '加载博客列表');
  const tbody = document.getElementById('blogTableBody');
  const emptyTip = document.getElementById('emptyTip');

  try {
    const data = await apiRequest('blog_list.php');
    let blogs = data.data.blogs || [];

    debugLog('博客', `获取到 ${blogs.length} 篇博客`, blogs);

    if (blogs.length === 0) {
      tbody.innerHTML = '';
      emptyTip.style.display = 'block';
      debugLog('博客', '博客列表为空');
      return;
    }

    emptyTip.style.display = 'none';

    /* 排序 */
    blogs = sortBlogs(blogs, sortState.field, sortState.order);
    debugLog('博客', `排序完成: ${sortState.field} ${sortState.order}`, blogs);

    /* 根据权限生成操作按钮 */
    const actionsHtml = (blogId, mode) => {
      let buttons = [];
      if (canCreate()) {
        buttons.push(`<button class="btn btn-sm btn-copy" data-id="${blogId}">复制</button>`);
      }
      if (canUpdate()) {
        buttons.push(`<button class="btn btn-sm btn-edit" data-id="${blogId}">编辑</button>`);
        buttons.push(`<button class="btn btn-sm btn-generate" data-id="${blogId}" data-mode="${mode}">生成</button>`);
      }
      if (canDelete()) {
        buttons.push(`<button class="btn btn-sm btn-delete" data-id="${blogId}" data-action="delete">删除</button>`);
      }
      return buttons.join('');
    };

    /* 格式化话题标签 */
    const formatTopic = (topic) => {
      if (!topic) return '-';
      return topic.split(',').map(t => `<span class="topic-tag">${escapeHtml(t.trim())}</span>`).join('');
    };

    tbody.innerHTML = blogs.map((blog, index) => `
      <tr>
        <td><a href="../pages/${blog.blog_hash_id}/" target="_blank" class="blog-id-link">${index + 1}</a></td>
        <td>${escapeHtml(blog.title)}</td>
        <td class="topic-cell">${formatTopic(blog.topic)}</td>
        <td>${escapeHtml(blog.class_name)}</td>
        <td>${blog.mode === 'spa' ? '独立 SPA' : '依赖模板'}</td>
        <td>${formatDate(blog.created_at)}</td>
        <td>${formatDate(blog.updated_at)}</td>
        <td class="actions">${actionsHtml(blog.blog_hash_id, blog.mode)}</td>
      </tr>
    `).join('');

    debugLog('博客', '博客列表渲染完成');
  } catch (error) {
    debugError('博客', '加载博客列表失败', error);
    tbody.innerHTML = `<tr><td colspan="8" class="error">${escapeHtml(error.message)}</td></tr>`;
  }
}

/**
 * 博客列表排序
 * @param {Array} blogs - 博客数组
 * @param {string} field - 排序字段
 * @param {string} order - 排序方向 (asc/desc)
 * @returns {Array} 排序后的数组
 */
function sortBlogs(blogs, field, order) {
  const sorted = [...blogs];
  sorted.sort((a, b) => {
    let valA = a[field] || '';
    let valB = b[field] || '';

    /* 日期字段特殊处理 */
    if (field === 'created_at' || field === 'updated_at') {
      valA = new Date(valA).getTime();
      valB = new Date(valB).getTime();
    } else {
      /* 字符串字段转小写比较 */
      valA = String(valA).toLowerCase();
      valB = String(valB).toLowerCase();
    }

    if (valA < valB) return order === 'asc' ? -1 : 1;
    if (valA > valB) return order === 'asc' ? 1 : -1;
    return 0;
  });
  return sorted;
}

/**
 * 格式化日期
 * @param {string} dateStr - ISO 8601 日期字符串
 * @returns {string} 格式化后的日期，格式：yyyy-MM-dd HH:mm:ss ±HH:mm
 */
function formatDate(dateStr) {
  if (!dateStr) return '-';
  const date = new Date(dateStr);

  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  const hours = String(date.getHours()).padStart(2, '0');
  const minutes = String(date.getMinutes()).padStart(2, '0');
  const seconds = String(date.getSeconds()).padStart(2, '0');

  /* 获取时区偏移 */
  const offset = -date.getTimezoneOffset();
  const offsetHours = Math.floor(Math.abs(offset) / 60);
  const offsetMinutes = Math.abs(offset) % 60;
  const offsetSign = offset >= 0 ? '+' : '-';
  const tzOffset = `${offsetSign}${String(offsetHours).padStart(2, '0')}:${String(offsetMinutes).padStart(2, '0')}`;

  return `${year}-${month}-${day} ${hours}:${minutes}:${seconds} ${tzOffset}`;
}

/**
 * HTML 转义
 * @param {string} str - 需要转义的字符串
 * @returns {string} 转义后的字符串
 */
function escapeHtml(str) {
  if (!str) return '';
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

/**
 * 渲染话题标签
 */
function renderTopics() {
  const container = document.getElementById('topicTags');
  const input = document.getElementById('topicInput');
  const hiddenInput = document.getElementById('blogTopic');

  container.innerHTML = topicList.map((topic, index) => `
    <span class="topic-tag-item">
      ${escapeHtml(topic)}
      <button type="button" class="topic-tag-remove" data-index="${index}">&times;</button>
    </span>
  `).join('');

  /* 同步到隐藏字段 */
  hiddenInput.value = topicList.join(',');

  /* 聚焦输入框 */
  input.focus();
}

/**
 * 添加话题
 * @param {string} topic - 话题文本
 */
function addTopic(topic) {
  const trimmed = topic.trim();
  if (!trimmed) return;

  debugLog('话题', `添加话题: ${trimmed}`);

  /* 去重 */
  if (topicList.includes(trimmed)) {
    debugWarn('话题', `话题已存在: ${trimmed}`);
    showToast('话题已存在', 'error');
    return;
  }

  topicList.push(trimmed);
  debugLog('话题', `话题添加成功: ${trimmed}`, topicList);
  renderTopics();
}

/**
 * 移除话题
 * @param {number} index - 话题索引
 */
function removeTopic(index) {
  const removed = topicList[index];
  debugLog('话题', `移除话题: ${removed} (索引: ${index})`);
  topicList.splice(index, 1);
  debugLog('话题', '话题移除完成', topicList);
  renderTopics();
}

/**
 * 设置话题（编辑时加载）
 * @param {string} topicStr - 逗号分隔的话题字符串
 */
function setTopics(topicStr) {
  topicList = topicStr ? topicStr.split(',').map(t => t.trim()).filter(t => t) : [];
  renderTopics();
}

/**
 * 初始化话题输入事件
 */
function initTopicInput() {
  const input = document.getElementById('topicInput');
  const container = document.getElementById('topicContainer');

  /* 输入逗号时添加话题 */
  input.addEventListener('input', (e) => {
    const value = input.value;
    if (value.includes(',')) {
      const parts = value.split(',');
      parts.forEach((part, i) => {
        if (i < parts.length - 1) {
          addTopic(part);
        }
      });
      input.value = parts[parts.length - 1];
    }
  });

  /* 回车时添加话题 */
  input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      addTopic(input.value);
      input.value = '';
    }

    /* 退格键删除最后一个话题（输入框为空时） */
    if (e.key === 'Backspace' && input.value === '' && topicList.length > 0) {
      topicList.pop();
      renderTopics();
    }
  });

  /* 点击容器时聚焦输入框 */
  container.addEventListener('click', () => {
    input.focus();
  });

  /* 删除话题按钮（事件委托） */
  container.addEventListener('click', (e) => {
    const removeBtn = e.target.closest('.topic-tag-remove');
    if (removeBtn) {
      const index = parseInt(removeBtn.dataset.index);
      removeTopic(index);
    }
  });
}

/**
 * 打开新建博客编辑器
 */
async function openCreateEditor() {
  debugLog('编辑器', '打开新建博客编辑器');
  const title = document.getElementById('editorTitle');
  const submitBtn = document.getElementById('editorSubmitBtn');

  title.textContent = '新建博客';
  submitBtn.textContent = '创建';

  document.getElementById('blogId').value = '';
  document.getElementById('blogForm').reset();
  setTopics('');

  await loadTemplateOptions();
  showPanel('blogEditorPanel');
  debugLog('编辑器', '新建编辑器已打开');
}

/**
 * 打开编辑博客编辑器
 * @param {string} blogId - 博客 ID
 */
async function openEditEditor(blogId) {
  debugLog('编辑器', `打开编辑博客编辑器: ${blogId}`);
  const title = document.getElementById('editorTitle');
  const submitBtn = document.getElementById('editorSubmitBtn');

  title.textContent = '编辑博客';
  submitBtn.textContent = '保存';

  try {
    const data = await apiRequest(`blog_detail.php?id=${blogId}`);
    const blog = data.data;

    debugLog('编辑器', '博客详情加载成功', blog);

    document.getElementById('blogId').value = blog.blog_hash_id;
    document.getElementById('blogTitle').value = blog.title;
    setTopics(blog.topic || '');
    document.getElementById('blogContent').value = blog.content || '';

    await loadTemplateOptions();
    document.getElementById('blogClass').value = blog.class_name;
    document.getElementById('blogMode').value = blog.mode;

    showPanel('blogEditorPanel');
    debugLog('编辑器', '编辑器已打开');
  } catch (error) {
    debugError('编辑器', '加载博客详情失败', error);
    showToast('加载博客详情失败：' + error.message, 'error');
  }
}

/**
 * 加载模板选项
 */
async function loadTemplateOptions() {
  const select = document.getElementById('blogClass');

  try {
    const data = await apiRequest('template_list.php');
    const templates = data.data.templates || [];

    select.innerHTML = templates.map(t => `
      <option value="${escapeHtml(t.name)}">${escapeHtml(t.name)}</option>
    `).join('');

    if (templates.length === 0) {
      select.innerHTML = '<option value="">暂无可用模板</option>';
    }
  } catch (error) {
    select.innerHTML = '<option value="">加载模板失败</option>';
  }
}

/**
 * 处理博客表单提交
 * @param {Event} event - 表单提交事件
 */
async function handleBlogSubmit(event) {
  event.preventDefault();
  const form = event.target;
  const blogId = form.blog_id.value;

  const payload = {
    title: form.title.value.trim(),
    topic: form.topic.value.trim(),
    content: form.content.value,
    class_name: form.class_name.value,
    mode: form.mode.value
  };

  debugLog('博客', `提交博客表单: ${blogId ? '编辑' : '新建'}`, payload);

  try {
    if (blogId) {
      /* 编辑模式 */
      payload.blog_hash_id = blogId;
      debugLog('博客', `更新博客: ${blogId}`);
      await apiRequest('blog_update.php', {
        method: 'POST',
        body: JSON.stringify(payload)
      });
      debugLog('博客', `博客更新成功: ${blogId}`);
      showToast('博客更新成功', 'success');
    } else {
      /* 新建模式 */
      debugLog('博客', '创建新博客');
      await apiRequest('blog_create.php', {
        method: 'POST',
        body: JSON.stringify(payload)
      });
      debugLog('博客', '博客创建成功');
      showToast('博客创建成功', 'success');
    }

    backToList();
  } catch (error) {
    debugError('博客', '博客操作失败', error);
    showToast('操作失败：' + error.message, 'error');
  }
}

/**
 * 处理复制博客
 * @param {string} blogId - 源博客 ID
 */
async function handleCopyBlog(blogId) {
  debugLog('博客', `复制博客: ${blogId}`);
  try {
    const data = await apiRequest('blog_copy.php', {
      method: 'POST',
      body: JSON.stringify({ blog_hash_id: blogId })
    });
    debugLog('博客', `博客复制成功: ${blogId}`, data.data);
    showToast('博客复制成功', 'success');
    loadBlogList();
  } catch (error) {
    debugError('博客', `复制失败: ${blogId}`, error);
    showToast('复制失败：' + error.message, 'error');
  }
}

/**
 * 处理同步列表
 */
async function handleSyncList() {
  debugLog('同步', '开始同步博客列表');
  const btn = document.getElementById('syncListBtn');
  btn.disabled = true;
  btn.textContent = '同步中...';

  try {
    const data = await apiRequest('sync_list.php', {
      method: 'POST'
    });
    debugLog('同步', `同步成功，共 ${data.data.count} 篇博客`, data.data);
    showToast(`列表同步成功，共 ${data.data.count} 篇博客`, 'success');
  } catch (error) {
    debugError('同步', '同步失败', error);
    showToast('同步失败：' + error.message, 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = '同步列表';
    debugLog('同步', '同步操作完成');
  }
}

/**
 * 处理删除博客（二次确认）
 * @param {string} blogId - 博客 ID
 * @param {HTMLElement} btn - 触发按钮
 */
function handleDeleteBlog(blogId, btn) {
  debugLog('博客', `删除按钮点击: ${blogId}`, { action: btn.dataset.action });

  /* 如果已经在确认状态，执行删除 */
  if (btn.dataset.action === 'confirm') {
    clearTimeout(confirmTimers[blogId]);
    delete confirmTimers[blogId];
    debugLog('博客', `确认删除: ${blogId}`);
    executeDeleteBlog(blogId);
    return;
  }

  /* 进入确认状态 */
  btn.dataset.action = 'confirm';
  btn.textContent = '确认';
  btn.classList.add('btn-confirm');
  debugLog('博客', `进入删除确认状态: ${blogId}`);

  /* 3秒后回退 */
  confirmTimers[blogId] = setTimeout(() => {
    btn.dataset.action = 'delete';
    btn.textContent = '删除';
    btn.classList.remove('btn-confirm');
    delete confirmTimers[blogId];
    debugLog('博客', `删除确认超时回退: ${blogId}`);
  }, 3000);
}

/**
 * 执行删除博客
 * @param {string} blogId - 博客 ID
 */
async function executeDeleteBlog(blogId) {
  debugLog('博客', `执行删除博客: ${blogId}`);
  try {
    await apiRequest('blog_delete.php', {
      method: 'POST',
      body: JSON.stringify({ blog_hash_id: blogId })
    });
    debugLog('博客', `博客删除成功: ${blogId}`);
    showToast('博客删除成功', 'success');
    loadBlogList();
  } catch (error) {
    debugError('博客', `删除失败: ${blogId}`, error);
    showToast('删除失败：' + error.message, 'error');
  }
}

/**
 * 处理生成博客
 * @param {string} blogId - 博客 ID
 * @param {string} mode - 生成模式
 */
async function handleGenerateBlog(blogId, mode) {
  debugLog('生成', `生成博客: ${blogId} (模式: ${mode})`);
  try {
    const data = await apiRequest('generate.php', {
      method: 'POST',
      body: JSON.stringify({ blog_hash_id: blogId, mode })
    });
    debugLog('生成', `博客生成成功: ${blogId}`, data.data);
    showToast('博客生成成功', 'success');
  } catch (error) {
    debugError('生成', `生成失败: ${blogId}`, error);
    showToast('生成失败：' + error.message, 'error');
  }
}

/**
 * 初始化事件监听
 */
function initEventListeners() {
  /* 登录表单 */
  document.getElementById('loginForm').addEventListener('submit', handleLogin);

  /* 退出按钮 */
  document.getElementById('logoutBtn').addEventListener('click', handleLogout);

  /* 新建博客按钮 */
  document.getElementById('createBlogBtn').addEventListener('click', openCreateEditor);

  /* 同步列表按钮 */
  document.getElementById('syncListBtn').addEventListener('click', handleSyncList);

  /* 排序选择 */
  document.getElementById('sortSelect').addEventListener('change', (e) => {
    const [field, order] = e.target.value.split('_');
    sortState.field = field;
    sortState.order = order;
    debugLog('排序', `排序变更: ${field} ${order}`);
    loadBlogList();
  });

  /* 编辑器返回按钮 */
  document.getElementById('editorBackBtn').addEventListener('click', backToList);

  /* 编辑器提交按钮 */
  document.getElementById('editorSubmitBtn').addEventListener('click', () => {
    document.getElementById('blogForm').requestSubmit();
  });

  /* 博客表单提交 */
  document.getElementById('blogForm').addEventListener('submit', handleBlogSubmit);

  /* 话题输入 */
  initTopicInput();

  /* 博客表格操作按钮（事件委托） */
  document.getElementById('blogTableBody').addEventListener('click', (event) => {
    const btn = event.target.closest('button');
    if (!btn) return;

    const blogId = btn.dataset.id;
    if (btn.classList.contains('btn-copy')) {
      handleCopyBlog(blogId);
    } else if (btn.classList.contains('btn-edit')) {
      openEditEditor(blogId);
    } else if (btn.classList.contains('btn-generate')) {
      handleGenerateBlog(blogId, btn.dataset.mode);
    } else if (btn.classList.contains('btn-delete')) {
      handleDeleteBlog(blogId, btn);
    }
  });
}

/* 初始化 */
document.addEventListener('DOMContentLoaded', () => {
  debugLog('初始化', 'DOMContentLoaded 事件触发');
  renderPageContent();
  debugLog('初始化', '页面内容渲染完成');
  initEventListeners();
  debugLog('初始化', '事件监听器初始化完成');
  updateAuthUI();
  debugLog('初始化', '管理端初始化完成');
});
