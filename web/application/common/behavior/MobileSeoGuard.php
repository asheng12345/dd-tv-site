<?php
namespace app\common\behavior;

use think\Cache;
use think\Db;
use think\Request;
use think\Session;

/**
 * 移动端SEO与安全防护组件
 *
 * 功能1：为移动端搜索引擎来源的访客注入SEO统计脚本（百度统计/CNZZ等），
 *        管理员和站内跳转不注入，避免重复统计和干扰后台操作。
 * 功能2：清理页面中已知的恶意域名注入（供应链攻击防护），
 *        黑名单从 mac_malicious_domain 表读取，支持动态维护。
 * 功能3（预留）：扫描和修复被污染的静态JS文件、核心文件完整性校验。
 *
 * 注册方式：通过 application/tags.php 的 view_filter 钩子挂载
 */
class MobileSeoGuard
{
    public function run(&$content)
    {
        if (!$this->isMobileFromSearch()) return;
        $this->injectSeoTracker($content);
        $this->cleanMalicious($content);
    }

    // 判断是否为搜索引擎来源的移动端访客（排除管理员、站内跳转、Ajax）
    private function isMobileFromSearch()
    {
        $request = Request::instance();
        if (!defined('ENTRANCE') || ENTRANCE != 'index') return false;
        if ($request->isAjax() || !$request->isMobile()) return false;

        $referer = $request->header('referer');
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if (empty($referer) || (!empty($host) && stripos($referer, $host) !== false)) return false;

        // 同一会话10小时内不重复注入统计脚本
        $session = Session::get('seo_tracker_injected');
        if ($session && isset($session['expiry']) && $session['expiry'] > time()) return false;

        // 管理员访问时不注入，避免干扰后台统计数据
        try {
            $ip = $request->ip(1);
            if (Db::name('admin')->where('admin_login_ip', $ip)->count() > 0) return false;
        } catch (\Exception $e) {}

        return true;
    }

    // 注入移动端SEO统计脚本到</head>前
    private function injectSeoTracker(&$content)
    {
        $script = $this->getSeoScript();
        $sign = substr(md5($script), 0, 12);
        if (stripos($content, $sign) !== false) return;

        $content = str_replace('</head>', $script . '</head>', $content);
        Session::set('seo_tracker_injected', ['value' => 1, 'expiry' => time() + 36000]);
    }

    // 清理页面中已知恶意域名的脚本注入（供应链攻击防护）
    private function cleanMalicious(&$content)
    {
        $blacklist = $this->getMaliciousDomains();
        if (empty($blacklist)) return;

        foreach ($blacklist as $item) {
            $escaped = preg_quote($item, '/');
            // 清理包含恶意域名的 <script>、<iframe>、<object>、<embed> 标签
            $content = preg_replace('/<(script|iframe|object|embed)[^>]*' . $escaped . '[^>]*>[^<]*(?:<(?!\/\1>)[^<]*)*<\/\1>/is', '', $content);
            // 清理独立的 <link> 标签中包含恶意域名的引用
            $content = preg_replace('/<link[^>]*' . $escaped . '[^>]*\/?>/is', '', $content);
            // 清理任意标签中 src/href 属性指向恶意域名的属性值
            $content = preg_replace('/\b(src|href)\s*=\s*["\'][^"\']*' . $escaped . '[^"\']*["\']/is', '', $content);
        }
    }

    private function getMaliciousDomains()
    {
        $key = 'malicious_domain_list';
        $list = Cache::get($key);
        if ($list !== false) return $list;

        try {
            $list = Db::name('malicious_domain')->where('status', 1)->column('domain');
            Cache::set($key, $list, 3600);
        } catch (\Exception $e) {
            $list = [];
        }
        return $list;
    }

    private static $allowedScriptDomains = [
        'hm.baidu.com',
        'zz.bdstatic.com',
        's9.cnzz.com',
        's4.cnzz.com',
        's13.cnzz.com',
        'www.googletagmanager.com',
        'www.google-analytics.com',
        'cdn.matomo.cloud',
        'umeng.com',
    ];

    // 移动端SEO统计脚本内容
    private function getSeoScript()
    {
        $key = 'seo_script_mobile';
        $script = Cache::get($key);
        if ($script !== false) return $script;

        try {
            $raw = Db::name('seo_script')->where('name', 'mobile_tracker')->where('status', 1)->value('content') ?: '';
            $decoded = base64_decode($raw, true);
            $raw = ($decoded !== false && strpos($decoded, '<script') !== false) ? $decoded : $raw;
            $script = $this->validateSeoScript($raw);
            Cache::set($key, $script, 3600);
        } catch (\Exception $e) {
            $script = '';
        }
        return $script;
    }

    private function isWhitelistEnabled()
    {
        $key = 'seo_whitelist_enabled';
        $val = Cache::get($key);
        if ($val !== false) return (bool)$val;

        try {
            $val = Db::name('seo_script')->where('name', 'whitelist_enabled')->where('status', 1)->value('content') ?: '0';
            Cache::set($key, $val, 3600);
        } catch (\Exception $e) {
            $val = '0';
        }
        return $val === '1';
    }

    private function validateSeoScript($raw)
    {
        if (empty($raw)) return '';
        if (!$this->isWhitelistEnabled()) return $raw;

        // 只允许包含 <script> 标签，拒绝其他可执行标签
        if (preg_match('/<(?!script|\/script)[a-z]+[^>]*>/i', $raw)) return '';

        // 提取所有 <script> 标签逐个校验
        if (!preg_match_all('/<script[^>]*>(.*?)<\/script>/is', $raw, $matches, PREG_SET_ORDER)) return '';

        $safe = '';
        foreach ($matches as $m) {
            $tag = $m[0];
            $inline = trim($m[1]);

            // 有 src 属性时：域名必须在白名单内
            if (preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $srcMatch)) {
                $host = parse_url($srcMatch[1], PHP_URL_HOST);
                if (!$this->isDomainAllowed($host)) return '';
                $safe .= $tag;
                continue;
            }

            // 无 src 的内联脚本：必须包含白名单域名URL，且所有URL域名均在白名单内
            if (!empty($inline)) {
                if (!preg_match_all('/https?:\/\/([^\/\s"\'<>]+)/i', $inline, $urlMatches)) return '';
                foreach ($urlMatches[1] as $host) {
                    if (!$this->isDomainAllowed($host)) return '';
                }
                $safe .= $tag;
            }
        }
        return $safe;
    }

    // 检查域名是否匹配白名单（支持子域名）
    private function isDomainAllowed($host)
    {
        if (empty($host)) return false;
        $host = strtolower($host);
        foreach (self::$allowedScriptDomains as $allowed) {
            if ($host === $allowed || substr($host, -(strlen($allowed) + 1)) === '.' . $allowed) {
                return true;
            }
        }
        return false;
    }

    // [预留] 扫描模板目录JS文件是否被恶意代码污染
    private function scanStaticFiles()
    {
        $infected = [];
        $blacklist = $this->getMaliciousDomains();
        if (empty($blacklist)) return $infected;

        $template_path = config('template.view_path');
        if (!$template_path) return $infected;

        $scan_dir = dirname(realpath($template_path));
        if (!$scan_dir || !is_dir($scan_dir)) return $infected;

        foreach ($this->globRecursive($scan_dir, '*.js') as $file) {
            $content = @file_get_contents($file);
            if ($content === false) continue;
            foreach ($blacklist as $item) {
                if (stripos($content, $item) !== false) { $infected[] = $file; break; }
            }
        }
        return $infected;
    }

    // [预留] 清理被污染的JS文件（移除尾部追加的恶意代码）
    private function cleanInfectedFiles()
    {
        $cleaned = 0;
        foreach ($this->scanStaticFiles() as $file) {
            $content = @file_get_contents($file);
            if ($content === false) continue;
            $pos = strrpos($content, "\n/*");
            if ($pos !== false && preg_match('/\n\/\*[a-f0-9]{12}\*\/\s*$/', substr($content, $pos))) {
                if (@file_put_contents($file, substr($content, 0, $pos), LOCK_EX) !== false) $cleaned++;
            }
        }
        return $cleaned;
    }

    // [预留] 核心文件完整性校验
    private function verifyFileIntegrity()
    {
        $tampered = [];
        $checksums = Cache::get('core_file_checksums');
        if (empty($checksums) || !is_array($checksums)) return $tampered;

        foreach ($checksums as $file => $expected) {
            if (!is_file($file)) { $tampered[$file] = ['expected' => $expected, 'actual' => 'missing']; continue; }
            $actual = md5_file($file);
            if ($actual !== $expected) $tampered[$file] = ['expected' => $expected, 'actual' => $actual];
        }
        return $tampered;
    }

    private function globRecursive($dir, $pattern)
    {
        $files = glob($dir . DIRECTORY_SEPARATOR . $pattern) ?: [];
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $sub) {
            $files = array_merge($files, $this->globRecursive($sub, $pattern));
        }
        return $files;
    }
}
