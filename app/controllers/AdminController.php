<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Ad;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Tool;
use App\Services\Auth;
use App\Services\BackupService;
use App\Services\Csrf;
use App\Services\Database;
use App\Services\FileHandler;
use App\Services\Security;
use App\Services\ServerCapabilities;
use App\Services\SitemapGenerator;

class AdminController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        render_view('admin/login', [
            'seo' => seo_meta(['title' => 'Admin Login — ' . setting('site_name', 'FilePro Tools'), 'robots' => 'noindex, nofollow']),
        ], null);
    }

    public function loginSubmit(): void
    {
        if (!Csrf::verifyRequest('admin_login')) {
            flash('error', 'Security token expired. Please try again.');
            redirect('/admin/login');
        }
        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $res = Auth::attempt($email, $password);
        if (!$res['ok']) {
            flash('error', $res['error']);
            redirect('/admin/login');
        }
        flash('success', 'Welcome back, ' . ($res['admin']['name'] ?? 'Admin') . '!');
        redirect('/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been signed out.');
        redirect('/admin/login');
    }

    public function dashboard(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $pdo = Database::pdo();

        $totalTools = (int) $pdo->query('SELECT COUNT(*) FROM tools')->fetchColumn();
        $activeTools = (int) $pdo->query('SELECT COUNT(*) FROM tools WHERE is_active = 1')->fetchColumn();
        $totalToolViews = (int) $pdo->query('SELECT COALESCE(SUM(view_count), 0) FROM tools')->fetchColumn();
        $totalPosts = (int) $pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'")->fetchColumn();
        $unreadMessages = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
        $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $activeAds = (int) $pdo->query('SELECT COUNT(*) FROM advertisements WHERE is_active = 1')->fetchColumn();
        $mostVisited = $pdo->query('SELECT name, slug, subcategory, view_count FROM tools WHERE is_active = 1 ORDER BY view_count DESC, sort_order ASC LIMIT 8')->fetchAll();
        $recentActivity = $pdo->query('SELECT a.name AS admin_name, l.* FROM admin_activity_logs l LEFT JOIN admins a ON a.id = l.admin_id ORDER BY l.created_at DESC LIMIT 10')->fetchAll();
        $caps = ServerCapabilities::detect();

        $this->render('admin/dashboard', [
            'admin' => $admin,
            'pageTitle' => 'Dashboard Overview',
            'stats' => compact('totalTools', 'activeTools', 'totalToolViews', 'totalPosts', 'unreadMessages', 'totalUsers', 'activeAds'),
            'mostVisited' => $mostVisited,
            'recentActivity' => $recentActivity,
            'caps' => $caps,
        ]);
    }

    public function tools(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $search = trim((string) ($_GET['q'] ?? ''));
        $catSlug = trim((string) ($_GET['category'] ?? ''));
        $tools = Tool::adminList($search, $catSlug);
        $this->render('admin/tools', [
            'admin' => $admin,
            'pageTitle' => 'Tool Management',
            'tools' => $tools,
            'categories' => Category::all(),
            'search' => $search,
            'catSlug' => $catSlug,
        ]);
    }

    public function toolEdit(?int $id = null): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $tool = $id ? Tool::find($id) : null;
        if ($id && !$tool) {
            flash('error', 'Tool not found.');
            redirect('/admin/tools');
        }
        $this->render('admin/tool-edit', [
            'admin' => $admin,
            'pageTitle' => $tool ? 'Edit Tool: ' . $tool['name'] : 'Add New Tool',
            'tool' => $tool,
            'categories' => Category::all(),
        ]);
    }

    public function toolSave(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $this->requireCsrf('/admin/tools');

        $id = (int) ($_POST['id'] ?? 0);
        $slug = Security::sanitizeSlug((string) ($_POST['slug'] ?? $_POST['name'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || $slug === '') {
            flash('error', 'Tool name and slug are required.');
            redirect($id ? "/admin/tools/edit/{$id}" : '/admin/tools/new');
        }

        $fields = [
            'category_id' => (int) ($_POST['category_id'] ?? 1),
            'slug' => $slug,
            'name' => $name,
            'subcategory' => trim((string) ($_POST['subcategory'] ?? 'General')),
            'icon' => Security::sanitizeSlug((string) ($_POST['icon'] ?? 'file-text')) ?: 'file-text',
            'short_description' => trim((string) ($_POST['short_description'] ?? '')),
            'long_description' => Security::cleanHtml((string) ($_POST['long_description'] ?? '')),
            'supported_formats' => trim((string) ($_POST['supported_formats'] ?? '')),
            'accept_attr' => trim((string) ($_POST['accept_attr'] ?? '')),
            'multiple_files' => !empty($_POST['multiple_files']) ? 1 : 0,
            'max_files' => max(1, (int) ($_POST['max_files'] ?? 20)),
            'max_file_size_mb' => max(1, (int) ($_POST['max_file_size_mb'] ?? 50)),
            'handler_key' => trim((string) ($_POST['handler_key'] ?? 'merge-pdf')),
            'processing_mode' => in_array($_POST['processing_mode'] ?? 'client', ['client', 'server', 'hybrid'], true) ? $_POST['processing_mode'] : 'client',
            'is_popular' => !empty($_POST['is_popular']) ? 1 : 0,
            'is_featured' => !empty($_POST['is_featured']) ? 1 : 0,
            'is_active' => !empty($_POST['is_active']) ? 1 : 0,
            'sort_order' => (int) ($_POST['sort_order'] ?? 100),
            'seo_title' => trim((string) ($_POST['seo_title'] ?? '')),
            'meta_description' => trim((string) ($_POST['meta_description'] ?? '')),
            'canonical_url' => trim((string) ($_POST['canonical_url'] ?? '')),
            'focus_keyword' => trim((string) ($_POST['focus_keyword'] ?? '')),
            'robots_meta' => trim((string) ($_POST['robots_meta'] ?? 'index, follow')),
            'related_slugs' => trim((string) ($_POST['related_slugs'] ?? '[]')),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $pdo = Database::pdo();
        try {
            if ($id > 0) {
                $setSql = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($fields)));
                $fields['id'] = $id;
                $pdo->prepare("UPDATE tools SET {$setSql} WHERE id = :id")->execute($fields);
                Auth::logActivity((int) $admin['id'], 'tool_update', "Updated tool: {$name}");
                flash('success', "Tool \"{$name}\" updated.");
            } else {
                $fields['created_at'] = date('Y-m-d H:i:s');
                $cols = implode(', ', array_keys($fields));
                $vals = implode(', ', array_map(fn($k) => ":{$k}", array_keys($fields)));
                $pdo->prepare("INSERT INTO tools ({$cols}) VALUES ({$vals})")->execute($fields);
                Auth::logActivity((int) $admin['id'], 'tool_create', "Created tool: {$name}");
                flash('success', "Tool \"{$name}\" created.");
            }
            SitemapGenerator::writeToPublic();
        } catch (\Throwable $e) {
            flash('error', 'Failed to save tool: slug may already exist.');
        }
        redirect('/admin/tools');
    }

    public function toolToggle(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $this->requireCsrf('/admin/tools');
        $id = (int) ($_POST['id'] ?? 0);
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, name, is_active FROM tools WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $t = $stmt->fetch();
        if ($t) {
            $next = (int) $t['is_active'] === 1 ? 0 : 1;
            $pdo->prepare('UPDATE tools SET is_active = :a, updated_at = :u WHERE id = :id')->execute(['a' => $next, 'u' => date('Y-m-d H:i:s'), 'id' => $id]);
            Auth::logActivity((int) $admin['id'], 'tool_toggle', ($next ? 'Enabled' : 'Disabled') . " tool: {$t['name']}");
            SitemapGenerator::writeToPublic();
            flash('success', "Tool \"{$t['name']}\" " . ($next ? 'activated' : 'deactivated') . '.');
        }
        redirect('/admin/tools');
    }

    public function categories(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/categories');
            $pdo = Database::pdo();
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $slug = Security::sanitizeSlug((string) ($_POST['slug'] ?? $name));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_POST['color'] ?? '')) ? $_POST['color'] : '#2563EB';
            $order = (int) ($_POST['sort_order'] ?? 0);
            if ($name !== '' && $slug !== '') {
                if ($id > 0) {
                    $pdo->prepare('UPDATE categories SET name=:n, slug=:s, description=:d, color=:c, sort_order=:o WHERE id=:id')
                        ->execute(['n' => $name, 's' => $slug, 'd' => $desc, 'c' => $color, 'o' => $order, 'id' => $id]);
                    flash('success', 'Category updated.');
                } else {
                    $pdo->prepare('INSERT INTO categories (slug, name, description, color, sort_order, is_active, created_at) VALUES (:s,:n,:d,:c,:o,1,:t)')
                        ->execute(['s' => $slug, 'n' => $name, 'd' => $desc, 'c' => $color, 'o' => $order, 't' => date('Y-m-d H:i:s')]);
                    flash('success', 'Category created.');
                }
                Auth::logActivity((int) $admin['id'], 'category_save', "Saved category: {$name}");
            }
            redirect('/admin/categories');
        }
        $this->render('admin/categories', [
            'admin' => $admin,
            'pageTitle' => 'Category Management',
            'categories' => Category::all(),
        ]);
    }

    public function blog(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $pdo = Database::pdo();
        $posts = $pdo->query(
            'SELECT p.*, bc.name AS category_name FROM blog_posts p LEFT JOIN blog_categories bc ON bc.id = p.category_id ORDER BY p.created_at DESC'
        )->fetchAll();
        $this->render('admin/blog', [
            'admin' => $admin,
            'pageTitle' => 'Blog Management',
            'posts' => $posts,
        ]);
    }

    public function blogEdit(?int $id = null): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $post = null;
        if ($id) {
            $stmt = Database::pdo()->prepare('SELECT * FROM blog_posts WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $post = $stmt->fetch() ?: null;
            if (!$post) {
                flash('error', 'Article not found.');
                redirect('/admin/blog');
            }
        }
        $this->render('admin/blog-edit', [
            'admin' => $admin,
            'pageTitle' => $post ? 'Edit Article' : 'Write New Article',
            'post' => $post,
            'categories' => BlogPost::categories(),
        ]);
    }

    public function blogSave(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $this->requireCsrf('/admin/blog');
        $pdo = Database::pdo();
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = Security::sanitizeSlug((string) ($_POST['slug'] ?? $title));
        $status = in_array($_POST['status'] ?? 'draft', ['published', 'draft'], true) ? $_POST['status'] : 'draft';
        if ($title === '' || $slug === '') {
            flash('error', 'Title and slug are required.');
            redirect($id ? "/admin/blog/edit/{$id}" : '/admin/blog/new');
        }
        $now = date('Y-m-d H:i:s');
        $data = [
            'category_id' => !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null,
            'slug' => $slug,
            'title' => $title,
            'excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
            'content' => Security::cleanHtml((string) ($_POST['content'] ?? '')),
            'featured_image' => trim((string) ($_POST['featured_image'] ?? '')),
            'author_name' => trim((string) ($_POST['author_name'] ?? $admin['name'])),
            'status' => $status,
            'seo_title' => trim((string) ($_POST['seo_title'] ?? '')),
            'meta_description' => trim((string) ($_POST['meta_description'] ?? '')),
            'focus_keyword' => trim((string) ($_POST['focus_keyword'] ?? '')),
            'robots_meta' => trim((string) ($_POST['robots_meta'] ?? 'index, follow')),
            'updated_at' => $now,
        ];
        if ($status === 'published') {
            if ($id > 0) {
                $existingPub = $pdo->prepare('SELECT published_at FROM blog_posts WHERE id = :id LIMIT 1');
                $existingPub->execute(['id' => $id]);
                $pubVal = $existingPub->fetchColumn();
                if (empty($pubVal)) {
                    $data['published_at'] = $now;
                }
            } else {
                $data['published_at'] = $now;
            }
        }
        try {
            if ($id > 0) {
                $setSql = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($data)));
                $data['id'] = $id;
                $pdo->prepare("UPDATE blog_posts SET {$setSql} WHERE id = :id")->execute($data);
                Auth::logActivity((int) $admin['id'], 'blog_update', "Updated post: {$title}");
                flash('success', 'Article updated.');
            } else {
                $data['created_at'] = $now;
                $cols = implode(', ', array_keys($data));
                $vals = implode(', ', array_map(fn($k) => ":{$k}", array_keys($data)));
                $pdo->prepare("INSERT INTO blog_posts ({$cols}) VALUES ({$vals})")->execute($data);
                Auth::logActivity((int) $admin['id'], 'blog_create', "Created post: {$title}");
                flash('success', 'Article published/saved.');
            }
            SitemapGenerator::writeToPublic();
        } catch (\Throwable $e) {
            flash('error', 'Failed to save article (slug may already exist).');
        }
        redirect('/admin/blog');
    }

    public function blogDelete(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $this->requireCsrf('/admin/blog');
        $id = (int) ($_POST['id'] ?? 0);
        Database::pdo()->prepare('DELETE FROM blog_posts WHERE id = :id')->execute(['id' => $id]);
        Auth::logActivity((int) $admin['id'], 'blog_delete', "Deleted blog post #{$id}");
        SitemapGenerator::writeToPublic();
        flash('success', 'Article deleted.');
        redirect('/admin/blog');
    }

    public function ads(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/ads');
            $action = (string) ($_POST['action'] ?? 'save_slot');
            if ($action === 'save_global') {
                setting_set('ads_enabled', !empty($_POST['ads_enabled']) ? '1' : '0');
                setting_set('adsense_auto_ads', !empty($_POST['adsense_auto_ads']) ? '1' : '0');
                setting_set('google_adsense_id', trim((string) ($_POST['google_adsense_id'] ?? '')));
                $adsTxt = (string) ($_POST['ads_txt_content'] ?? '');
                setting_set('ads_txt_content', $adsTxt);
                @file_put_contents(PUBLIC_PATH . '/ads.txt', $adsTxt, LOCK_EX);
                Auth::logActivity((int) $admin['id'], 'ads_global', 'Updated global AdSense settings');
                flash('success', 'Global AdSense settings and ads.txt updated.');
            } else {
                $id = (int) ($_POST['id'] ?? 0);
                Database::pdo()->prepare(
                    'UPDATE advertisements SET name=:n, ad_type=:t, client_id=:c, slot_id=:s, custom_html=:h, is_active=:a, updated_at=:u WHERE id=:id'
                )->execute([
                    'n' => trim((string) ($_POST['name'] ?? '')),
                    't' => in_array($_POST['ad_type'] ?? 'adsense', ['adsense', 'custom_html'], true) ? $_POST['ad_type'] : 'adsense',
                    'c' => trim((string) ($_POST['client_id'] ?? '')),
                    's' => trim((string) ($_POST['slot_id'] ?? '')),
                    'h' => (string) ($_POST['custom_html'] ?? ''),
                    'a' => !empty($_POST['is_active']) ? 1 : 0,
                    'u' => date('Y-m-d H:i:s'),
                    'id' => $id,
                ]);
                Auth::logActivity((int) $admin['id'], 'ads_slot', "Updated ad slot #{$id}");
                flash('success', 'Ad placement updated.');
            }
            redirect('/admin/ads');
        }
        $this->render('admin/ads', [
            'admin' => $admin,
            'pageTitle' => 'Advertisement Management (Google AdSense)',
            'ads' => Ad::all(),
        ]);
    }

    public function seo(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/seo');
            $action = (string) ($_POST['action'] ?? 'save');
            if ($action === 'regen_sitemap') {
                $ok = SitemapGenerator::writeToPublic();
                Auth::logActivity((int) $admin['id'], 'sitemap_regen', 'Regenerated sitemap.xml');
                flash($ok ? 'success' : 'error', $ok ? 'sitemap.xml regenerated successfully.' : 'Failed to write sitemap.xml.');
            } else {
                foreach (['default_meta_description', 'default_og_image', 'search_console_verification', 'robots_txt_content'] as $key) {
                    if (isset($_POST[$key])) {
                        setting_set($key, (string) $_POST[$key]);
                    }
                }
                if (isset($_POST['robots_txt_content'])) {
                    $robots = rtrim((string) $_POST['robots_txt_content']) . "\n\nSitemap: " . app_url('/sitemap.xml') . "\n";
                    @file_put_contents(PUBLIC_PATH . '/robots.txt', $robots, LOCK_EX);
                }
                Auth::logActivity((int) $admin['id'], 'seo_update', 'Updated global SEO settings');
                flash('success', 'SEO settings saved.');
            }
            redirect('/admin/seo');
        }
        $this->render('admin/seo', [
            'admin' => $admin,
            'pageTitle' => 'SEO Settings & Sitemap',
            'sitemapExists' => is_file(PUBLIC_PATH . '/sitemap.xml'),
            'sitemapMtime' => is_file(PUBLIC_PATH . '/sitemap.xml') ? date('Y-m-d H:i', filemtime(PUBLIC_PATH . '/sitemap.xml')) : null,
        ]);
    }

    public function settings(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/settings');
            $keys = [
                'site_name', 'site_tagline', 'primary_color', 'secondary_color',
                'logo_url', 'favicon_url', 'contact_email', 'copyright_text',
                'social_twitter', 'social_facebook', 'social_linkedin', 'social_youtube',
                'cookie_consent_text', 'google_analytics_id', 'google_adsense_id',
                'search_console_verification', 'default_meta_description',
            ];
            foreach ($keys as $k) {
                if (isset($_POST[$k])) {
                    setting_set($k, trim((string) $_POST[$k]));
                }
            }
            setting_set('cookie_consent_enabled', !empty($_POST['cookie_consent_enabled']) ? '1' : '0');

            // Optional logo upload
            if (!empty($_FILES['logo_file']['tmp_name'])) {
                $val = FileHandler::validateUpload($_FILES['logo_file'], ['png', 'jpg', 'jpeg', 'webp', 'svg'], 2);
                if ($val['ok']) {
                    $dest = PUBLIC_PATH . '/assets/images/custom-logo.' . $val['ext'];
                    if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $dest)) {
                        setting_set('logo_url', '/assets/images/custom-logo.' . $val['ext']);
                    }
                } else {
                    flash('error', 'Logo upload failed: ' . $val['error']);
                }
            }
            Auth::logActivity((int) $admin['id'], 'settings_update', 'Updated general website settings');
            flash('success', 'Website settings saved.');
            redirect('/admin/settings');
        }
        $this->render('admin/settings', [
            'admin' => $admin,
            'pageTitle' => 'General Website & Branding Settings',
        ]);
    }

    public function pages(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/pages');
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) ($_POST['title'] ?? ''));
            $content = Security::cleanHtml((string) ($_POST['content'] ?? ''));
            $meta = trim((string) ($_POST['meta_description'] ?? ''));
            $status = in_array($_POST['status'] ?? 'published', ['published', 'draft'], true) ? $_POST['status'] : 'published';
            if ($id > 0 && $title !== '') {
                Database::pdo()->prepare('UPDATE pages SET title=:t, content=:c, meta_description=:m, status=:s, updated_at=:u WHERE id=:id')
                    ->execute(['t' => $title, 'c' => $content, 'm' => $meta, 's' => $status, 'u' => date('Y-m-d H:i:s'), 'id' => $id]);
                Auth::logActivity((int) $admin['id'], 'page_update', "Updated page: {$title}");
                flash('success', "Page \"{$title}\" updated.");
            }
            redirect('/admin/pages');
        }
        $this->render('admin/pages', [
            'admin' => $admin,
            'pageTitle' => 'Page & Legal Policy Management',
            'pages' => Page::all(),
        ]);
    }

    public function menus(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/menus');
            $json = trim((string) ($_POST['menu_header'] ?? '[]'));
            $decoded = json_decode($json, true);
            if (!is_array($decoded)) {
                flash('error', 'Invalid JSON format for menu items.');
            } else {
                setting_set('menu_header', json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                Auth::logActivity((int) $admin['id'], 'menu_update', 'Updated header navigation menu');
                flash('success', 'Navigation menu updated.');
            }
            redirect('/admin/menus');
        }
        $this->render('admin/menus', [
            'admin' => $admin,
            'pageTitle' => 'Menu Management',
            'menuJson' => json_encode(active_menu_items('header'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function messages(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $pdo = Database::pdo();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/messages');
            $id = (int) ($_POST['id'] ?? 0);
            $act = (string) ($_POST['action'] ?? 'read');
            if ($act === 'delete') {
                $pdo->prepare('DELETE FROM contact_messages WHERE id = :id')->execute(['id' => $id]);
                flash('success', 'Message deleted.');
            } else {
                $status = in_array($act, ['read', 'unread', 'replied', 'archived'], true) ? $act : 'read';
                $pdo->prepare('UPDATE contact_messages SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $id]);
                flash('success', 'Message status updated.');
            }
            redirect('/admin/messages');
        }
        $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 100')->fetchAll();
        $this->render('admin/messages', [
            'admin' => $admin,
            'pageTitle' => 'Contact Messages',
            'messages' => $messages,
        ]);
    }

    public function fileSettings(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/file-settings');
            if (($_POST['action'] ?? '') === 'cleanup') {
                $deleted = FileHandler::cleanupOlderThan(0);
                flash('success', "Cleaned up {$deleted} temporary file(s).");
            } else {
                setting_set('max_single_file_mb', (string) max(1, (int) ($_POST['max_single_file_mb'] ?? 50)));
                setting_set('max_total_files_mb', (string) max(1, (int) ($_POST['max_total_files_mb'] ?? 200)));
                setting_set('max_files_per_op', (string) max(1, (int) ($_POST['max_files_per_op'] ?? 20)));
                setting_set('temp_file_ttl_minutes', (string) max(1, (int) ($_POST['temp_file_ttl_minutes'] ?? 30)));
                Auth::logActivity((int) $admin['id'], 'file_settings', 'Updated file processing limits');
                flash('success', 'File processing settings saved.');
            }
            redirect('/admin/file-settings');
        }
        $this->render('admin/file-settings', [
            'admin' => $admin,
            'pageTitle' => 'File Processing Settings & Server Capabilities',
            'caps' => ServerCapabilities::detect(),
        ]);
    }

    public function analytics(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/analytics');
            setting_set('google_analytics_id', trim((string) ($_POST['google_analytics_id'] ?? '')));
            Auth::logActivity((int) $admin['id'], 'analytics_update', 'Updated Analytics integration');
            flash('success', 'Analytics settings saved.');
            redirect('/admin/analytics');
        }
        $pdo = Database::pdo();
        $topTools = $pdo->query(
            "SELECT tool_slug, event_type, SUM(count) AS total
             FROM tool_usage_logs GROUP BY tool_slug, event_type ORDER BY total DESC LIMIT 25"
        )->fetchAll();
        $dailyTotals = $pdo->query(
            "SELECT event_date, SUM(count) AS total FROM tool_usage_logs GROUP BY event_date ORDER BY event_date DESC LIMIT 14"
        )->fetchAll();
        $this->render('admin/analytics', [
            'admin' => $admin,
            'pageTitle' => 'Analytics Integration & Tool Usage',
            'topTools' => $topTools,
            'dailyTotals' => array_reverse($dailyTotals),
        ]);
    }

    public function redirects(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $pdo = Database::pdo();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/redirects');
            $act = (string) ($_POST['action'] ?? 'add');
            if ($act === 'delete') {
                $pdo->prepare('DELETE FROM redirects WHERE id = :id')->execute(['id' => (int) ($_POST['id'] ?? 0)]);
                flash('success', 'Redirect deleted.');
            } else {
                $src = '/' . ltrim(trim((string) ($_POST['source_path'] ?? '')), '/');
                $dst = trim((string) ($_POST['target_url'] ?? ''));
                $code = in_array((int) ($_POST['status_code'] ?? 301), [301, 302], true) ? (int) $_POST['status_code'] : 301;
                if ($src !== '/' && $dst !== '') {
                    try {
                        $pdo->prepare('INSERT INTO redirects (source_path, target_url, status_code, is_active, created_at) VALUES (:s,:d,:c,1,:t)')
                            ->execute(['s' => $src, 'd' => $dst, 'c' => $code, 't' => date('Y-m-d H:i:s')]);
                        flash('success', 'Redirect added.');
                    } catch (\Throwable $e) {
                        flash('error', 'Source path already exists.');
                    }
                }
            }
            redirect('/admin/redirects');
        }
        $this->render('admin/redirects', [
            'admin' => $admin,
            'pageTitle' => 'Redirect Management',
            'redirects' => Redirect::all(),
        ]);
    }

    public function profile(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/profile');
            $pdo = Database::pdo();
            $action = (string) ($_POST['action'] ?? 'profile');
            if ($action === 'password') {
                $curr = (string) ($_POST['current_password'] ?? '');
                $new = (string) ($_POST['new_password'] ?? '');
                $conf = (string) ($_POST['confirm_password'] ?? '');
                $row = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id');
                $row->execute(['id' => $admin['id']]);
                $hash = (string) $row->fetchColumn();
                if (!password_verify($curr, $hash)) {
                    flash('error', 'Current password is incorrect.');
                } elseif (strlen($new) < 10) {
                    flash('error', 'New password must be at least 10 characters long.');
                } elseif ($new !== $conf) {
                    flash('error', 'Password confirmation does not match.');
                } else {
                    $pdo->prepare('UPDATE admins SET password_hash = :h, updated_at = :u WHERE id = :id')
                        ->execute(['h' => password_hash($new, PASSWORD_DEFAULT), 'u' => date('Y-m-d H:i:s'), 'id' => $admin['id']]);
                    Auth::logActivity((int) $admin['id'], 'password_change', 'Admin changed password');
                    flash('success', 'Password updated successfully.');
                }
            } else {
                $name = trim((string) ($_POST['name'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $pdo->prepare('UPDATE admins SET name = :n, email = :e, updated_at = :u WHERE id = :id')
                            ->execute(['n' => $name, 'e' => $email, 'u' => date('Y-m-d H:i:s'), 'id' => $admin['id']]);
                        Auth::logActivity((int) $admin['id'], 'profile_update', 'Updated admin profile');
                        flash('success', 'Profile updated.');
                    } catch (\Throwable $e) {
                        flash('error', 'That email address is already in use.');
                    }
                } else {
                    flash('error', 'Please enter a valid name and email.');
                }
            }
            redirect('/admin/profile');
        }
        $this->render('admin/profile', [
            'admin' => $admin,
            'pageTitle' => 'Admin Profile & Password',
        ]);
    }

    public function backup(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/backup');
            $sql = BackupService::exportSql();
            Auth::logActivity((int) $admin['id'], 'db_backup', 'Downloaded SQL database backup');
            header('Content-Type: application/sql; charset=UTF-8');
            header('Content-Disposition: attachment; filename="filepro-backup-' . date('Ymd-His') . '.sql"');
            echo $sql;
            exit;
        }
        $this->render('admin/backup', [
            'admin' => $admin,
            'pageTitle' => 'Database Backup',
            'driver' => Database::driver(),
        ]);
    }

    public function maintenance(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf('/admin/maintenance');
            setting_set('maintenance_mode', !empty($_POST['maintenance_mode']) ? '1' : '0');
            setting_set('maintenance_message', trim((string) ($_POST['maintenance_message'] ?? '')));
            Auth::logActivity((int) $admin['id'], 'maintenance_toggle', 'Updated maintenance mode settings');
            flash('success', 'Maintenance mode settings saved.');
            redirect('/admin/maintenance');
        }
        $this->render('admin/maintenance', [
            'admin' => $admin,
            'pageTitle' => 'Maintenance Mode',
        ]);
    }

    public function activity(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $logs = Database::pdo()->query(
            'SELECT l.*, a.name AS admin_name FROM admin_activity_logs l LEFT JOIN admins a ON a.id = l.admin_id ORDER BY l.created_at DESC LIMIT 150'
        )->fetchAll();
        $this->render('admin/activity', [
            'admin' => $admin,
            'pageTitle' => 'Activity Logs',
            'logs' => $logs,
        ]);
    }

    private function requireCsrf(string $redirectTo): void
    {
        if (!Csrf::verifyRequest('admin')) {
            flash('error', 'Security token expired. Please submit again.');
            redirect($redirectTo);
        }
    }

    private function render(string $view, array $data): void
    {
        $data['seo'] = seo_meta(['title' => ($data['pageTitle'] ?? 'Admin') . ' — Admin', 'robots' => 'noindex, nofollow']);
        render_view($view, $data, 'admin');
    }
}
