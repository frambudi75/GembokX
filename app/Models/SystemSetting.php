<?php
namespace App\Models;

use App\Config\Database;
use App\Services\CacheService;

class SystemSetting {
    public static function get(string $key, ?string $default = null): ?string {
        $cacheKey = 'sys_setting_' . $key;
        $cached = CacheService::get($cacheKey);
        if ($cached !== null) {
            return $cached === '__NULL__' ? $default : (string) $cached;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null) {
            CacheService::set($cacheKey, '__NULL__', 300);
            return $default;
        }

        CacheService::set($cacheKey, (string) $val, 300);
        return (string) $val;
    }

    public static function set(string $key, ?string $value): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        $ok = $stmt->execute([$key, $value]);
        CacheService::forget('sys_setting_' . $key);
        return $ok;
    }
}
