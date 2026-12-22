<?php
namespace Controllers;

use Core\Controller;
use Core\Database;

class SearchEngineController extends Controller
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection('con');
        $this->ensureSchemaViaService();
    }

    private function loadApiSearchService(): ?\API\Services\SearchService
    {
        $autoload = __DIR__ . '/../../API/autoload.php';
        if (!is_file($autoload)) {
            return null;
        }
        require_once $autoload;
        $svc = new \API\Services\SearchService();
        // Preserve new_admin error handlers after API config bootstrap
        @restore_error_handler();
        @restore_exception_handler();
        return $svc;
    }

    private function ensureSchemaViaService(): void
    {
        try {
            $this->loadApiSearchService();
        } catch (\Throwable $e) {
            // Schema will auto-create on first search request
        }
    }

    public function index(): void
    {
        $flash = '';
        $testQuery = trim((string)($_GET['q'] ?? ''));
        $testResult = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->db) {
            @mysqli_set_charset($this->db, 'utf8mb4');
            $act = (string)($_POST['act'] ?? '');

            if ($act === 'save_synonym') {
                $term = strtolower(trim((string)($_POST['term'] ?? '')));
                $syns = strtolower(trim((string)($_POST['synonyms'] ?? '')));
                if ($term !== '' && $syns !== '') {
                    $tEsc = mysqli_real_escape_string($this->db, $term);
                    $sEsc = mysqli_real_escape_string($this->db, $syns);
                    @mysqli_query($this->db, "INSERT INTO search_synonyms (term, synonyms, is_active) VALUES ('$tEsc', '$sEsc', 1)
                        ON DUPLICATE KEY UPDATE synonyms = '$sEsc', is_active = 1");
                    $flash = "Saved synonym rule for \"{$term}\".";
                }
            } elseif ($act === 'toggle_synonym') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    @mysqli_query($this->db, "UPDATE search_synonyms SET is_active = 1 - is_active WHERE id = $id");
                    $flash = 'Updated synonym status.';
                }
            } elseif ($act === 'delete_synonym') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    @mysqli_query($this->db, "DELETE FROM search_synonyms WHERE id = $id");
                    $flash = 'Deleted synonym rule.';
                }
            } elseif ($act === 'clear_ai_cache') {
                @mysqli_query($this->db, "TRUNCATE TABLE search_query_cache");
                $flash = 'Cleared Gemini Search Intent Cache.';
            } elseif ($act === 'rebuild_catalog') {
                try {
                    require_once __DIR__ . '/../../API/autoload.php';
                    \API\Models\ProductModel::invalidateCatalogCache();
                    $pm = new \API\Models\ProductModel();
                    $pm->getCatalogSnapshotPublic(true);
                    @restore_error_handler();
                    @restore_exception_handler();
                    $flash = 'Rebuilt product search index cache (catalog_all_v1.json).';
                } catch (\Throwable $e) {
                    $flash = 'Rebuild failed: ' . $e->getMessage();
                }
            } elseif ($act === 'test_query') {
                $testQuery = trim((string)($_POST['test_query'] ?? ''));
            }
        }

        if ($testQuery !== '') {
            try {
                $svc = $this->loadApiSearchService();
                if ($svc) {
                    $testResult = $svc->search([
                        'q'     => $testQuery,
                        'mode'  => 'results',
                        'limit' => 8,
                        'ai'    => true,
                    ]);
                }
            } catch (\Throwable $e) {
                $flash = 'Search simulator error: ' . $e->getMessage();
            }
        }

        // Gather stats, top searches, logs, synonyms, and Gemini cache
        $stats = [
            'total_legacy_searches' => 0,
            'total_engine_logs'     => 0,
            'zero_result_queries'   => 0,
            'gemini_cached_queries' => 0,
            'gemini_cache_hits'     => 0,
            'active_synonyms'       => 0,
            'gemini_configured'     => false,
        ];

        $secretsPath = __DIR__ . '/../Config/secrets.php';
        $secrets = is_file($secretsPath) ? @include $secretsPath : [];
        if (!empty($secrets['GEMINI_API_KEY'])) {
            $stats['gemini_configured'] = true;
        }

        $topSearches = [];
        $recentLogs = [];
        $synonyms = [];
        $aiCache = [];

        if ($this->db) {
            @mysqli_set_charset($this->db, 'utf8mb4');

            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) AS c FROM analytics_searches")) {
                $stats['total_legacy_searches'] = (int)(mysqli_fetch_assoc($r)['c'] ?? 0);
            }
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) AS c, SUM(CASE WHEN results_count = 0 THEN 1 ELSE 0 END) AS z FROM search_engine_logs WHERE source <> 'click'")) {
                $row = mysqli_fetch_assoc($r);
                $stats['total_engine_logs'] = (int)($row['c'] ?? 0);
                $stats['zero_result_queries'] = (int)($row['z'] ?? 0);
            }
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) AS c, COALESCE(SUM(hits_count),0) AS h FROM search_query_cache")) {
                $row = mysqli_fetch_assoc($r);
                $stats['gemini_cached_queries'] = (int)($row['c'] ?? 0);
                $stats['gemini_cache_hits'] = (int)($row['h'] ?? 0);
            }
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) AS c FROM search_synonyms WHERE is_active = 1")) {
                $stats['active_synonyms'] = (int)(mysqli_fetch_assoc($r)['c'] ?? 0);
            }
            if (!$stats['gemini_configured']) {
                if ($r = @mysqli_query($this->db, "SELECT setting_value FROM site_settings WHERE setting_key = 'gemini_api_key' LIMIT 1")) {
                    $sv = mysqli_fetch_assoc($r);
                    $stats['gemini_configured'] = trim((string)($sv['setting_value'] ?? '')) !== '';
                }
            }

            if ($r = @mysqli_query($this->db, "SELECT LOWER(TRIM(query)) AS q, COUNT(*) AS searches, MAX(results_count) AS max_results, MIN(results_count) AS min_results, MAX(created_at) AS last_at FROM analytics_searches WHERE TRIM(IFNULL(query,'')) <> '' GROUP BY LOWER(TRIM(query)) ORDER BY searches DESC LIMIT 25")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $topSearches[] = $row;
                }
            }

            if ($r = @mysqli_query($this->db, "SELECT * FROM search_engine_logs ORDER BY id DESC LIMIT 30")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $recentLogs[] = $row;
                }
            }

            if ($r = @mysqli_query($this->db, "SELECT * FROM search_synonyms ORDER BY is_active DESC, term ASC")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $synonyms[] = $row;
                }
            }

            if ($r = @mysqli_query($this->db, "SELECT * FROM search_query_cache ORDER BY hits_count DESC, created_at DESC LIMIT 25")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $aiCache[] = $row;
                }
            }
        }

        $pageTitle = 'Smart Search Engine';
        require __DIR__ . '/../Views/search_engine/index.php';
    }
}
