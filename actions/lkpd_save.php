<?php
declare(strict_types=1);

/**
 * Controller Action: Simpan Draft & Pengumpulan Final E-LKPD (POST)
 * - Wajib autentikasi & pemeriksaan role
 * - Wajib validasi CSRF token
 * - User ID dan Class ID selalu diambil dari session & enrollment database
 * - Menggunakan transaksi database + row locking untuk mencegah duplikasi & manipulasi pasca-kumpul
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$lkpdIdRaw = filter_var($_POST['lkpd_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$kodeLkpd = trim((string) ($_POST['kode_lkpd'] ?? ''));

$mode = strtolower(trim((string) ($_POST['mode'] ?? 'submit')));
if (!in_array($mode, ['draft', 'submit'], true)) {
    $mode = 'submit';
}

if ($lkpdIdRaw <= 0 && $kodeLkpd === '') {
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Identitas E-LKPD tidak valid.',
        ], 400);
    }
    set_flash('warning', 'Permintaan Tidak Valid', 'Identitas E-LKPD yang dipilih tidak valid.');
    redirect('e-lkpd.php');
}

$trimBounded = static function (string $key, int $maxLen): string {
    $val = trim((string) ($_POST[$key] ?? ''));
    if ($val !== '' && mb_strlen($val) > $maxLen) {
        $val = mb_substr($val, 0, $maxLen);
    }
    return $val;
};

$namaPengirim     = $trimBounded('nama_pengirim', 120);
$anggotaKelompok  = $trimBounded('anggota_kelompok', 1000);
$gagasanUtama     = $trimBounded('gagasan_utama', 5000);
$informasiPenting = $trimBounded('informasi_penting', 5000);
$jawabanLkpd      = $trimBounded('jawaban_lkpd', 8000);
$catatanLkpd      = $trimBounded('catatan_lkpd', 2000);

try {
    $pdo = sibaca_db();

    if ($lkpdIdRaw > 0) {
        $stmtLkpd = $pdo->prepare(
            "SELECT id, kode_lkpd, judul_lkpd, tipe_pengerjaan, skor_maks
             FROM lkpd
             WHERE id = :lid AND status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmtLkpd->execute([':lid' => $lkpdIdRaw]);
    } else {
        $stmtLkpd = $pdo->prepare(
            "SELECT id, kode_lkpd, judul_lkpd, tipe_pengerjaan, skor_maks
             FROM lkpd
             WHERE kode_lkpd = :kode AND status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmtLkpd->execute([':kode' => $kodeLkpd]);
    }

    $lkpd = $stmtLkpd->fetch();
    if ($lkpd === false) {
        if (wants_json()) {
            json_response([
                'ok'      => false,
                'message' => 'E-LKPD tidak ditemukan atau belum dipublikasikan.',
            ], 404);
        }
        set_flash('warning', 'E-LKPD Tidak Ditemukan', 'Lembar kerja yang dipilih tidak tersedia.');
        redirect('e-lkpd.php');
    }

    $lkpdId = (int) $lkpd['id'];
    $isKelompok = ($lkpd['tipe_pengerjaan'] === 'kelompok');
    $anggotaForDb = $isKelompok && $anggotaKelompok !== '' ? $anggotaKelompok : null;
    $catatanForDb = $catatanLkpd !== '' ? $catatanLkpd : null;

    if ($namaPengirim === '') {
        $namaPengirim = (string) $actor['nama_lengkap'];
    }

    if ($mode === 'submit') {
        $errors = [];
        if (mb_strlen($namaPengirim) < 2) {
            $errors['nama_pengirim'] = 'Nama pengirim / kelompok wajib diisi.';
        }
        if ($gagasanUtama === '') {
            $errors['gagasan_utama'] = 'Jawaban pertanyaan nomor 1 wajib diisi.';
        }
        if ($informasiPenting === '') {
            $errors['informasi_penting'] = 'Jawaban pertanyaan nomor 2 wajib diisi.';
        }
        if ($jawabanLkpd === '') {
            $errors['jawaban_lkpd'] = 'Jawaban pertanyaan nomor 3 wajib diisi.';
        }

        if (!empty($errors)) {
            $firstErr = reset($errors);
            if (wants_json()) {
                json_response([
                    'ok'      => false,
                    'errors'  => $errors,
                    'message' => $firstErr,
                ], 422);
            }
            set_flash('warning', 'Isian Belum Lengkap', $firstErr);
            redirect('detail-lkpd.php?id=' . $lkpdId);
        }
    }

    $classId = sibaca_get_user_primary_class_id($pdo, $userId);
    $submissionId = 0;
    $xpAwardedNow = false;

    $pdo->beginTransaction();
    try {
        $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
        $stmtUserLock->execute([':uid' => $userId]);
        $stmtUserLock->fetchColumn();

        $stmtExisting = $pdo->prepare(
            'SELECT id, status_pengerjaan
             FROM lkpd_submissions
             WHERE user_id = :uid AND lkpd_id = :lid
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE'
        );
        $stmtExisting->execute([
            ':uid' => $userId,
            ':lid' => $lkpdId,
        ]);
        $existing = $stmtExisting->fetch();

        if ($existing !== false && in_array($existing['status_pengerjaan'], ['terkumpul', 'dinilai'], true)) {
            $pdo->rollBack();
            $lockedMsg = 'E-LKPD ini sudah dikumpulkan sebelumnya dan sedang/telah diperiksa guru, sehingga tidak dapat diubah lagi.';
            if (wants_json()) {
                json_response([
                    'ok'                => false,
                    'locked'            => true,
                    'status_pengerjaan' => (string) $existing['status_pengerjaan'],
                    'message'           => $lockedMsg,
                ], 409);
            }
            set_flash('info', 'Sudah Dikumpulkan', $lockedMsg);
            redirect('detail-lkpd.php?id=' . $lkpdId);
        }

        $targetStatus = ($mode === 'submit') ? 'terkumpul' : 'belum_dikerjakan';

        if ($existing !== false) {
            $submissionId = (int) $existing['id'];
            $stmtUpd = $pdo->prepare(
                'UPDATE lkpd_submissions
                 SET class_id = :cid,
                     nama_pengirim = :nama,
                     anggota_kelompok = :anggota,
                     gagasan_utama = :gagasan,
                     informasi_penting = :info,
                     jawaban_lkpd = :jawaban,
                     catatan_lkpd = :catatan,
                     status_pengerjaan = :status,
                     submitted_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND user_id = :uid'
            );
            $stmtUpd->execute([
                ':cid'     => $classId,
                ':nama'    => $namaPengirim,
                ':anggota' => $anggotaForDb,
                ':gagasan' => $gagasanUtama,
                ':info'    => $informasiPenting,
                ':jawaban' => $jawabanLkpd,
                ':catatan' => $catatanForDb,
                ':status'  => $targetStatus,
                ':id'      => $submissionId,
                ':uid'     => $userId,
            ]);
        } else {
            $stmtIns = $pdo->prepare(
                'INSERT INTO lkpd_submissions
                    (lkpd_id, user_id, class_id, nama_pengirim, anggota_kelompok,
                     gagasan_utama, informasi_penting, jawaban_lkpd, catatan_lkpd, status_pengerjaan)
                 VALUES
                    (:lid, :uid, :cid, :nama, :anggota,
                     :gagasan, :info, :jawaban, :catatan, :status)'
            );
            $stmtIns->execute([
                ':lid'     => $lkpdId,
                ':uid'     => $userId,
                ':cid'     => $classId,
                ':nama'    => $namaPengirim,
                ':anggota' => $anggotaForDb,
                ':gagasan' => $gagasanUtama,
                ':info'    => $informasiPenting,
                ':jawaban' => $jawabanLkpd,
                ':catatan' => $catatanForDb,
                ':status'  => $targetStatus,
            ]);
            $submissionId = (int) $pdo->lastInsertId();
        }

        if ($mode === 'submit') {
            $xpAwardedNow = sibaca_award_xp(
                $pdo,
                $userId,
                'lkpd',
                $lkpdId,
                30,
                'Mengumpulkan ' . (string) $lkpd['judul_lkpd']
            );
        }

        $pdo->commit();
        if ($mode === 'submit') {
            sibaca_sync_session_xp($pdo, $userId);
        }
    } catch (Throwable $inner) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $inner;
    }

    if ($mode === 'draft') {
        $msg = 'Draft E-LKPD tersimpan di server.';
        if (wants_json()) {
            json_response([
                'ok'                => true,
                'mode'              => 'draft',
                'status_pengerjaan' => 'belum_dikerjakan',
                'submission_id'     => $submissionId,
                'lkpd_id'           => $lkpdId,
                'saved_at_label'    => date('H:i:s'),
                'message'           => $msg,
            ], 200);
        }
        set_flash('info', 'Draft Tersimpan', $msg);
        redirect('detail-lkpd.php?id=' . $lkpdId);
    }

    $successMsg = $xpAwardedNow
        ? 'E-LKPD berhasil dikumpulkan ke guru dan kamu mendapatkan +30 XP!'
        : 'E-LKPD berhasil dikumpulkan dan tersimpan di akun belajarmu.';

    if (wants_json()) {
        json_response([
            'ok'                => true,
            'mode'              => 'submit',
            'status_pengerjaan' => 'terkumpul',
            'submission_id'     => $submissionId,
            'lkpd_id'           => $lkpdId,
            'xp_awarded'        => $xpAwardedNow ? 30 : 0,
            'redirect_url'      => base_url('e-lkpd.php'),
            'message'           => $successMsg,
        ], 200);
    }

    set_flash('success', 'E-LKPD Terkumpul!', $successMsg);
    redirect('e-lkpd.php');
} catch (Throwable $e) {
    error_log('[SIBACA Action LKPD Save] ' . $e->getMessage());
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Gagal menyimpan lembar kerja ke basis data. Silakan coba kembali.',
        ], 500);
    }
    set_flash('danger', 'Gagal Menyimpan', 'Terjadi gangguan saat menyimpan lembar kerja.');
    redirect($lkpdIdRaw > 0 ? 'detail-lkpd.php?id=' . $lkpdIdRaw : 'e-lkpd.php');
}
