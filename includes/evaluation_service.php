<?php
declare(strict_types=1);

/**
 * Layanan Evaluasi Sumatif SIBACA
 * - Mengelola siklus sesi ujian (berlangsung, selesai, waktu_habis)
 * - Validasi batas waktu 100% berdasarkan jam basis data MySQL (NOW() & expires_at)
 * - Penilaian otomatis soal pilihan ganda & pengisian uraian secara transaksional
 * - Pemisahan ketat: kunci jawaban (is_correct) dan rubrik tidak pernah dikirim selama sesi berlangsung
 */

/**
 * Hitung predikat, kategori huruf, dan status ketuntasan berdasarkan skor & KKM evaluasi.
 *
 * @return array{kategori: string, predikat: string, status_tuntas: int}
 */
function sibaca_evaluate_grade_meta(float $score, int $kkm = 70): array
{
    $rounded = (int) round($score);
    $effectiveKkm = max(1, min(100, $kkm));

    if ($rounded >= max(85, $effectiveKkm)) {
        return [
            'kategori'      => 'A',
            'predikat'      => 'Mahir',
            'status_tuntas' => 1,
        ];
    }
    if ($rounded >= $effectiveKkm) {
        return [
            'kategori'      => 'B',
            'predikat'      => 'Baik',
            'status_tuntas' => 1,
        ];
    }
    if ($rounded >= 50) {
        return [
            'kategori'      => 'C',
            'predikat'      => 'Cukup',
            'status_tuntas' => 0,
        ];
    }

    return [
        'kategori'      => 'D',
        'predikat'      => 'Perlu Bimbingan',
        'status_tuntas' => 0,
    ];
}

/**
 * Label bahasa Indonesia yang ramah siswa untuk kode kompetensi evaluasi.
 */
function sibaca_competency_label(string $kode): string
{
    return match ($kode) {
        'gagasan_pokok' => 'Gagasan Utama',
        'fakta_data'    => 'Fakta & Data',
        'sebab_akibat'  => 'Sebab - Akibat',
        'kesimpulan'    => 'Kesimpulan',
        default         => 'Pemahaman Teks',
    };
}

/**
 * Label bahasa Indonesia untuk kategori kendala refleksi siswa.
 */
function sibaca_reflection_constraint_labels(): array
{
    return [
        'menemukan_gagasan_pokok' => 'Menemukan gagasan pokok dan kalimat utama',
        'memahami_istilah_ilmiah' => 'Memahami kata-kata teknis atau istilah ilmiah yang baru',
        'membuat_pertanyaan'      => 'Membuat kalimat pertanyaan yang relevan di tahap Question',
        'menceritakan_kembali'    => 'Menceritakan kembali dengan kata-kata sendiri di tahap Recite',
        'tidak_ada_kesulitan'     => 'Tidak ada kesulitan yang berarti (semuanya lancar)',
    ];
}

/**
 * Tutup dan nilai otomatis sesi evaluasi milik user yang sudah melewati batas waktu server (expires_at <= NOW()).
 *
 * @return int[] Daftar session_id yang baru saja ditutup otomatis karena waktu habis
 */
function sibaca_auto_close_expired_sessions(PDO $pdo, int $userId, ?int $evaluationId = null): array
{
    $sql = "SELECT id
            FROM evaluation_sessions
            WHERE user_id = :uid
              AND status_sesi = 'berlangsung'
              AND TIMESTAMPDIFF(SECOND, NOW(), expires_at) <= 0";
    $params = [':uid' => $userId];
    if ($evaluationId !== null && $evaluationId > 0) {
        $sql .= ' AND evaluation_id = :eid';
        $params[':eid'] = $evaluationId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $expiredIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

    $closedIds = [];
    foreach ($expiredIds as $sid) {
        try {
            $result = sibaca_finalize_evaluation_session($pdo, $sid, $userId, [], [], true);
            if ($result['ok']) {
                $closedIds[] = $sid;
            }
        } catch (Throwable $e) {
            error_log('[SIBACA Eval Auto-Close] Session ' . $sid . ': ' . $e->getMessage());
        }
    }

    return $closedIds;
}

/**
 * Finalisasi dan nilai sesi evaluasi di sisi server secara transaksional.
 * - Mengunci baris evaluation_sessions (FOR UPDATE) untuk mencegah submit ganda
 * - Memeriksa kepemilikan user_id dan status_sesi === 'berlangsung'
 * - Menggabungkan jawaban POST terbaru dengan jawaban tersimpan sementara (autosave) di evaluation_answers
 * - Menghitung skor Pilihan Ganda murni dari evaluation_options.is_correct
 * - Memberikan XP idempoten melalui sibaca_award_xp()
 *
 * @param array<int|string, mixed> $submittedPgAnswers Map question_id => option_id atau kode opsi
 * @param array<int|string, mixed> $submittedEssays    Map question_id => teks jawaban uraian
 * @return array<string, mixed>
 */
function sibaca_finalize_evaluation_session(
    PDO $pdo,
    int $sessionId,
    int $userId,
    array $submittedPgAnswers = [],
    array $submittedEssays = [],
    bool $clientTimedOut = false
): array {
    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }

    try {
        $stmtSession = $pdo->prepare(
            "SELECT es.*, e.kode_evaluasi, e.judul_evaluasi, e.kkm, e.durasi_menit, e.status_publikasi,
                    TIMESTAMPDIFF(SECOND, NOW(), es.expires_at) AS remaining_seconds
             FROM evaluation_sessions es
             INNER JOIN evaluations e ON e.id = es.evaluation_id
             WHERE es.id = :sid
             LIMIT 1
             FOR UPDATE"
        );
        $stmtSession->execute([':sid' => $sessionId]);
        $session = $stmtSession->fetch();

        if ($session === false) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Sesi evaluasi tidak ditemukan.',
            ];
        }

        if ((int) $session['user_id'] !== $userId) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'ok'      => false,
                'status'  => 403,
                'message' => 'Kamu tidak memiliki izin untuk mengakses sesi evaluasi milik pengguna lain.',
            ];
        }

        if ($session['status_publikasi'] !== 'dipublikasikan') {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'ok'      => false,
                'status'  => 403,
                'message' => 'Evaluasi ini belum atau tidak lagi dipublikasikan.',
            ];
        }

        if ((string) $session['status_sesi'] !== 'berlangsung') {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'ok'          => false,
                'status'      => 409,
                'alreadyDone' => true,
                'session_id'  => $sessionId,
                'message'     => 'Sesi evaluasi ini sudah dikumpulkan sebelumnya dan tidak dapat dikirim ulang.',
            ];
        }

        $evaluationId = (int) $session['evaluation_id'];
        $remainingSeconds = (int) $session['remaining_seconds'];
        $serverExpired = ($remainingSeconds <= 0);
        // Hormati timeout klien hanya bila waktu server juga telah habis atau tinggal <= 5 detik (toleransi latensi jaringan)
        $isTimedOut = $serverExpired || ($clientTimedOut && $remainingSeconds <= 5);

        // Ambil seluruh soal evaluasi
        $stmtQuestions = $pdo->prepare(
            'SELECT id, urutan, tipe_soal, kompetensi, bobot_skor
             FROM evaluation_questions
             WHERE evaluation_id = :eid
             ORDER BY urutan ASC, id ASC'
        );
        $stmtQuestions->execute([':eid' => $evaluationId]);
        $questions = $stmtQuestions->fetchAll();

        if (empty($questions)) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Daftar soal untuk evaluasi ini belum tersedia.',
            ];
        }

        $qIds = array_map(static fn(array $q): int => (int) $q['id'], $questions);
        $placeholders = implode(',', array_fill(0, count($qIds), '?'));

        // Ambil opsi jawaban + kunci (hanya di server untuk grading)
        $stmtOptions = $pdo->prepare(
            "SELECT id, question_id, kode_opsi, is_correct
             FROM evaluation_options
             WHERE question_id IN ({$placeholders})"
        );
        $stmtOptions->execute($qIds);

        $optsByQidId = [];
        $optsByQidCode = [];
        foreach ($stmtOptions->fetchAll() as $opt) {
            $qid = (int) $opt['question_id'];
            $oid = (int) $opt['id'];
            $kode = strtoupper((string) $opt['kode_opsi']);
            $optsByQidId[$qid][$oid] = $opt;
            $optsByQidCode[$qid][$kode] = $opt;
        }

        // Ambil jawaban sementara (autosave) bila ada
        $stmtSaved = $pdo->prepare(
            'SELECT question_id, selected_option_id, kode_opsi_dipilih, jawaban_uraian
             FROM evaluation_answers
             WHERE session_id = :sid'
        );
        $stmtSaved->execute([':sid' => $sessionId]);
        $savedByQid = [];
        foreach ($stmtSaved->fetchAll() as $sv) {
            $savedByQid[(int) $sv['question_id']] = $sv;
        }

        $totalPgCount = 0;
        $correctPgCount = 0;
        $totalPgBobot = 0.0;
        $earnedPgBobot = 0.0;
        $answeredCount = 0;

        $stmtUpsertAns = $pdo->prepare(
            'INSERT INTO evaluation_answers
                (session_id, question_id, selected_option_id, kode_opsi_dipilih, jawaban_uraian, is_correct, poin_diperoleh)
             VALUES
                (:sid, :qid, :oid, :kode, :uraian, :correct, :poin)
             ON DUPLICATE KEY UPDATE
                selected_option_id = :oid_u,
                kode_opsi_dipilih  = :kode_u,
                jawaban_uraian     = :uraian_u,
                is_correct         = :correct_u,
                poin_diperoleh     = :poin_u'
        );

        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $tipe = (string) $q['tipe_soal'];
            $bobot = max(0.0, (float) $q['bobot_skor']);
            $saved = $savedByQid[$qid] ?? null;

            if ($tipe === 'pilihan_ganda') {
                $totalPgCount++;
                $totalPgBobot += $bobot;

                $rawChoice = null;
                if (array_key_exists((string) $qid, $submittedPgAnswers)) {
                    $rawChoice = trim((string) $submittedPgAnswers[(string) $qid]);
                } elseif (array_key_exists($qid, $submittedPgAnswers)) {
                    $rawChoice = trim((string) $submittedPgAnswers[$qid]);
                }

                $selectedOpt = null;
                if ($rawChoice !== null && $rawChoice !== '') {
                    if (ctype_digit($rawChoice)) {
                        $oid = (int) $rawChoice;
                        if (isset($optsByQidId[$qid][$oid])) {
                            $selectedOpt = $optsByQidId[$qid][$oid];
                        } else {
                            if ($startedTx && $pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            return [
                                'ok'      => false,
                                'status'  => 422,
                                'message' => 'Pilihan jawaban untuk soal nomor ' . (int) $q['urutan'] . ' tidak valid.',
                            ];
                        }
                    } else {
                        $kodeUpper = strtoupper($rawChoice);
                        if (isset($optsByQidCode[$qid][$kodeUpper])) {
                            $selectedOpt = $optsByQidCode[$qid][$kodeUpper];
                        } else {
                            if ($startedTx && $pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            return [
                                'ok'      => false,
                                'status'  => 422,
                                'message' => 'Kode opsi jawaban untuk soal nomor ' . (int) $q['urutan'] . ' tidak dikenali.',
                            ];
                        }
                    }
                } elseif ($saved !== null && $saved['selected_option_id'] !== null) {
                    $savedOid = (int) $saved['selected_option_id'];
                    if (isset($optsByQidId[$qid][$savedOid])) {
                        $selectedOpt = $optsByQidId[$qid][$savedOid];
                    }
                }

                $selectedOptId = $selectedOpt !== null ? (int) $selectedOpt['id'] : null;
                $selectedKode = $selectedOpt !== null ? (string) $selectedOpt['kode_opsi'] : null;
                $isCorrect = ($selectedOpt !== null && (int) $selectedOpt['is_correct'] === 1) ? 1 : 0;
                $poin = $isCorrect === 1 ? $bobot : 0.0;

                if ($selectedOpt !== null) {
                    $answeredCount++;
                }
                if ($isCorrect === 1) {
                    $correctPgCount++;
                    $earnedPgBobot += $bobot;
                }

                $stmtUpsertAns->execute([
                    ':sid'       => $sessionId,
                    ':qid'       => $qid,
                    ':oid'       => $selectedOptId,
                    ':kode'      => $selectedKode,
                    ':uraian'    => null,
                    ':correct'   => $isCorrect,
                    ':poin'      => number_format($poin, 2, '.', ''),
                    ':oid_u'     => $selectedOptId,
                    ':kode_u'    => $selectedKode,
                    ':uraian_u'  => null,
                    ':correct_u' => $isCorrect,
                    ':poin_u'    => number_format($poin, 2, '.', ''),
                ]);
            } else {
                // Soal uraian: simpan teks siswa, is_correct NULL (menunggu penilaian guru)
                $uraianVal = null;
                if (array_key_exists((string) $qid, $submittedEssays)) {
                    $uraianVal = trim((string) $submittedEssays[(string) $qid]);
                } elseif (array_key_exists($qid, $submittedEssays)) {
                    $uraianVal = trim((string) $submittedEssays[$qid]);
                } elseif ($saved !== null && $saved['jawaban_uraian'] !== null) {
                    $uraianVal = trim((string) $saved['jawaban_uraian']);
                }

                if ($uraianVal !== null && mb_strlen($uraianVal) > 5000) {
                    $uraianVal = mb_substr($uraianVal, 0, 5000);
                }
                if ($uraianVal === '') {
                    $uraianVal = null;
                } else {
                    $answeredCount++;
                }

                $stmtUpsertAns->execute([
                    ':sid'       => $sessionId,
                    ':qid'       => $qid,
                    ':oid'       => null,
                    ':kode'      => null,
                    ':uraian'    => $uraianVal,
                    ':correct'   => null,
                    ':poin'      => '0.00',
                    ':oid_u'     => null,
                    ':kode_u'    => null,
                    ':uraian_u'  => $uraianVal,
                    ':correct_u' => null,
                    ':poin_u'    => '0.00',
                ]);
            }
        }

        if (!$isTimedOut && $answeredCount === 0) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Belum ada satu pun soal evaluasi yang dijawab. Jawab soal terlebih dahulu sebelum mengumpulkan.',
            ];
        }

        if ($totalPgBobot > 0.0) {
            $skorPg = round(($earnedPgBobot / $totalPgBobot) * 100, 2);
        } elseif ($totalPgCount > 0) {
            $skorPg = round(($correctPgCount / $totalPgCount) * 100, 2);
        } else {
            $skorPg = 0.0;
        }
        $skorPg = min(100.00, max(0.00, $skorPg));

        // Skor akhir awal mengikuti skor PG (skala 0-100) sampai guru memberi nilai uraian jika ada
        $skorAkhir = $skorPg;
        $kkm = (int) $session['kkm'];
        $gradeMeta = sibaca_evaluate_grade_meta($skorAkhir, $kkm);

        $targetStatus = $isTimedOut ? 'waktu_habis' : 'selesai';
        $stmtUpdSession = $pdo->prepare(
            "UPDATE evaluation_sessions
             SET status_sesi = :st,
                 submitted_at = IF(:is_expired = 1, LEAST(NOW(), expires_at), NOW()),
                 timed_out = :to_flag,
                 jumlah_benar_pg = :benar_pg,
                 total_soal_pg = :total_pg,
                 skor_pg = :skor_pg,
                 skor_akhir = :skor_akhir,
                 kategori_nilai = :kat,
                 predikat = :pred,
                 status_tuntas = :tuntas
             WHERE id = :sid AND user_id = :uid"
        );
        $stmtUpdSession->execute([
            ':st'         => $targetStatus,
            ':is_expired' => $serverExpired ? 1 : 0,
            ':to_flag'    => $isTimedOut ? 1 : 0,
            ':benar_pg'   => $correctPgCount,
            ':total_pg'   => $totalPgCount,
            ':skor_pg'    => number_format($skorPg, 2, '.', ''),
            ':skor_akhir' => number_format($skorAkhir, 2, '.', ''),
            ':kat'        => $gradeMeta['kategori'],
            ':pred'       => $gradeMeta['predikat'],
            ':tuntas'     => $gradeMeta['status_tuntas'],
            ':sid'        => $sessionId,
            ':uid'        => $userId,
        ]);

        // Berikan XP idempoten 1x per (user_id, 'evaluasi', evaluation_id) hanya bila ada soal yang dijawab
        $xpAwarded = 0;
        if ($answeredCount > 0) {
            $given = sibaca_award_xp(
                $pdo,
                $userId,
                'evaluasi',
                $evaluationId,
                50,
                'Menyelesaikan Evaluasi: ' . (string) $session['judul_evaluasi']
            );
            if ($given) {
                $xpAwarded = 50;
            }
        }

        if ($startedTx) {
            $pdo->commit();
            sibaca_sync_session_xp($pdo, $userId);
        }

        return [
            'ok'              => true,
            'session_id'      => $sessionId,
            'evaluation_id'   => $evaluationId,
            'status_sesi'     => $targetStatus,
            'timed_out'       => $isTimedOut,
            'jumlah_benar_pg' => $correctPgCount,
            'total_soal_pg'   => $totalPgCount,
            'skor_pg'         => $skorPg,
            'skor_akhir'      => $skorAkhir,
            'skor_bulat'      => (int) round($skorAkhir),
            'kategori_nilai'  => $gradeMeta['kategori'],
            'predikat'        => $gradeMeta['predikat'],
            'status_tuntas'   => $gradeMeta['status_tuntas'] === 1,
            'xp_awarded'      => $xpAwarded,
        ];
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Ambil daftar soal evaluasi & opsi jawaban (TANPA is_correct dan TANPA rubrik_uraian)
 * untuk sesi yang sedang berlangsung, beserta jawaban tersimpan sementara milik user.
 *
 * @return array{questions: array<int, array<string, mixed>>, saved_answers: array<int, array<string, mixed>>}
 */
function sibaca_get_active_evaluation_questions(PDO $pdo, int $evaluationId, int $sessionId): array
{
    $stmtQ = $pdo->prepare(
        'SELECT id, urutan, tipe_soal, kompetensi, pertanyaan, bobot_skor
         FROM evaluation_questions
         WHERE evaluation_id = :eid
         ORDER BY urutan ASC, id ASC'
    );
    $stmtQ->execute([':eid' => $evaluationId]);
    $qRows = $stmtQ->fetchAll();

    $optionsByQid = [];
    if (!empty($qRows)) {
        $qIds = array_map(static fn(array $r): int => (int) $r['id'], $qRows);
        $placeholders = implode(',', array_fill(0, count($qIds), '?'));
        // PENTING: Kolom is_correct DILARANG diambil selama evaluasi berlangsung
        $stmtOpts = $pdo->prepare(
            "SELECT id, question_id, kode_opsi, teks_opsi
             FROM evaluation_options
             WHERE question_id IN ({$placeholders})
             ORDER BY question_id ASC, FIELD(kode_opsi, 'A', 'B', 'C', 'D')"
        );
        $stmtOpts->execute($qIds);
        foreach ($stmtOpts->fetchAll() as $opt) {
            $optionsByQid[(int) $opt['question_id']][] = [
                'id'        => (int) $opt['id'],
                'kode_opsi' => (string) $opt['kode_opsi'],
                'teks_opsi' => (string) $opt['teks_opsi'],
            ];
        }
    }

    $savedAnswers = [];
    if ($sessionId > 0) {
        $stmtSaved = $pdo->prepare(
            'SELECT question_id, selected_option_id, kode_opsi_dipilih, jawaban_uraian
             FROM evaluation_answers
             WHERE session_id = :sid'
        );
        $stmtSaved->execute([':sid' => $sessionId]);
        foreach ($stmtSaved->fetchAll() as $sv) {
            $savedAnswers[(int) $sv['question_id']] = [
                'selected_option_id' => $sv['selected_option_id'] !== null ? (int) $sv['selected_option_id'] : null,
                'kode_opsi_dipilih'  => $sv['kode_opsi_dipilih'],
                'jawaban_uraian'     => $sv['jawaban_uraian'],
            ];
        }
    }

    $questions = [];
    foreach ($qRows as $q) {
        $qid = (int) $q['id'];
        $questions[] = [
            'id'              => $qid,
            'urutan'          => (int) $q['urutan'],
            'tipe_soal'       => (string) $q['tipe_soal'],
            'kompetensi'      => (string) $q['kompetensi'],
            'kompetensi_label'=> sibaca_competency_label((string) $q['kompetensi']),
            'pertanyaan'      => (string) $q['pertanyaan'],
            'bobot_skor'      => (float) $q['bobot_skor'],
            'options'         => $optionsByQid[$qid] ?? [],
        ];
    }

    return [
        'questions'     => $questions,
        'saved_answers' => $savedAnswers,
    ];
}

/**
 * Ambil detail lengkap hasil sesi evaluasi yang SUDAH selesai ('selesai' / 'waktu_habis').
 * Mengembalikan null bila tidak ditemukan, atau melempar/menandai status akses bila masih berlangsung.
 *
 * @return array<string, mixed>|null
 */
function sibaca_get_completed_evaluation_result(PDO $pdo, int $sessionId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT es.*, e.kode_evaluasi, e.material_id, e.judul_evaluasi, e.tipe_evaluasi,
                e.judul_bacaan, e.durasi_menit, e.kkm, e.status_publikasi,
                u.username AS student_username, u.nama_lengkap AS student_nama
         FROM evaluation_sessions es
         INNER JOIN evaluations e ON e.id = es.evaluation_id
         INNER JOIN users u ON u.id = es.user_id
         WHERE es.id = :sid
         LIMIT 1"
    );
    $stmt->execute([':sid' => $sessionId]);
    $session = $stmt->fetch();

    if ($session === false) {
        return null;
    }

    // Jika sesi masih berlangsung, jangan bocorkan rincian skor/kunci
    if (!in_array((string) $session['status_sesi'], ['selesai', 'waktu_habis'], true)) {
        return [
            'session'    => $session,
            'incomplete' => true,
        ];
    }

    $evaluationId = (int) $session['evaluation_id'];
    $userId = (int) $session['user_id'];

    $kelasNama = 'Kelas SIBACA';
    $stmtKelas = $pdo->prepare(
        "SELECT c.nama_kelas
         FROM class_enrollments ce
         INNER JOIN classes c ON c.id = ce.class_id AND c.is_active = 1
         WHERE ce.user_id = :uid AND ce.peran_kelas = 'siswa'
         ORDER BY ce.is_primary DESC, ce.id ASC
         LIMIT 1"
    );
    $stmtKelas->execute([':uid' => $userId]);
    $kVal = $stmtKelas->fetchColumn();
    if ($kVal !== false) {
        $kelasNama = (string) $kVal;
    }

    $stmtQ = $pdo->prepare(
        'SELECT id, urutan, tipe_soal, kompetensi, pertanyaan, bobot_skor, rubrik_uraian
         FROM evaluation_questions
         WHERE evaluation_id = :eid
         ORDER BY urutan ASC, id ASC'
    );
    $stmtQ->execute([':eid' => $evaluationId]);
    $qRows = $stmtQ->fetchAll();

    $optionsByQid = [];
    if (!empty($qRows)) {
        $qIds = array_map(static fn(array $r): int => (int) $r['id'], $qRows);
        $placeholders = implode(',', array_fill(0, count($qIds), '?'));
        $stmtOpts = $pdo->prepare(
            "SELECT id, question_id, kode_opsi, teks_opsi, is_correct
             FROM evaluation_options
             WHERE question_id IN ({$placeholders})
             ORDER BY question_id ASC, FIELD(kode_opsi, 'A', 'B', 'C', 'D')"
        );
        $stmtOpts->execute($qIds);
        foreach ($stmtOpts->fetchAll() as $opt) {
            $optionsByQid[(int) $opt['question_id']][] = [
                'id'         => (int) $opt['id'],
                'kode_opsi'  => (string) $opt['kode_opsi'],
                'teks_opsi'  => (string) $opt['teks_opsi'],
                'is_correct' => (int) $opt['is_correct'] === 1,
            ];
        }
    }

    $stmtAns = $pdo->prepare(
        'SELECT question_id, selected_option_id, kode_opsi_dipilih, jawaban_uraian, is_correct, poin_diperoleh
         FROM evaluation_answers
         WHERE session_id = :sid'
    );
    $stmtAns->execute([':sid' => $sessionId]);
    $ansByQid = [];
    foreach ($stmtAns->fetchAll() as $a) {
        $ansByQid[(int) $a['question_id']] = $a;
    }

    // Hitung breakdown kompetensi
    $compBuckets = [
        'gagasan_pokok' => ['earned' => 0.0, 'total' => 0.0, 'correct' => 0, 'count' => 0],
        'fakta_data'    => ['earned' => 0.0, 'total' => 0.0, 'correct' => 0, 'count' => 0],
        'sebab_akibat'  => ['earned' => 0.0, 'total' => 0.0, 'correct' => 0, 'count' => 0],
    ];

    $uraianItems = [];
    $reviewItems = [];

    foreach ($qRows as $q) {
        $qid = (int) $q['id'];
        $tipe = (string) $q['tipe_soal'];
        $komp = (string) $q['kompetensi'];
        $bobot = max(0.0, (float) $q['bobot_skor']);
        $ans = $ansByQid[$qid] ?? null;

        if ($tipe === 'pilihan_ganda' && isset($compBuckets[$komp])) {
            $compBuckets[$komp]['count']++;
            $compBuckets[$komp]['total'] += $bobot;
            if ($ans !== null && (int) $ans['is_correct'] === 1) {
                $compBuckets[$komp]['correct']++;
                $compBuckets[$komp]['earned'] += $bobot;
            }
        }

        if ($tipe === 'uraian') {
            $uraianItems[] = [
                'question_id'    => $qid,
                'urutan'         => (int) $q['urutan'],
                'pertanyaan'     => (string) $q['pertanyaan'],
                'jawaban_uraian' => $ans !== null ? (string) ($ans['jawaban_uraian'] ?? '') : '',
                'rubrik_uraian'  => (string) ($q['rubrik_uraian'] ?? ''),
                'bobot_skor'     => $bobot,
            ];
        }

        $opts = $optionsByQid[$qid] ?? [];
        $correctOpt = null;
        foreach ($opts as $op) {
            if ($op['is_correct']) {
                $correctOpt = $op;
                break;
            }
        }

        $reviewItems[] = [
            'question_id'        => $qid,
            'urutan'             => (int) $q['urutan'],
            'tipe_soal'          => $tipe,
            'kompetensi'         => $komp,
            'kompetensi_label'   => sibaca_competency_label($komp),
            'pertanyaan'         => (string) $q['pertanyaan'],
            'bobot_skor'         => $bobot,
            'rubrik_uraian'      => $tipe === 'uraian' ? (string) ($q['rubrik_uraian'] ?? '') : null,
            'options'            => $opts,
            'correct_option'     => $correctOpt,
            'selected_option_id' => $ans !== null && $ans['selected_option_id'] !== null ? (int) $ans['selected_option_id'] : null,
            'kode_opsi_dipilih'  => $ans !== null ? $ans['kode_opsi_dipilih'] : null,
            'jawaban_uraian'     => $ans !== null ? $ans['jawaban_uraian'] : null,
            'is_correct'         => ($ans !== null && $ans['is_correct'] !== null) ? ((int) $ans['is_correct'] === 1) : null,
            'poin_diperoleh'     => $ans !== null ? (float) $ans['poin_diperoleh'] : 0.0,
        ];
    }

    $competencyBars = [];
    foreach ($compBuckets as $key => $bk) {
        if ($bk['total'] > 0.0) {
            $pct = (int) round(($bk['earned'] / $bk['total']) * 100);
        } elseif ($bk['count'] > 0) {
            $pct = (int) round(($bk['correct'] / $bk['count']) * 100);
        } else {
            $pct = 0;
        }
        $competencyBars[$key] = [
            'pct'     => min(100, max(0, $pct)),
            'correct' => $bk['correct'],
            'count'   => $bk['count'],
        ];
    }

    $totalPg = (int) $session['total_soal_pg'];
    $benarPg = (int) $session['jumlah_benar_pg'];
    $salahPg = max(0, $totalPg - $benarPg);
    $skorAkhir = (float) $session['skor_akhir'];
    $skorBulat = (int) round($skorAkhir);
    $kkm = (int) $session['kkm'];
    $tuntas = ((int) $session['status_tuntas'] === 1);

    $autoFeedback = '';
    if (!empty($session['umpan_balik_guru'])) {
        $autoFeedback = (string) $session['umpan_balik_guru'];
    } elseif ($skorBulat >= 85) {
        $autoFeedback = 'Luar biasa! Kamu mampu menemukan gagasan pokok, data angka, dan hubungan sebab-akibat dengan sangat akurat.';
    } elseif ($skorBulat >= $kkm) {
        $autoFeedback = 'Bagus! Sebagian besar pemahaman teksmu sudah tepat dan memenuhi ketuntasan (KKM ' . $kkm . '). Periksa kembali rincian jawaban sebelum melanjutkan ke refleksi.';
    } else {
        $autoFeedback = 'Tetap semangat! Coba baca ulang materi dan teks bacaan dengan langkah SQ3R (Survey, Question, Read, Recite, Review), lalu kerjakan evaluasi kembali.';
    }

    return [
        'incomplete'       => false,
        'session'          => $session,
        'student_kelas'    => $kelasNama,
        'benar_pg'         => $benarPg,
        'salah_pg'         => $salahPg,
        'total_pg'         => $totalPg,
        'skor_pg'          => (float) $session['skor_pg'],
        'skor_uraian'      => $session['skor_uraian'] !== null ? (float) $session['skor_uraian'] : null,
        'skor_akhir'       => $skorAkhir,
        'skor_bulat'       => $skorBulat,
        'status_tuntas'    => $tuntas,
        'competency_bars'  => $competencyBars,
        'uraian_items'     => $uraianItems,
        'review_items'     => $reviewItems,
        'feedback_text'    => $autoFeedback,
    ];
}
