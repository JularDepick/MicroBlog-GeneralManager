# 使用帮助

> MicroBlog-GeneralManager 详细使用指南

[[English]](./HELP.md)
[[简体中文]](./HELP_zh-CN.md)


# 目录

- [环境配置](#环境配置)
- [初始化设置](#初始化设置)
- [管理端使用](#管理端使用)
- [博客管理](#博客管理)
- [模板系统](#模板系统)
- [权限说明](#权限说明)
- [常见问题](#常见问题)


# 环境配置

## 系统要求

| 组件 | 版本要求 | 说明 |
|------|----------|------|
| PHP | 7.4+ | 需启用 SQLite3 扩展 |
| Web 服务器 | Apache/Nginx/PHP 内置 | 任选其一 |

## PHP 扩展检查

```bash
php -m | grep sqlite3
```

如果未启用，编辑 `php.ini` 取消注释：
```ini
extension=sqlite3
```


# 初始化设置

## 1. 克隆项目

```bash
git clone https://github.com/JularDepick/MicroBlog-GeneralManager.git
cd MicroBlog-GeneralManager
```

## 2. 启动服务器

```bash
php -S localhost:11378 -t src/
```

数据库会在首次 API 请求时自动创建，无需手动初始化。

## 3. 配置管理员账户

编辑 `src/mgr/api/.config.php`，设置站点信息：

```php
define('SITE_NAME', 'My Blog');
define('AUTHOR_NAME', 'Your Name');
```

编辑 `src/mgr/api/account.php`，设置管理员密码：

1. 访问 `http://localhost:11378/mgr/pwd.html`
2. 输入盐值（与 `account.php` 中 `PASSWORD_SALT` 一致）
3. 输入用户名和密码
4. 点击"生成哈希"
5. 将生成的密文复制到 `account.php` 对应位置

```php
define('PASSWORD_SALT', 'your-salt-here');

define('ADMIN_ACCOUNTS', [
  'root'  => '生成的密文',
  'admin' => '生成的密文',
]);
```


# 管理端使用

## 访问地址

- 管理端：`http://localhost:11378/mgr/`
- 博客主页：`http://localhost:11378/`

## 登录

1. 打开管理端页面
2. 输入用户名和密码
3. 点击"登录"

## 界面布局

```
┌─────────────────────────────────────────┐
│  MicroBlog 管理端          [用户名] [退出] │
├─────────────────────────────────────────┤
│  博客管理                    [同步列表] [新建博客] │
│  ┌─────────────────────────────────────┐│
│  │ 排序：[创建时间↓]                    ││
│  ├─────────────────────────────────────┤│
│  │ 编号 │ 标题 │ 话题 │ 模板 │ 模式 │ 时间 │ 操作 ││
│  │ ...  │ ...  │ ...  │ ...  │ ...  │ ... │ ... ││
│  └─────────────────────────────────────┘│
└─────────────────────────────────────────┘
```


# 博客管理

## 创建博客

1. 点击"新建博客"按钮
2. 填写表单：
   - **博客标题**：必填
   - **博客话题**：可选，逗号分隔（如：技术,前端,JavaScript）
   - **模板分类**：选择模板
   - **生成模式**：独立 SPA 或依赖模板
   - **博客内容**：支持 Markdown 和 HTML
3. 点击"创建"

## 编辑博客

1. 在列表中点击"编辑"按钮
2. 修改内容
3. 点击"保存"

## 复制博客

1. 在列表中点击"复制"按钮
2. 系统自动创建副本（标题添加"（副本）"后缀）

## 删除博客

1. 点击"删除"按钮
2. 按钮变为"确认"状态（3秒内有效）
3. 再次点击"确认"完成删除

## 生成博客

1. 在列表中点击"生成"按钮
2. 系统自动生成静态页面
3. 生成完成后可通过编号链接访问

## 排序列表

使用排序下拉框选择排序方式：
- 创建时间↓/↑
- 更新时间↓/↑
- 标题↓/↑
- 话题↓/↑
- 模板↓/↑
- 模式↓/↑

## 同步列表

点击"同步列表"按钮，将数据库中的博客信息同步到前端主页。


# 模板系统

## 模板目录结构

```
src/mgr/blank/
└── default/          # 默认模板
    ├── index.html    # 模板 HTML
    ├── main.js       # 模板 JavaScript
    └── style.css     # 模板样式
```

## 添加新模板

1. 在 `src/mgr/blank/` 下创建新目录（如 `my-template`）
2. 添加三个必需文件：`index.html`、`main.js`、`style.css`
3. 在 `index.html` 中使用模板变量：
   - `{{BLOG_TITLE}}` - 博客标题
   - `{{BLOG_CONTENT}}` - 博客内容
   - `{{BLOG_TOPICS}}` - 博客话题
   - `{{BLOG_CREATED_DATE}}` - 创建时间
   - `{{BLOG_UPDATED_DATE}}` - 更新时间

## 生成模式

### 独立 SPA 模式

每个博客包含完整的 `index.html + main.js + style.css`，可独立部署。

生成结果：
```
pages/<blog-id>/
├── index.html
├── main.js
└── style.css
```

### 依赖模板模式

博客引用 `.assets/` 中的共享资源，减少重复代码。

生成结果：
```
pages/<blog-id>/
└── index.html        # 引用 .assets/ 中的资源

pages/.assets/<template>/
├── main.js           # 共享 JavaScript
└── style.css         # 共享样式
```


# 权限说明

## 权限编码

使用 4 位二进制编码：`C D R U`（创建 删除 查看 修改）

| 编码 | 权限 | 说明 |
|------|------|------|
| 1111 | 增删查改 | root 用户默认权限 |
| 1010 | 增查 | admin 用户默认权限 |
| 0010 | 仅查看 | guest 用户默认权限 |

## 默认账户

| 用户名 | 权限 | 说明 |
|--------|------|------|
| root | 1111 | 最高权限，可执行所有操作 |
| admin | 1010 | 可创建和查看，不可修改删除 |
| guest | 0010 | 仅可查看 |

## 权限对应功能

| 操作 | root | admin | guest |
|------|------|-------|-------|
| 查看博客列表 | ✓ | ✓ | ✓ |
| 创建博客 | ✓ | ✓ | ✗ |
| 编辑博客 | ✓ | ✗ | ✗ |
| 删除博客 | ✓ | ✗ | ✗ |
| 生成博客 | ✓ | ✗ | ✗ |
| 复制博客 | ✓ | ✓ | ✗ |


# 常见问题

## Q: 数据库在哪里？

数据库文件位于 `src/mgr/api/sqlite-db/` 目录下：
- `mbgmgr-token.db` - 登录 Token
- `pages-meta.db` - 博客元数据

首次请求 API 时自动创建。

## Q: 如何修改站点名称？

编辑 `src/mgr/api/.config.php`：
```php
define('SITE_NAME', '你的站点名称');
```

修改后需点击"同步列表"更新前端主页。

## Q: 忘记密码怎么办？

1. 访问 `http://localhost:11378/mgr/pwd.html`
2. 生成新的密码哈希
3. 更新 `account.php` 中的密文

## Q: 如何备份？

备份以下内容：
- `src/mgr/api/.config.php` - 站点配置
- `src/mgr/api/account.php` - 账户配置
- `src/mgr/api/sqlite-db/` - 数据库文件
- `src/mgr/blank/` - 自定义模板
- `src/pages/` - 生成的博客页面

## Q: 如何部署到生产环境？

1. 将 `src/` 目录部署到 Web 服务器
2. 配置 Web 服务器禁止访问 `.db` 文件
3. 确保 `src/mgr/api/sqlite-db/` 目录可写
4. 修改 `.config.php` 中的站点信息

## Q: 生成的页面在哪里？

生成的博客页面位于 `src/pages/<blog-id>/` 目录下。


---

*最后更新：2026-06-18*
