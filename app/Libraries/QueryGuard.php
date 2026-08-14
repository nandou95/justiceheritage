<?php

namespace App\Libraries;

use CodeIgniter\Database\Query;

/**
 * Query timeout + slow request/query logging. Does not raise PHP max_execution_time.
 */
class QueryGuard
{
    public const STATEMENT_TIMEOUT_MS = 30000;
    public const SLOW_QUERY_MS        = 500;
    public const SLOW_REQUEST_MS      = 2000;

    private static bool $booted = false;
    private static float $startedAt = 0.0;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted    = true;
        self::$startedAt = microtime(true);

        try {
            $db = db_connect();
            if ($db->DBDriver === 'Postgre') {
                $db->query('SET statement_timeout = ' . (int) self::STATEMENT_TIMEOUT_MS);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Query timeout could not be applied: {message}', ['message' => $e->getMessage()]);
        }
    }

    public static function recordQuery(Query $query): void
    {
        $duration = (float) $query->getDuration();
        $ms       = (int) round($duration * 1000);
        if ($ms < self::SLOW_QUERY_MS) {
            return;
        }

        $sql = $query->getQuery();
        if (mb_strlen($sql) > 800) {
            $sql = mb_substr($sql, 0, 800) . '…';
        }

        log_message('warning', 'Slow query {ms}ms sql={sql}', [
            'ms'  => (string) $ms,
            'sql' => $sql,
        ]);
    }

    public static function recordRequest(): void
    {
        if (self::$startedAt <= 0) {
            return;
        }

        $ms = (int) round((microtime(true) - self::$startedAt) * 1000);
        if ($ms < self::SLOW_REQUEST_MS) {
            return;
        }

        $path = '/';
        try {
            $path = service('request')->getUri()->getPath();
        } catch (\Throwable $e) {
            // Ignore missing request during CLI/shutdown.
        }

        log_message('warning', 'Slow request {ms}ms path={path}', [
            'ms'   => (string) $ms,
            'path' => $path,
        ]);
    }
}
