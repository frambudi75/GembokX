<?php
namespace App\Config;

class Security {
    public static function applyHeaders(): void {
        if (headers_sent()) {
            return;
        }

        // Anti-clickjacking
        header("X-Frame-Options: DENY");
        // Anti-MIME sniffing
        header("X-Content-Type-Options: nosniff");
        // Anti-Flash/PDF cross domain policy abuse
        header("X-Permitted-Cross-Domain-Policies: none");
        // Referrer Policy
        header("Referrer-Policy: strict-origin-when-cross-origin");
        // Batasi akses sensor/hardware
        header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
        // HSTS jika HTTPS (langsung atau di belakang reverse proxy)
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        if ($isHttps) {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        }

        // Content Security Policy (dukung Tailwind CSS CDN, Service Worker, Manifest, Web Crypto, WebAssembly, HIBP)
        $csp = "default-src 'self'; "
             . "script-src 'self' 'unsafe-inline' 'wasm-unsafe-eval' 'unsafe-eval' https://cdn.tailwindcss.com; "
             . "worker-src 'self' blob:; "
             . "manifest-src 'self'; "
             . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
             . "font-src 'self' https://fonts.gstatic.com data:; "
             . "img-src 'self' data: https:; "
             . "connect-src 'self' https://api.pwnedpasswords.com https:; "
             . "frame-ancestors 'none'; "
             . "base-uri 'self'; "
             . "form-action 'self';";
        
        header("Content-Security-Policy: " . $csp);
    }

    private static function getAppKey(): string {
        $key = trim((string) App::env('APP_KEY', ''));
        if ($key === '') {
            $key = self::ensurePersistentAppKey();
        }
        return hash('sha256', $key, true);
    }

    /**
     * Auto-generate APP_KEY 256-bit (64 hex) secara persisten saat setup awal jika belum diisi.
     * Menggunakan file lock agar aman dari race condition saat request awal bersamaan.
     */
    private static function ensurePersistentAppKey(): string {
        $rootDir = dirname(__DIR__, 2);
        $storageDir = $rootDir . DIRECTORY_SEPARATOR . 'storage';
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0750, true);
        }

        $keyFile = $storageDir . DIRECTORY_SEPARATOR . '.app_key';
        $lockFile = $storageDir . DIRECTORY_SEPARATOR . '.app_key.lock';
        $envFile = $rootDir . DIRECTORY_SEPARATOR . '.env';

        $lockHandle = @fopen($lockFile, 'c');
        if ($lockHandle !== false) {
            @flock($lockHandle, LOCK_EX);
        }

        try {
            // Double-check .env setelah memperoleh lock
            if (is_file($envFile) && is_readable($envFile)) {
                $envContent = (string) file_get_contents($envFile);
                if (preg_match('/^\s*APP_KEY\s*=\s*([^\r\n#]+)/m', $envContent, $m)) {
                    $existing = trim($m[1], " \t\"'");
                    if ($existing !== '') {
                        App::setEnv('APP_KEY', $existing);
                        return $existing;
                    }
                }
            }

            // Double-check storage/.app_key
            if (is_file($keyFile) && is_readable($keyFile)) {
                $stored = trim((string) file_get_contents($keyFile));
                if ($stored !== '') {
                    App::setEnv('APP_KEY', $stored);
                    return $stored;
                }
            }

            // Generate APP_KEY baru 256-bit
            $newKey = bin2hex(random_bytes(32));

            // Simpan ke .env jika file .env ada dan dapat ditulis
            if (is_file($envFile) && is_writable($envFile)) {
                $envContent = (string) file_get_contents($envFile);
                if (preg_match('/^\s*APP_KEY\s*=.*$/m', $envContent)) {
                    $updated = preg_replace('/^\s*APP_KEY\s*=.*$/m', 'APP_KEY=' . $newKey, $envContent, 1);
                } else {
                    $updated = rtrim($envContent) . "\nAPP_KEY=" . $newKey . "\n";
                }
                if ($updated !== null) {
                    @file_put_contents($envFile, $updated, LOCK_EX);
                }
            }

            // Simpan juga salinan persisten di storage/.app_key (izin 0600)
            if (@file_put_contents($keyFile, $newKey . "\n", LOCK_EX) !== false) {
                @chmod($keyFile, 0600);
            }

            App::setEnv('APP_KEY', $newKey);
            return $newKey;
        } finally {
            if ($lockHandle !== false) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
        }
    }

    /**
     * Enkripsi data sensitif server-side menggunakan AES-256-GCM
     */
    public static function encrypt(string $plaintext): string {
        $key = self::getAppKey();
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        return 'gcm:' . base64_encode($iv) . ':' . base64_encode($tag) . ':' . base64_encode($ciphertext);
    }

    /**
     * Dekripsi data sensitif server-side
     */
    public static function decrypt(string $payload): ?string {
        if (!str_starts_with($payload, 'gcm:')) {
            return $payload; // Kembalikan nilai langsung jika data lama belum terenkripsi
        }
        $parts = explode(':', substr($payload, 4));
        if (count($parts) !== 3) {
            return null;
        }
        [$b64Iv, $b64Tag, $b64Cipher] = $parts;
        $iv = base64_decode($b64Iv, true);
        $tag = base64_decode($b64Tag, true);
        $ciphertext = base64_decode($b64Cipher, true);
        if ($iv === false || $tag === false || $ciphertext === false || strlen($iv) !== 12 || strlen($tag) !== 16) {
            return null;
        }
        $key = self::getAppKey();
        $decrypted = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $decrypted !== false ? $decrypted : null;
    }

    public static function generateCsrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function clean(?string $input): string {
        if ($input === null) {
            return '';
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}
