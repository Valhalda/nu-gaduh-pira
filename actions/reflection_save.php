<?php
declare(strict_types=1);

/**
 * Controller Action: Simpan atau Perbarui Refleksi Pembelajaran Siswa (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - User ID & Class ID berasal dari session dan database (class_enrollments)
 * - Memvalidasi seluruh isian di server
 * - Mendukung pembuatan baru (INSERT) maupun pembaruan refleksi milik sendiri (UPDATE) dengan pengecekan kepemilikan ketat
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/evaluation_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$reflectionId = filter_var($_POST['reflection_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

$failAction = static function (int $statusCode, string $title, string $message, array $errors = []): never {
    if (wants_json()) {
        json_response([
            'ok'         => false,
            'message'    => $message,
            'errors'     => $errors,
            'csrf_token' => csrf_token(),
        ], $statusCode);
    }
    set_flash($statusCode >= 500 ? 'danger' : 'warning', $title, $message);
    redirect('refleksi.php');
};

$trimBounded = static function (string $key, int $maxLen): string {
    $val = trim((string) ($_POST[$key] ?? ''));
    if ($val !== '' && mb_strlen($val) > $maxLen) {
        $val = mb_substr($val, 0, $maxLen);
    }
    return $val;
};

$topikRefleksi = $trimBounded('topik_refleksi', 180);
if ($topikRefleksi === '') {
    $topikRefleksi = 'Refleksi Pembelajaran Teks Informasi & SQ3R';
}

$tingkatPemahaman = trim((string) ($_POST['tingkat_pemahaman'] ?? ''));
$kendalaKategori = trim((string) ($_POST['kesulitan_belajar'] ?? ($_POST['kendala_kategori'] ?? '')));
$halDipahami = $trimBounded('pengalaman_belajar', 4000);
if ($halDipahami === '') {
    $halDipahami = $trimBounded('hal_dipahami', 4000);
}
$kendalaDetail = $trimBounded('kendala_detail', 2000);
$rencanaPerbaikan = $trimBounded('pesan_siswa', 3000);
if ($rencanaPerbaikan === '') {
    $rencanaPerbaikan = $trimBounded('rencana_perbaikan', 3000);
}

$feelingMap = [
    'sangat_paham' => ['emoji' => '😃', 'label' => 'Sangat Paham'],
    'cukup_paham'  => ['emoji' => '🙂', 'label' => 'Cukup Paham'],
    'kurang_paham' => ['emoji' => '🤔', 'label' => 'Perlu Bimbingan'],
];

$constraintLabels = sibaca_reflection_constraint_labels();

$errors = [];
if (!isset($feelingMap[$tingkatPemahaman])) {
    $errors['tingkat_pemahaman'] = 'Pilih salah satu tingkat pemahamanmu terlebih dahulu.';
}
if (!isset($constraintLabels[$kendalaKategori])) {
    $errors['kesulitan_belajar'] = 'Pilih kategori tantangan atau kendala belajar yang valid.';
}
if (mb_strlen($halDipahami) < 5) {
    $errors['pengalaman_belajar'] = 'Tuliskan pengalaman belajarmu minimal 5 karakter.';
}

if (!empty($errors)) {
    $firstErr = (string) reset($errors);
    $failAction(422, 'Refleksi Belum Lengkap', $firstErr, $errors);
}

$emotikon = $feelingMap[$tingkatPemahaman]['emoji'];
$tingkatLabel = $feelingMap[$tingkatPemahaman]['label'];
$kendalaLabel = $constraintLabels[$kendalaKategori];

try {
    $pdo = sibaca_db();
    $classId = sibaca_get_user_primary_class_id($pdo, $userId);

    $pdo->beginTransaction();

    $isUpdated = false;
    if ($reflectionId > 0) {
        $stmtCheck = $pdo->prepare('SELECT id, user_id FROM reflections WHERE id = :rid LIMIT 1 FOR UPDATE');
        $stmtCheck->execute([':rid' => $reflectionId]);
        $existing = $stmtCheck->fetch();

        if ($existing === false) {
            $pdo->rollBack();
            $failAction(404, 'Refleksi Tidak Ditemukan', 'Catatan refleksi yang akan diperbarui tidak ditemukan.');
        }

        if ((int) $existing['user_id'] !== $userId) {
            $pdo->rollBack();
            $failAction(403, 'Akses Ditolak', 'Kamu tidak memiliki izin untuk mengubah refleksi milik siswa lain.');
        }

        $stmtUpd = $pdo->prepare(
            'UPDATE reflections
             SET class_id = :cid,
                 topik_refleksi = :topik,
                 emotikon_perasaan = :emo,
                 tingkat_pemahaman = :tp,
                 kendala_kategori = :kk,
                 hal_dipahami = :hal,
                 kendala_detail = :kdet,
                 rencana_perbaikan = :ren
             WHERE id = :rid AND user_id = :uid'
        );
        $stmtUpd->execute([
            ':cid'   => $classId,
            ':topik' => $topikRefleksi,
            ':emo'   => $emotikon,
            ':tp'    => $tingkatPemahaman,
            ':kk'    => $kendalaKategori,
            ':hal'   => $halDipahami,
            ':kdet'  => $kendalaDetail !== '' ? $kendalaDetail : null,
            ':ren'   => $rencanaPerbaikan !== '' ? $rencanaPerbaikan : null,
            ':rid'   => $reflectionId,
            ':uid'   => $userId,
        ]);
        $savedId = $reflectionId;
        $isUpdated = true;
    } else {
        $stmtIns = $pdo->prepare(
            'INSERT INTO reflections
                (user_id, class_id, topik_refleksi, emotikon_perasaan, tingkat_pemahaman,
                 kendala_kategori, hal_dipahami, kendala_detail, rencana_perbaikan)
             VALUES
                (:uid, :cid, :topik, :emo, :tp,
                 :kk, :hal, :kdet, :ren)'
        );
        $stmtIns->execute([
            ':uid'   => $userId,
            ':cid'   => $classId,
            ':topik' => $topikRefleksi,
            ':emo'   => $emotikon,
            ':tp'    => $tingkatPemahaman,
            ':kk'    => $kendalaKategori,
            ':hal'   => $halDipahami,
            ':kdet'  => $kendalaDetail !== '' ? $kendalaDetail : null,
            ':ren'   => $rencanaPerbaikan !== '' ? $rencanaPerbaikan : null,
        ]);
        $savedId = (int) $pdo->lastInsertId();
    }

    $stmtSaved = $pdo->prepare(
        'SELECT r.*, c.nama_kelas
         FROM reflections r
         LEFT JOIN classes c ON c.id = r.class_id
         WHERE r.id = :rid
         LIMIT 1'
    );
    $stmtSaved->execute([':rid' => $savedId]);
    $savedRow = $stmtSaved->fetch();

    $pdo->commit();

    $ts = $savedRow !== false ? strtotime((string) $savedRow['created_at']) : time();
    $itemPayload = [
        'id'                      => $savedId,
        'topik_refleksi'          => $topikRefleksi,
        'emotikon_perasaan'       => $emotikon,
        'tingkat_pemahaman'       => $tingkatPemahaman,
        'tingkat_pemahaman_label' => $tingkatLabel,
        'kendala_kategori'        => $kendalaKategori,
        'kendala_label'           => $kendalaLabel,
        'hal_dipahami'            => $halDipahami,
        'kendala_detail'          => $kendalaDetail !== '' ? $kendalaDetail : null,
        'rencana_perbaikan'       => $rencanaPerbaikan !== '' ? $rencanaPerbaikan : null,
        'nama_kelas'              => $savedRow !== false ? ($savedRow['nama_kelas'] ?? null) : null,
        'date_formatted'          => $ts !== false ? date('d M Y, H:i', $ts) : date('d M Y, H:i'),
    ];

    $msg = $isUpdated
        ? 'Catatan refleksimu berhasil diperbarui di basis data.'
        : 'Terima kasih! Refleksi belajarmu berhasil disimpan ke akun SIBACA.';

    if (wants_json()) {
        json_response([
            'ok'         => true,
            'updated'    => $isUpdated,
            'item'       => $itemPayload,
            'csrf_token' => csrf_token(),
            'message'    => $msg,
        ], 200);
    }

    set_flash('success', 'Refleksi Tersimpan!', $msg);
    redirect('refleksi.php');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SIBACA Action Reflection Save] ' . $e->getMessage());
    $failAction(500, 'Gagal Menyimpan Refleksi', 'Terjadi gangguan saat menyimpan refleksi ke basis data.');
}
