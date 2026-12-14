<?php
/**
 * Autonomous 24/7 SEO Agency Cron Runner (Zero Human Involvement).
 *
 * Hostinger Cron Command (runs hourly, handles hourly products + 1 daily blog + daily sitemap + weekly keywords):
 *   /usr/bin/php /home/u464193275/domains/srishringarr.com/public_html/new_admin/scripts/seo_autopilot_cron.php --task=auto
 *
 * Options:
 *   --task=auto|hourly|daily|blog|sitemap|weekly   (default: auto)
 *   --dry-run                                      (simulate without writing DB/files or calling Gemini)
 *   --force                                        (run even if paused in settings)
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die("CLI only.\n");
}

date_default_timezone_set('Asia/Kolkata');
ini_set('memory_limit', '512M');
set_time_limit(0);

require_once __DIR__ . '/../vendor/autoload.php';
spl_autoload_register(function ($class) {
    $base = dirname(__DIR__);
    $classPath = str_replace('\\', DIRECTORY_SEPARATOR, $class);
    $file = $base . DIRECTORY_SEPARATOR . $classPath . '.php';
    if (file_exists($file)) {
        require_once $file;
        return;
    }
    $parts = explode(DIRECTORY_SEPARATOR, $classPath);
    if (count($parts) === 2) {
        $fallback = $base . DIRECTORY_SEPARATOR . strtolower($parts[0]) . DIRECTORY_SEPARATOR . $parts[1] . '.php';
        if (file_exists($fallback)) {
            require_once $fallback;
        }
    }
});

$opts = getopt('', ['task::', 'dry-run', 'force']);
$task = (string)($opts['task'] ?? 'auto');
$dryRun = isset($opts['dry-run']);
$force = isset($opts['force']);

$service = new \Services\SeoAutopilotService();
$result = $service->run($task, $dryRun, $force);

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
exit(!empty($result['ok']) ? 0 : 1);
