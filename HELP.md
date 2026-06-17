# Help

> MicroBlog-GeneralManager Detailed Usage Guide

[[English]](./HELP.md)
[[简体中文]](./HELP_zh-CN.md)


# Table of Contents

- [Environment Setup](#environment-setup)
- [Initialization](#initialization)
- [Admin Panel](#admin-panel)
- [Blog Management](#blog-management)
- [Template System](#template-system)
- [Permissions](#permissions)
- [FAQ](#faq)


# Environment Setup

## System Requirements

| Component | Version | Description |
|-----------|---------|-------------|
| PHP | 7.4+ | SQLite3 extension required |
| Web Server | Apache/Nginx/PHP built-in | Any of these |

## PHP Extension Check

```bash
php -m | grep sqlite3
```

If not enabled, edit `php.ini` and uncomment:
```ini
extension=sqlite3
```


# Initialization

## 1. Clone Project

```bash
git clone https://github.com/JularDepick/MicroBlog-GeneralManager.git
cd MicroBlog-GeneralManager
```

## 2. Start Server

```bash
php -S localhost:11378 -t src/
```

Database will be automatically created on first API request.

## 3. Configure Admin Account

Edit `src/mgr/api/.config.php` to set site information:

```php
define('SITE_NAME', 'My Blog');
define('AUTHOR_NAME', 'Your Name');
```

Edit `src/mgr/api/account.php` to set admin password:

1. Visit `http://localhost:11378/mgr/pwd.html`
2. Enter salt (same as `PASSWORD_SALT` in `account.php`)
3. Enter username and password
4. Click "Generate Hash"
5. Copy the hash to `account.php`

```php
define('PASSWORD_SALT', 'your-salt-here');

define('ADMIN_ACCOUNTS', [
  'root'  => 'generated-hash',
  'admin' => 'generated-hash',
]);
```


# Admin Panel

## Access URLs

- Admin Panel: `http://localhost:11378/mgr/`
- Blog Homepage: `http://localhost:11378/`

## Login

1. Open admin panel
2. Enter username and password
3. Click "Login"

## Layout

```
┌─────────────────────────────────────────┐
│  MicroBlog Admin         [User] [Logout] │
├─────────────────────────────────────────┤
│  Blog Management           [Sync] [New] │
│  ┌─────────────────────────────────────┐│
│  │ Sort: [Created↓]                    ││
│  ├─────────────────────────────────────┤│
│  │ ID │ Title │ Topic │ Template │ ... ││
│  │ ... │ ...  │ ...   │ ...      │ ... ││
│  └─────────────────────────────────────┘│
└─────────────────────────────────────────┘
```


# Blog Management

## Create Blog

1. Click "New Blog" button
2. Fill in the form:
   - **Title**: Required
   - **Topics**: Optional, comma-separated (e.g., tech,frontend,javascript)
   - **Template**: Select template
   - **Mode**: Standalone SPA or Dependent Template
   - **Content**: Supports Markdown and HTML
3. Click "Create"

## Edit Blog

1. Click "Edit" button in the list
2. Modify content
3. Click "Save"

## Copy Blog

1. Click "Copy" button in the list
2. System automatically creates a copy (title adds " (copy)" suffix)

## Delete Blog

1. Click "Delete" button
2. Button changes to "Confirm" state (valid for 3 seconds)
3. Click "Confirm" again to complete deletion

## Generate Blog

1. Click "Generate" button in the list
2. System generates static page automatically
3. After generation, click ID link to view

## Sort List

Use sort dropdown to select sorting method:
- Created ↓/↑
- Updated ↓/↑
- Title ↓/↑
- Topic ↓/↑
- Template ↓/↑
- Mode ↓/↑

## Sync List

Click "Sync List" button to sync blog information from database to frontend homepage.


# Template System

## Template Directory Structure

```
src/mgr/blank/
└── default/          # Default template
    ├── index.html    # Template HTML
    ├── main.js       # Template JavaScript
    └── style.css     # Template Styles
```

## Add New Template

1. Create new directory under `src/mgr/blank/` (e.g., `my-template`)
2. Add three required files: `index.html`, `main.js`, `style.css`
3. Use template variables in `index.html`:
   - `{{BLOG_TITLE}}` - Blog title
   - `{{BLOG_CONTENT}}` - Blog content
   - `{{BLOG_TOPICS}}` - Blog topics
   - `{{BLOG_CREATED_DATE}}` - Created date
   - `{{BLOG_UPDATED_DATE}}` - Updated date

## Generation Modes

### Standalone SPA Mode

Each blog contains complete `index.html + main.js + style.css`, can be deployed independently.

Output:
```
pages/<blog-id>/
├── index.html
├── main.js
└── style.css
```

### Dependent Template Mode

Blog references shared resources in `.assets/`, reducing duplicate code.

Output:
```
pages/<blog-id>/
└── index.html        # References .assets/ resources

pages/.assets/<template>/
├── main.js           # Shared JavaScript
└── style.css         # Shared Styles
```


# Permissions

## Permission Encoding

Uses 4-bit binary encoding: `C D R U` (Create Delete Read Update)

| Code | Permission | Description |
|------|------------|-------------|
| 1111 | Full Access | root user default |
| 1010 | Create/Read | admin user default |
| 0010 | Read Only | guest user default |

## Default Accounts

| Username | Permission | Description |
|----------|------------|-------------|
| root | 1111 | Highest permission, all operations |
| admin | 1010 | Can create and view, cannot modify/delete |
| guest | 0010 | View only |

## Permission Matrix

| Operation | root | admin | guest |
|-----------|------|-------|-------|
| View Blog List | ✓ | ✓ | ✓ |
| Create Blog | ✓ | ✓ | ✗ |
| Edit Blog | ✓ | ✗ | ✗ |
| Delete Blog | ✓ | ✗ | ✗ |
| Generate Blog | ✓ | ✗ | ✗ |
| Copy Blog | ✓ | ✓ | ✗ |


# FAQ

## Q: Where is the database?

Database files are located in `src/mgr/api/sqlite-db/`:
- `mbgmgr-token.db` - Login tokens
- `pages-meta.db` - Blog metadata

Created automatically on first API request.

## Q: How to change site name?

Edit `src/mgr/api/.config.php`:
```php
define('SITE_NAME', 'Your Site Name');
```

After modification, click "Sync List" to update frontend homepage.

## Q: Forgot password?

1. Visit `http://localhost:11378/mgr/pwd.html`
2. Generate new password hash
3. Update hash in `account.php`

## Q: How to backup?

Backup the following:
- `src/mgr/api/.config.php` - Site configuration
- `src/mgr/api/account.php` - Account configuration
- `src/mgr/api/sqlite-db/` - Database files
- `src/mgr/blank/` - Custom templates
- `src/pages/` - Generated blog pages

## Q: How to deploy to production?

1. Deploy `src/` directory to web server
2. Configure web server to block `.db` file access
3. Ensure `src/mgr/api/sqlite-db/` is writable
4. Update site info in `.config.php`

## Q: Where are generated pages?

Generated blog pages are in `src/pages/<blog-id>/` directory.


---

*Last Updated: 2026-06-18*
