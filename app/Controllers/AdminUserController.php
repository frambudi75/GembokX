<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Models\SystemSetting;
use App\Services\DiscordNotifier;
use App\Services\SessionService;
use App\Middleware\AuthMiddleware;
use App\Helpers\Router;
use App\Helpers\View;

class AdminUserController {
    public function __construct() {
        AuthMiddleware::check();
        $user = SessionService::user();
        if (($user['role'] ?? 'user') !== 'admin') {
            if (Router::isApiRequest()) {
                Router::json(['success' => false, 'message' => 'Akses ditolak: Hanya Administrator yang berwenang.'], 403);
            } else {
                Router::redirect('/vault');
            }
        }
    }

    /**
     * Tampilan Halaman Manajemen Pengguna
     */
    public function index(): void {
        $user = User::findById((int) SessionService::userId());
        $systemDiscordWebhook = SystemSetting::get('discord_webhook_url', '');
        View::render('vault/users', [
            'title' => 'Manajemen Pengguna & Anggota — GembokX',
            'user' => $user,
            'systemDiscordWebhook' => $systemDiscordWebhook ?? '',
            'vaultKey' => [
                'encrypted' => $user['encrypted_vault_key'] ?? '',
                'iv' => $user['vault_key_iv'] ?? '',
                'salt' => $user['kdf_salt'] ?? '',
                'iterations' => (int) ($user['kdf_iterations'] ?? 600000)
            ]
        ]);
    }

    /**
     * API: Mengambil Daftar Semua Pengguna beserta Statistik
     */
    public function listUsers(): void {
        $users = User::getAllWithStats();
        Router::json([
            'success' => true,
            'users' => $users
        ]);
    }

    /**
     * API: Mendaftarkan Pengguna / Teman Baru dengan Kunci Enkripsi Zero-Knowledge
     */
    public function createUser(): void {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $email = strtolower(trim($data['email'] ?? ''));
        $username = trim($data['username'] ?? '');
        $role = in_array($data['role'] ?? '', ['admin', 'user']) ? $data['role'] : 'user';
        $fullName = trim($data['full_name'] ?? '');
        $phone = trim($data['phone'] ?? '');

        $authKey = trim($data['auth_key'] ?? '');
        $kdfSalt = trim($data['kdf_salt'] ?? '');
        $kdfIterations = (int) ($data['kdf_iterations'] ?? 600000);
        $encryptedVaultKey = trim($data['encrypted_vault_key'] ?? '');
        $vaultKeyIv = trim($data['vault_key_iv'] ?? '');
        $recoveryCode = trim($data['recovery_code'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Router::json(['success' => false, 'message' => 'Format email tidak valid.'], 400);
        }

        if (empty($username) || empty($authKey) || empty($encryptedVaultKey) || empty($vaultKeyIv)) {
            Router::json(['success' => false, 'message' => 'Email, Username, dan Kunci Enkripsi wajib terisi.'], 400);
        }

        if (User::findByEmail($email)) {
            Router::json(['success' => false, 'message' => 'Email ini sudah terdaftar di sistem.'], 409);
        }

        try {
            $newUserId = User::create([
                'email' => $email,
                'username' => $username,
                'role' => $role,
                'full_name' => $fullName,
                'phone' => $phone,
                'is_active' => 1,
                'auth_key' => $authKey,
                'kdf_salt' => $kdfSalt,
                'kdf_iterations' => $kdfIterations,
                'encrypted_vault_key' => $encryptedVaultKey,
                'vault_key_iv' => $vaultKeyIv,
                'recovery_code' => $recoveryCode
            ]);

            ActivityLog::log(SessionService::userId(), "created_user_{$newUserId}");

            Router::json([
                'success' => true,
                'message' => "Pengguna {$username} ({$email}) berhasil ditambahkan!",
                'user_id' => $newUserId
            ]);
        } catch (\Exception $e) {
            error_log('AdminUserController::createUser error: ' . $e->getMessage());
            Router::json(['success' => false, 'message' => 'Gagal membuat pengguna. Silakan periksa data dan coba kembali.'], 500);
        }
    }

    /**
     * API: Aktifkan / Nonaktifkan Pengguna
     */
    public function toggleStatus(): void {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $targetId = (int) ($data['id'] ?? 0);
        $isActive = (int) ($data['is_active'] ?? 1);

        if ($targetId <= 0) {
            Router::json(['success' => false, 'message' => 'ID Pengguna tidak valid.'], 400);
        }

        if ($targetId === SessionService::userId()) {
            Router::json(['success' => false, 'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'], 400);
        }

        User::toggleStatus($targetId, $isActive);
        SessionService::clearUserCache($targetId);
        ActivityLog::log(SessionService::userId(), "toggled_status_user_{$targetId}_to_{$isActive}");

        $msg = $isActive ? 'Akun pengguna berhasil diaktifkan.' : 'Akun pengguna berhasil dinonaktifkan.';
        Router::json(['success' => true, 'message' => $msg]);
    }

    /**
     * API: Mengubah Role Pengguna (Admin / User)
     */
    public function changeRole(): void {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $targetId = (int) ($data['id'] ?? 0);
        $role = in_array($data['role'] ?? '', ['admin', 'user']) ? $data['role'] : 'user';

        if ($targetId <= 0) {
            Router::json(['success' => false, 'message' => 'ID Pengguna tidak valid.'], 400);
        }

        if ($targetId === SessionService::userId()) {
            Router::json(['success' => false, 'message' => 'Anda tidak dapat mengubah peran akun Anda sendiri.'], 400);
        }

        User::changeRole($targetId, $role);
        SessionService::clearUserCache($targetId);
        ActivityLog::log(SessionService::userId(), "changed_role_user_{$targetId}_to_{$role}");

        Router::json(['success' => true, 'message' => 'Peran pengguna berhasil diubah menjadi ' . ucfirst($role) . '.']);
    }

    /**
     * API: Menghapus Pengguna Secara Permanen
     */
    public function deleteUser(): void {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $targetId = (int) ($data['id'] ?? 0);
        if ($targetId <= 0) {
            Router::json(['success' => false, 'message' => 'ID Pengguna tidak valid.'], 400);
        }

        if ($targetId === SessionService::userId()) {
            Router::json(['success' => false, 'message' => 'Anda tidak dapat menghapus akun Anda sendiri.'], 400);
        }

        User::delete($targetId);
        SessionService::clearUserCache($targetId);
        ActivityLog::log(SessionService::userId(), "deleted_user_{$targetId}");

        Router::json(['success' => true, 'message' => 'Pengguna dan seluruh data brankasnya berhasil dihapus.']);
    }

    /**
     * API: Reset Master Password Pengguna (Generate ulang kunci Zero-Knowledge)
     */
    public function resetPassword(): void {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $targetId = (int) ($data['id'] ?? 0);
        $authKey = trim($data['auth_key'] ?? '');
        $kdfSalt = trim($data['kdf_salt'] ?? '');
        $kdfIterations = (int) ($data['kdf_iterations'] ?? 600000);
        $encryptedVaultKey = trim($data['encrypted_vault_key'] ?? '');
        $vaultKeyIv = trim($data['vault_key_iv'] ?? '');
        $recoveryCode = trim($data['recovery_code'] ?? '');

        if ($targetId <= 0) {
            Router::json(['success' => false, 'message' => 'ID Pengguna tidak valid.'], 400);
        }

        if ($targetId === SessionService::userId()) {
            Router::json(['success' => false, 'message' => 'Gunakan menu Pengaturan Akun untuk mengubah Master Password Anda sendiri.'], 400);
        }

        if (empty($authKey) || empty($kdfSalt) || empty($encryptedVaultKey) || empty($vaultKeyIv) || empty($recoveryCode)) {
            Router::json(['success' => false, 'message' => 'Parameter kunci enkripsi baru tidak lengkap.'], 400);
        }

        $targetUser = User::findById($targetId);
        if (!$targetUser) {
            Router::json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        User::resetPasswordWithNewKeys(
            $targetId,
            $authKey,
            $kdfSalt,
            $kdfIterations,
            $encryptedVaultKey,
            $vaultKeyIv,
            $recoveryCode
        );

        SessionService::clearUserCache($targetId);
        ActivityLog::log(SessionService::userId(), "reset_password_user_{$targetId}");

        Router::json([
            'success' => true,
            'message' => "Master Password untuk @{$targetUser['username']} berhasil direset."
        ]);
    }

    /**
     * API: Memperbarui Discord Webhook Sistem (Global untuk seluruh aktivitas akun)
     */
    public function updateSystemDiscord(): void {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $webhookUrl = trim($data['webhook_url'] ?? '');
        if (!empty($webhookUrl) && !DiscordNotifier::isValidWebhookUrl($webhookUrl)) {
            Router::json(['success' => false, 'message' => 'Webhook URL harus menggunakan HTTPS resmi Discord (https://discord.com/api/webhooks/...).'], 400);
        }

        SystemSetting::set('discord_webhook_url', !empty($webhookUrl) ? $webhookUrl : null);

        Router::json([
            'success' => true,
            'message' => !empty($webhookUrl)
                ? 'Webhook Discord Sistem berhasil disimpan! Seluruh aktivitas login & keamanan kini dikirim ke saluran ini.'
                : 'Webhook Discord Sistem telah dinonaktifkan.'
        ]);
    }

    /**
     * API: Menguji Pengiriman Discord Webhook Sistem
     */
    public function testSystemDiscord(): void {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $webhookUrl = trim($data['webhook_url'] ?? '');
        if (empty($webhookUrl)) {
            $webhookUrl = trim((string) SystemSetting::get('discord_webhook_url', ''));
        }

        if (!DiscordNotifier::isValidWebhookUrl($webhookUrl)) {
            Router::json(['success' => false, 'message' => 'Masukkan Webhook URL Discord HTTPS yang valid (https://discord.com/api/webhooks/...).'], 400);
        }

        $user = User::findById((int) SessionService::userId());
        $ok = DiscordNotifier::send($webhookUrl, 'webhook_test', [
            'user_email' => $user['email'] ?? 'admin@gembokx.local',
            'user_name' => $user['username'] ?? 'admin'
        ]);

        if ($ok) {
            Router::json(['success' => true, 'message' => 'Notifikasi uji coba sistem berhasil dikirim ke saluran Discord Anda!']);
        } else {
            Router::json(['success' => false, 'message' => 'Gagal mengirim ke Discord. Periksa izin saluran atau format URL Webhook.'], 500);
        }
    }
}
