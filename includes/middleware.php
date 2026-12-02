<?php
declare(strict_types=1);

/**
 * Middleware / Guard Akses Halaman & Data SIBACA
 * - Memastikan halaman terproteksi hanya diakses pengguna yang sudah login
 * - Membatasi akses URL berdasarkan role (siswa, guru, admin)
 * - Membatasi guru agar hanya dapat melihat data siswa di kelas tanggung jawabnya
 */

/**
 * Wajib login untuk mengakses halaman.
 */
function require_login(): array
{
    if (!is_logged_in()) {
        if (wants_json()) {
            json_response([
                'ok'      => false,
                'error'   => 'unauthorized',
                'message' => 'Silakan masuk terlebih dahulu untuk mengakses fitur ini.',
            ], 401);
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $safeIntended = sanitize_relative_path($requestUri);
        if (
            $safeIntended !== null &&
            !str_starts_with($safeIntended, 'login.php') &&
            !str_starts_with($safeIntended, 'actions/') &&
            !str_starts_with($safeIntended, 'api/')
        ) {
            $_SESSION['_intended_url'] = $safeIntended;
        }

        set_flash('warning', 'Perlu Masuk Akun', 'Silakan masuk terlebih dahulu untuk membuka halaman ini.');
        redirect('login.php');
    }

    $user = sibaca_refresh_session_user();
    if ($user === null) {
        if (wants_json()) {
            json_response([
                'ok'      => false,
                'error'   => 'unauthorized',
                'message' => 'Sesi akun sudah tidak aktif atau berakhir. Silakan masuk kembali.',
            ], 401);
        }
        redirect('login.php');
    }
    return $user;
}

/**
 * Halaman khusus tamu (jika sudah login dan aktif di DB, langsung arahkan ke dashboard perannya).
 */
function require_guest(): void
{
    if (!is_logged_in()) {
        return;
    }

    try {
        $user = sibaca_refresh_session_user();
    } catch (Throwable $e) {
        error_log('[SIBACA Middleware Guest Check] ' . $e->getMessage());
        $user = null;
    }

    if ($user !== null) {
        $home = role_home_url($user['role']);
        header('Location: ' . $home, true, 302);
        exit;
    }
}

/**
 * Wajib memiliki salah satu role yang diizinkan (contoh: ['guru', 'admin']).
 * Memblokir siswa yang mencoba mengubah URL langsung ke halaman guru atau admin.
 */
function require_role(array $allowedRoles): array
{
    $user = require_login();

    if (!in_array($user['role'], $allowedRoles, true)) {
        render_error_page(
            403,
            'Akses Ditolak',
            'Maaf, akunmu tidak memiliki izin untuk membuka halaman ini.',
            role_home_url($user['role'])
        );
    }

    return $user;
}

/**
 * Pastikan endpoint pengubah data dipanggil via POST dengan CSRF token valid.
 */
function require_post_csrf(): void
{
    if (!is_post()) {
        render_error_page(
            405,
            'Metode Tidak Diizinkan',
            'Permintaan harus dikirim menggunakan metode POST yang sah.',
            base_url('index.php')
        );
    }
    require_csrf_token();
}

/**
 * Ambil daftar ID kelas yang menjadi tanggung jawab seorang guru
 * (baik sebagai wali kelas maupun guru pengampu pada class_enrollments).
 *
 * @return int[]
 */
function get_teacher_class_ids(PDO $pdo, int $guruUserId): array
{
    $stmt = $pdo->prepare(
        "SELECT DISTINCT c.id
         FROM classes c
         LEFT JOIN class_enrollments ce
           ON ce.class_id = c.id
          AND ce.user_id = :guru_enroll_id
          AND ce.peran_kelas = 'guru_pengampu'
         WHERE c.is_active = 1
           AND (c.wali_guru_id = :guru_wali_id OR ce.user_id IS NOT NULL)"
    );
    $stmt->execute([
        ':guru_enroll_id' => $guruUserId,
        ':guru_wali_id'   => $guruUserId,
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return array_map('intval', $rows ?: []);
}

/**
 * Periksa apakah guru berhak mengakses data siswa tertentu berdasarkan kelas tanggung jawabnya.
 */
function teacher_can_access_student(PDO $pdo, int $guruUserId, int $studentUserId): bool
{
    if ($studentUserId <= 0) {
        return false;
    }

    $stmt = $pdo->prepare(
        "SELECT 1
         FROM users s
         INNER JOIN class_enrollments ce_s
            ON ce_s.user_id = s.id
           AND ce_s.peran_kelas = 'siswa'
         INNER JOIN classes c
            ON c.id = ce_s.class_id
           AND c.is_active = 1
         LEFT JOIN class_enrollments ce_g
            ON ce_g.class_id = c.id
           AND ce_g.user_id = :guru_enroll_id
           AND ce_g.peran_kelas = 'guru_pengampu'
         WHERE s.id = :student_id
           AND s.role = 'siswa'
           AND (c.wali_guru_id = :guru_wali_id OR ce_g.user_id IS NOT NULL)
         LIMIT 1"
    );

    $stmt->execute([
        ':guru_enroll_id' => $guruUserId,
        ':student_id'     => $studentUserId,
        ':guru_wali_id'   => $guruUserId,
    ]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Guard ketat kepemilikan data siswa:
 * - Siswa hanya boleh melihat data dirinya sendiri.
 * - Guru hanya boleh melihat data siswa pada kelas yang dibinanya.
 * - Administrator dapat melihat seluruh siswa aktif.
 */
function require_student_scope(PDO $pdo, int $targetStudentId): array
{
    $actor = require_login();

    if ($targetStudentId <= 0) {
        render_error_page(
            400,
            'Permintaan Tidak Valid',
            'Identitas siswa yang diminta tidak valid.',
            role_home_url($actor['role'])
        );
    }

    if ($actor['role'] === 'admin') {
        $student = find_user_by_id($pdo, $targetStudentId);
        if ($student === null || $student['role'] !== 'siswa') {
            render_error_page(404, 'Data Siswa Tidak Ditemukan', 'Siswa tidak ditemukan di sistem.', role_home_url($actor['role']));
        }
        return $student;
    }

    if ($actor['role'] === 'siswa') {
        if ((int) $actor['id'] !== $targetStudentId) {
            render_error_page(
                403,
                'Akses Ditolak',
                'Kamu hanya diperbolehkan melihat data belajarmu sendiri.',
                role_home_url('siswa')
            );
        }
        $student = find_user_by_id($pdo, $targetStudentId);
        if ($student === null) {
            render_error_page(404, 'Akun Tidak Ditemukan', 'Profil akun tidak ditemukan.', role_home_url('siswa'));
        }
        return $student;
    }

    if ($actor['role'] === 'guru') {
        if (!teacher_can_access_student($pdo, (int) $actor['id'], $targetStudentId)) {
            render_error_page(
                403,
                'Akses Siswa Ditolak',
                'Siswa tersebut tidak berada di kelas yang menjadi tanggung jawab Bapak/Ibu Guru.',
                role_home_url('guru')
            );
        }
        $student = find_user_by_id($pdo, $targetStudentId);
        if ($student === null) {
            render_error_page(404, 'Data Siswa Tidak Ditemukan', 'Siswa tidak ditemukan di sistem.', role_home_url('guru'));
        }
        return $student;
    }

    render_error_page(403, 'Akses Ditolak', 'Peran pengguna tidak dikenali.', base_url('login.php'));
}
