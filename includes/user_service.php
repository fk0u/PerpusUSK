<?php
/**
 * Simple Library Web App - User Service
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

/**
 * Menangani semua aksi manajemen pengguna (update role, delete)
 * 
 * Fungsi ini memproses request POST untuk mengubah role user atau menghapus user
 * dan mengembalikan data semua pengguna untuk ditampilkan
 * 
 * @param PDO $pdo Koneksi database
 * @return array Array berisi users, message, dan errors
 */
function handle_user_actions(PDO $pdo): array
{
    // Inisialisasi pesan dan error
    $message = '';
    $errors = [];
    
    // Cek apakah ada request POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['user_action'] ?? '';
        
        // Validasi CSRF token untuk keamanan
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token keamanan tidak valid';
        } else {
            try {
                // Proses aksi berdasarkan tipe aksi
                switch ($action) {
                    case 'update_role':
                        // Ambil data dari form
                        $userId = (int)($_POST['user_id'] ?? 0);
                        $newRole = trim($_POST['role'] ?? '');
                        
                        // Validasi input
                        if ($userId <= 0) {
                            $errors[] = 'ID pengguna tidak valid';
                        } elseif (!in_array($newRole, ['petugas', 'pengunjung'], true)) {
                            $errors[] = 'Role tidak valid';
                        } else {
                            // Update role pengguna di database
                            $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
                            $stmt->execute([$newRole, $userId]);
                            $message = 'Role pengguna berhasil diperbarui';
                        }
                        break;
                        
                    case 'delete':
                        // Ambil user ID yang akan dihapus
                        $userId = (int)($_POST['user_id'] ?? 0);
                        $currentUser = current_user();
                        
                        // Validasi: tidak boleh hapus diri sendiri
                        if ($userId <= 0) {
                            $errors[] = 'ID pengguna tidak valid';
                        } elseif ($userId === (int)$currentUser['id']) {
                            $errors[] = 'Tidak bisa menghapus akun sendiri';
                        } else {
                            // Hapus pengguna dari database
                            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                            $stmt->execute([$userId]);
                            $message = 'Pengguna berhasil dihapus';
                        }
                        break;
                }
            } catch (PDOException $e) {
                // Tangkap error database
                $errors[] = 'Kesalahan database: ' . $e->getMessage();
            }
        }
    }
    
    // Ambil semua data pengguna untuk ditampilkan
    $users = [];
    try {
        $stmt = $pdo->query('
            SELECT id, name, email, role, created_at 
            FROM users 
            ORDER BY created_at DESC
        ');
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $errors[] = 'Gagal mengambil data pengguna: ' . $e->getMessage();
    }
    
    // Kembalikan data ke halaman
    return [
        'users' => $users,
        'message' => $message,
        'errors' => $errors,
    ];
}
