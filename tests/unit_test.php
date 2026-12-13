<?php
/**
 * GembokX — Comprehensive PHP Unit Test Suite
 * Zero-dependency unit test runner for core Config, Security, Services, Helpers, and Models.
 */

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR;
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

final class UnitTestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var array<int, string> */
    private array $failures = [];

    public function test(string $name, callable $fn): void
    {
        try {
            $fn();
            $this->passed++;
            echo "  [PASS] {$name}\n";
        } catch (\Throwable $e) {
            $this->failed++;
            $msg = "{$name}: {$e->getMessage()} (at {$e->getFile()}:{$e->getLine()})";
            $this->failures[] = $msg;
            echo "  [FAIL] {$name} -> {$e->getMessage()}\n";
        }
    }

    public function assertTrue(bool $cond, string $msg = 'Expected true'): void
    {
        if (!$cond) {
            throw new \RuntimeException($msg);
        }
    }

    public function assertFalse(bool $cond, string $msg = 'Expected false'): void
    {
        if ($cond) {
            throw new \RuntimeException($msg);
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            $expStr = var_export($expected, true);
            $actStr = var_export($actual, true);
            throw new \RuntimeException(($msg ? "{$msg}: " : '') . "Expected {$expStr}, got {$actStr}");
        }
    }

    public function assertNull(mixed $actual, string $msg = 'Expected null'): void
    {
        if ($actual !== null) {
            throw new \RuntimeException($msg . ': got ' . var_export($actual, true));
        }
    }

    public function assertNotNull(mixed $actual, string $msg = 'Expected non-null'): void
    {
        if ($actual === null) {
            throw new \RuntimeException($msg);
        }
    }

    public function summary(): int
    {
        $total = $this->passed + $this->failed;
        echo "\n-------------------------------------------\n";
        echo "Total: {$total} | Passed: {$this->passed} | Failed: {$this->failed}\n";
        if ($this->failed > 0) {
            echo "Failures:\n";
            foreach ($this->failures as $f) {
                echo "  - {$f}\n";
            }
            return 1;
        }
        return 0;
    }
}

$t = new UnitTestRunner();

echo "===========================================\n";
echo "GembokX PHP Unit Test Suite\n";
echo "===========================================\n\n";

// ------------------------------------------------------------------
// 1. App Config
// ------------------------------------------------------------------
echo "[App\\Config\\App]\n";

$t->test('App::boot initializes and resolves default env', function () use ($t) {
    \App\Config\App::boot();
    $t->assertSame('GembokX', \App\Config\App::env('APP_NAME', 'GembokX'));
});

$t->test('App::env prioritizes system getenv over fallback', function () use ($t) {
    putenv('GEMBOKX_UNIT_TEST_KEY=from_env');
    try {
        $t->assertSame('from_env', \App\Config\App::env('GEMBOKX_UNIT_TEST_KEY', 'fallback'));
    } finally {
        putenv('GEMBOKX_UNIT_TEST_KEY');
    }
});

$t->test('App::env returns default when key is missing', function () use ($t) {
    $t->assertSame('default_val', \App\Config\App::env('GEMBOKX_NON_EXISTENT_XYZ', 'default_val'));
});

// ------------------------------------------------------------------
// 2. Security (AES-256-GCM, XSS clean, CSRF)
// ------------------------------------------------------------------
echo "\n[App\\Config\\Security]\n";

$t->test('Security::encrypt auto-generates persistent APP_KEY when missing', function () use ($t) {
    $enc = \App\Config\Security::encrypt('auto-key-check');
    $dec = \App\Config\Security::decrypt($enc);
    $t->assertSame('auto-key-check', $dec);
    $appKey = (string) \App\Config\App::env('APP_KEY', '');
    $t->assertSame(64, strlen($appKey), 'Auto-generated APP_KEY should be 64 hex chars');
    $t->assertTrue(ctype_xdigit($appKey), 'Auto-generated APP_KEY should be hexadecimal');
});

$t->test('Security::encrypt and decrypt roundtrip succeeds', function () use ($t) {
    $secret = 'JBSWY3DPEHPK3PXP';
    $enc = \App\Config\Security::encrypt($secret);
    $t->assertTrue(str_starts_with($enc, 'gcm:'), 'Encrypted payload must start with gcm:');
    $dec = \App\Config\Security::decrypt($enc);
    $t->assertSame($secret, $dec);
});

$t->test('Security::encrypt produces unique IVs for identical plaintext', function () use ($t) {
    $a = \App\Config\Security::encrypt('same-plaintext');
    $b = \App\Config\Security::encrypt('same-plaintext');
    $t->assertTrue($a !== $b, 'Ciphertexts should differ due to random IV');
});

$t->test('Security::decrypt returns null on tampered ciphertext', function () use ($t) {
    $enc = \App\Config\Security::encrypt('sensitive-data');
    $parts = explode(':', $enc);
    // Flip a character in the ciphertext part
    $cipher = $parts[3];
    $parts[3] = ($cipher[0] === 'A' ? 'B' : 'A') . substr($cipher, 1);
    $tampered = implode(':', $parts);
    $t->assertNull(\App\Config\Security::decrypt($tampered));
});

$t->test('Security::decrypt returns null on malformed gcm payload', function () use ($t) {
    $t->assertNull(\App\Config\Security::decrypt('gcm:only_one_part'));
    $t->assertNull(\App\Config\Security::decrypt('gcm:!!!:!!!:!!!'));
    $t->assertNull(\App\Config\Security::decrypt('gcm:' . base64_encode('short') . ':' . base64_encode(str_repeat('a', 16)) . ':' . base64_encode('x')));
});

$t->test('Security::decrypt passes through legacy unencrypted values', function () use ($t) {
    $t->assertSame('LEGACY_PLAIN_SECRET', \App\Config\Security::decrypt('LEGACY_PLAIN_SECRET'));
});

$t->test('Security::clean escapes HTML/XSS characters and trims', function () use ($t) {
    $t->assertSame('', \App\Config\Security::clean(null));
    $t->assertSame(
        '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;',
        \App\Config\Security::clean('  <script>alert("xss")</script>  ')
    );
});

// ------------------------------------------------------------------
// 3. TotpService (RFC 6238)
// ------------------------------------------------------------------
echo "\n[App\\Services\\TotpService]\n";

$t->test('TotpService::generateSecret produces valid Base32 secret of requested length', function () use ($t) {
    $s16 = \App\Services\TotpService::generateSecret(16);
    $s32 = \App\Services\TotpService::generateSecret(32);
    $t->assertSame(16, strlen($s16));
    $t->assertSame(32, strlen($s32));
    $t->assertTrue((bool) preg_match('/^[A-Z2-7]+$/', $s16));
    $t->assertTrue((bool) preg_match('/^[A-Z2-7]+$/', $s32));
});

$t->test('TotpService::getCode matches RFC 6238 SHA1 test vector', function () use ($t) {
    // RFC 6238 Appendix B: ASCII seed "12345678901234567890" -> Base32 "GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ"
    // At T = 59s, SHA1 8-digit = 94287082 -> 6-digit = 287082
    $rfcSecret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
    $code = \App\Services\TotpService::getCode($rfcSecret, 59);
    $t->assertSame('287082', $code);
});

$t->test('TotpService::verifyCode accepts current code and rejects invalid code', function () use ($t) {
    $secret = \App\Services\TotpService::generateSecret(16);
    $validCode = \App\Services\TotpService::getCode($secret);
    $t->assertTrue(\App\Services\TotpService::verifyCode($secret, $validCode, 1));
    $t->assertTrue(\App\Services\TotpService::verifyCode($secret, " {$validCode} ", 1));
    $t->assertFalse(\App\Services\TotpService::verifyCode($secret, '000000', 0) && \App\Services\TotpService::getCode($secret) !== '000000');
    $t->assertFalse(\App\Services\TotpService::verifyCode($secret, 'invalid', 1));
});

$t->test('TotpService::getOtpAuthUrl formats issuer and label properly', function () use ($t) {
    $url = \App\Services\TotpService::getOtpAuthUrl('user@example.com', 'JBSWY3DPEHPK3PXP', 'GembokX');
    $t->assertSame(
        'otpauth://totp/GembokX:user%40example.com?secret=JBSWY3DPEHPK3PXP&issuer=GembokX&algorithm=SHA1&digits=6&period=30',
        $url
    );
});

// ------------------------------------------------------------------
// 4. CacheService (File fallback)
// ------------------------------------------------------------------
echo "\n[App\\Services\\CacheService]\n";

$t->test('CacheService set, get, remember, and forget work cleanly', function () use ($t) {
    $key = 'unit_test_cache_' . bin2hex(random_bytes(4));
    \App\Services\CacheService::forget($key);
    $t->assertNull(\App\Services\CacheService::get($key));

    $t->assertTrue(\App\Services\CacheService::set($key, ['a' => 1, 'b' => 'test'], 60));
    $t->assertSame(['a' => 1, 'b' => 'test'], \App\Services\CacheService::get($key));

    $calls = 0;
    $val = \App\Services\CacheService::remember($key, 60, function () use (&$calls) {
        $calls++;
        return 'fresh';
    });
    $t->assertSame(0, $calls, 'remember() should return cached value without invoking callback');
    $t->assertSame(['a' => 1, 'b' => 'test'], $val);

    \App\Services\CacheService::forget($key);
    $t->assertNull(\App\Services\CacheService::get($key));
});

$t->test('CacheService respects expired TTL', function () use ($t) {
    $key = 'unit_test_expired_' . bin2hex(random_bytes(4));
    \App\Services\CacheService::set($key, 'temp', -5);
    $t->assertNull(\App\Services\CacheService::get($key));
});

// ------------------------------------------------------------------
// 5. SessionService Fingerprint
// ------------------------------------------------------------------
echo "\n[App\\Services\\SessionService]\n";

$t->test('SessionService::generateFingerprint groups IPv4 by /24 subnet', function () use ($t) {
    $origUa = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $origIp = $_SERVER['REMOTE_ADDR'] ?? null;
    try {
        $_SERVER['HTTP_USER_AGENT'] = 'UnitTestAgent/1.0';
        $_SERVER['REMOTE_ADDR'] = '192.168.10.15';
        $fp1 = \App\Services\SessionService::generateFingerprint();

        $_SERVER['REMOTE_ADDR'] = '192.168.10.99';
        $fp2 = \App\Services\SessionService::generateFingerprint();

        $_SERVER['REMOTE_ADDR'] = '192.168.11.15';
        $fp3 = \App\Services\SessionService::generateFingerprint();

        $t->assertSame($fp1, $fp2, 'Same /24 subnet should yield identical fingerprint');
        $t->assertTrue($fp1 !== $fp3, 'Different /24 subnet should yield different fingerprint');
    } finally {
        if ($origUa === null) unset($_SERVER['HTTP_USER_AGENT']); else $_SERVER['HTTP_USER_AGENT'] = $origUa;
        if ($origIp === null) unset($_SERVER['REMOTE_ADDR']); else $_SERVER['REMOTE_ADDR'] = $origIp;
    }
});

// ------------------------------------------------------------------
// 6. Router Helper
// ------------------------------------------------------------------
echo "\n[App\\Helpers\\Router]\n";

$t->test('Router::getRoute resolves ?action= query parameter', function () use ($t) {
    $origAction = $_GET['action'] ?? null;
    $ref = new \ReflectionClass(\App\Helpers\Router::class);
    $pBase = $ref->getProperty('basePath');
    $pRoute = $ref->getProperty('currentRoute');

    try {
        $pBase->setValue(null, null);
        $pRoute->setValue(null, null);
        $_GET['action'] = '/api/vault/sync/';
        $t->assertSame('/api/vault/sync', \App\Helpers\Router::getRoute());
        $t->assertTrue(\App\Helpers\Router::isApiRequest());
    } finally {
        $pBase->setValue(null, null);
        $pRoute->setValue(null, null);
        if ($origAction === null) unset($_GET['action']); else $_GET['action'] = $origAction;
    }
});

// ------------------------------------------------------------------
// 7. Database & Model CRUD Lifecycle (Isolated with Rollback/Cleanup)
// ------------------------------------------------------------------
echo "\n[Database & Models]\n";

$t->test('User, Folder, VaultItem CRUD & Soft Delete lifecycle', function () use ($t) {
    $pdo = \App\Config\Database::getConnection();
    $unique = bin2hex(random_bytes(4));
    $email = "unittest_{$unique}@gembokx.local";
    $userId = null;

    try {
        $userId = \App\Models\User::create([
            'email' => $email,
            'username' => "unit_{$unique}",
            'role' => 'user',
            'auth_key' => 'test_auth_key_hex',
            'kdf_salt' => str_repeat('a', 64),
            'kdf_iterations' => 600000,
            'encrypted_vault_key' => 'enc_vk',
            'vault_key_iv' => 'iv_vk',
            'recovery_code' => 'PV-AAAA-BBBB-CCCC-DDDD'
        ]);
        $t->assertTrue($userId > 0);

        $found = \App\Models\User::findByEmail($email);
        $t->assertNotNull($found);
        $t->assertSame($email, $found['email']);

        // Enable & disable 2FA (tests Security::encrypt/decrypt integration in User model)
        \App\Models\User::enable2fa($userId, 'JBSWY3DPEHPK3PXP');
        $with2fa = \App\Models\User::findById($userId);
        $t->assertSame('JBSWY3DPEHPK3PXP', $with2fa['totp_secret']);
        $t->assertSame(1, (int) $with2fa['totp_enabled']);

        // Folder
        $folderId = \App\Models\Folder::create($userId, 'enc_folder_name', 'folder_iv');
        $t->assertTrue($folderId > 0);
        $folders = \App\Models\Folder::getAllByUser($userId);
        $t->assertSame(1, count($folders));

        // VaultItem create, update, favorite, soft-delete, restore, destroy
        $itemId = \App\Models\VaultItem::create([
            'user_id' => $userId,
            'folder_id' => $folderId,
            'item_type' => 'login',
            'is_favorite' => 0,
            'encrypted_payload' => 'cipher1',
            'iv' => 'iv1',
            'auth_tag' => 'gcm-embedded'
        ]);
        $t->assertTrue($itemId > 0);

        \App\Models\VaultItem::toggleFavorite($itemId, $userId);
        $item = \App\Models\VaultItem::getById($itemId, $userId);
        $t->assertSame(1, (int) $item['is_favorite']);

        \App\Models\VaultItem::delete($itemId, $userId);
        $t->assertSame(0, count(\App\Models\VaultItem::getAllByUser($userId)));
        $t->assertSame(1, \App\Models\VaultItem::countTrashByUser($userId));

        \App\Models\VaultItem::restore($itemId, $userId);
        $t->assertSame(1, count(\App\Models\VaultItem::getAllByUser($userId)));
        $t->assertSame(0, \App\Models\VaultItem::countTrashByUser($userId));

        \App\Models\VaultItem::destroy($itemId, $userId);
        $t->assertNull(\App\Models\VaultItem::getById($itemId, $userId));
    } finally {
        if ($userId !== null) {
            \App\Models\User::delete($userId);
        }
    }
});

$t->test('RateLimiter locks after 5 failures and resets cleanly', function () use ($t) {
    $pdo = \App\Config\Database::getConnection();
    $unique = bin2hex(random_bytes(4));
    $email = "ratelimit_{$unique}@gembokx.local";
    $userId = null;

    try {
        $userId = \App\Models\User::create([
            'email' => $email,
            'username' => "rl_{$unique}",
            'auth_key' => 'k',
            'kdf_salt' => str_repeat('b', 64),
            'encrypted_vault_key' => 'evk',
            'vault_key_iv' => 'iv',
            'recovery_code' => 'PV-1111-2222-3333-4444'
        ]);

        $t->assertFalse(\App\Middleware\RateLimiter::isLocked($email));
        for ($i = 0; $i < 4; $i++) {
            $t->assertFalse(\App\Middleware\RateLimiter::recordFailure($email));
        }
        $t->assertTrue(\App\Middleware\RateLimiter::recordFailure($email));
        $t->assertTrue(\App\Middleware\RateLimiter::isLocked($email));

        \App\Middleware\RateLimiter::reset($email);
        $t->assertFalse(\App\Middleware\RateLimiter::isLocked($email));
    } finally {
        if ($userId !== null) {
            \App\Models\User::delete($userId);
        }
    }
});

// ------------------------------------------------------------------
// 8. DiscordNotifier SSRF Validation
// ------------------------------------------------------------------
echo "\n[App\\Services\\DiscordNotifier]\n";

$t->test('DiscordNotifier::isValidWebhookUrl enforces HTTPS Discord webhook endpoints', function () use ($t) {
    $t->assertTrue(\App\Services\DiscordNotifier::isValidWebhookUrl('https://discord.com/api/webhooks/123456/abcdef'));
    $t->assertTrue(\App\Services\DiscordNotifier::isValidWebhookUrl('https://discordapp.com/api/webhooks/123456/abcdef'));
    $t->assertFalse(\App\Services\DiscordNotifier::isValidWebhookUrl('http://discord.com/api/webhooks/123456/abcdef'));
    $t->assertFalse(\App\Services\DiscordNotifier::isValidWebhookUrl('http://127.0.0.1/admin'));
    $t->assertFalse(\App\Services\DiscordNotifier::isValidWebhookUrl('http://169.254.169.254/latest/meta-data/'));
    $t->assertFalse(\App\Services\DiscordNotifier::isValidWebhookUrl('https://discord.com/login'));
});

exit($t->summary());
