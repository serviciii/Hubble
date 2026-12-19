<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userLogin = wajibLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

$aksi    = $_POST['aksi'] ?? '';
$idRapat = (int) ($_POST['id_rapat'] ?? 0);

// A. MODERATOR MENGOREKSI / OVERWRITE PRESENSI PESERTA (MULAI JAM RAPAT S.D. 1 JAM SETELAH SELESAI)
if ($aksi === 'koreksi') {
    $idPeserta  = (int) ($_POST['id_peserta'] ?? 0);
    $status     = $_POST['status'] ?? '';
    $keterangan = trim($_POST['alasan_izin'] ?? '');

    $stmtRapat = $pdo->prepare("SELECT * FROM rapat WHERE id_rapat = ? AND dibuat_oleh = ? AND status != 'dibatalkan' LIMIT 1");
    $stmtRapat->execute([$idRapat, $userLogin['id_user']]);
    $rapat = $stmtRapat->fetch();

    if (!$rapat || !in_array($status, ['hadir', 'izin', 'sakit'], true)) {
        redirect('dashboard.php');
    }

    $now              = time();
    $waktuMulaiTs     = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_mulai']);
    $waktuSelesaiTs   = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_selesai']);
    $batasOverwriteTs = $waktuSelesaiTs + 3600; // 1 jam setelah rapat selesai

    if ($now < $waktuMulaiTs) {
        setFlash('error', 'Koreksi (overwrite) baru dapat dilakukan saat rapat sudah dimulai.');
        redirect('moderator/presensi.php?id=' . $idRapat);
    }

    if ($now > $batasOverwriteTs) {
        setFlash('error', 'Waktu koreksi 1 jam setelah rapat telah berakhir. Data presensi sudah dikunci permanen.');
        redirect('moderator/presensi.php?id=' . $idRapat);
    }

    $stmtPeserta = $pdo->prepare("SELECT id_peserta FROM peserta_rapat WHERE id_rapat = ? AND id_peserta = ? AND id_user != ? LIMIT 1");
    $stmtPeserta->execute([$idRapat, $idPeserta, $rapat['dibuat_oleh']]);

    if ($stmtPeserta->fetch()) {
        $stmtLama = $pdo->prepare('SELECT * FROM presensi WHERE id_peserta = ? LIMIT 1');
        $stmtLama->execute([$idPeserta]);
        $lama     = $stmtLama->fetch();
        $sekarang = date('Y-m-d H:i:s');

        if ($status === 'hadir') {
            $ketepatan = ($lama && !empty($lama['status_ketepatan'])) ? $lama['status_ketepatan'] : 'tepat_waktu';

            if ($lama) {
                $stmtUpd = $pdo->prepare("
                    UPDATE presensi SET
                        status = 'hadir', alasan_izin = NULL, attended_at = ?,
                        status_ketepatan = ?, overridden_at = ?, overridden_by_user_id = ?
                    WHERE id_peserta = ?
                ");
                $stmtUpd->execute([$sekarang, $ketepatan, $sekarang, $userLogin['id_user'], $idPeserta]);
            } else {
                $stmtIns = $pdo->prepare("
                    INSERT INTO presensi (id_peserta, status, alasan_izin, attended_at, status_ketepatan, overridden_at, overridden_by_user_id)
                    VALUES (?, 'hadir', NULL, ?, ?, ?, ?)
                ");
                $stmtIns->execute([$idPeserta, $sekarang, $ketepatan, $sekarang, $userLogin['id_user']]);
            }
        } else {
            // Status 'izin' atau 'sakit' — perbarui waktu presensi ke waktu koreksi saat ini
            if ($keterangan !== '') {
                $alasanFinal = $keterangan;
            } elseif ($lama && !empty($lama['alasan_izin'])) {
                $alasanFinal = $lama['alasan_izin'];
            } else {
                $alasanFinal = 'Dikoreksi oleh Moderator';
            }

            if ($lama) {
                $stmtUpd = $pdo->prepare("
                    UPDATE presensi SET
                        status = ?, alasan_izin = ?, attended_at = ?,
                        status_ketepatan = NULL, overridden_at = ?, overridden_by_user_id = ?
                    WHERE id_peserta = ?
                ");
                $stmtUpd->execute([$status, $alasanFinal, $sekarang, $sekarang, $userLogin['id_user'], $idPeserta]);
            } else {
                $stmtIns = $pdo->prepare("
                    INSERT INTO presensi (id_peserta, status, alasan_izin, attended_at, status_ketepatan, overridden_at, overridden_by_user_id)
                    VALUES (?, ?, ?, ?, NULL, ?, ?)
                ");
                $stmtIns->execute([$idPeserta, $status, $alasanFinal, $sekarang, $sekarang, $userLogin['id_user']]);
            }
        }

        setFlash('sukses', 'Status presensi peserta berhasil diperbarui.');
    }

    redirect('moderator/presensi.php?id=' . $idRapat);
}

// B. PESERTA MENGISI PRESENSI SENDIRI (HADIR / IZIN / SAKIT)
if ($aksi === 'simpan_peserta') {
    $status     = $_POST['status'] ?? '';
    $alasanIzin = trim($_POST['alasan_izin'] ?? '');
    $kodeInput  = trim($_POST['kode_presensi'] ?? '');

    $stmt = $pdo->prepare("
        SELECT r.*, pr.id_peserta
        FROM peserta_rapat pr
        JOIN rapat r ON r.id_rapat = pr.id_rapat
        WHERE pr.id_user = ? AND pr.id_rapat = ? AND r.status != 'dibatalkan'
        LIMIT 1
    ");
    $stmt->execute([$userLogin['id_user'], $idRapat]);
    $rapat = $stmt->fetch();

    if (!$rapat) {
        redirect('dashboard.php');
    }

    if ((int) $rapat['dibuat_oleh'] === (int) $userLogin['id_user']) {
        redirect('moderator/presensi.php?id=' . $idRapat);
    }

    // Jika rapat lama belum punya kode_presensi, buatkan otomatis 4 digit
    if ($rapat['kode_presensi'] === null || $rapat['kode_presensi'] === '') {
        $kodeAuto = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE rapat SET kode_presensi = ? WHERE id_rapat = ?')->execute([$kodeAuto, $idRapat]);
        $rapat['kode_presensi'] = $kodeAuto;
    }

    // Kunci: jika peserta sudah pernah mengisi (Hadir / Izin / Sakit), tidak boleh mengubah sendiri
    $stmtCek = $pdo->prepare('SELECT id_presensi FROM presensi WHERE id_peserta = ? LIMIT 1');
    $stmtCek->execute([$rapat['id_peserta']]);
    if ($stmtCek->fetch()) {
        setFlash('error', 'Status presensi kamu sudah tercatat dan terkunci. Hubungi moderator jika ada perubahan.');
        redirect('peserta/presensi.php?id=' . $idRapat);
    }

    if (!in_array($status, ['hadir', 'izin', 'sakit'], true)) {
        setFlash('error', 'Pilihan status presensi tidak valid.');
        redirect('peserta/presensi.php?id=' . $idRapat);
    }

    $now            = time();
    $waktuMulaiTs   = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_mulai']);
    $waktuSelesaiTs = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_selesai']);
    $sekarang       = date('Y-m-d H:i:s');

    // Setelah jam rapat selesai, peserta tidak dapat mengisi presensi lagi
    if ($now > $waktuSelesaiTs) {
        setFlash('error', 'Waktu presensi untuk rapat ini sudah selesai.');
        redirect('peserta/presensi.php?id=' . $idRapat);
    }

    if ($status === 'hadir') {
        // Konfirmasi Hadir hanya berlaku saat jam rapat berlangsung
        if ($now < $waktuMulaiTs) {
            setFlash('error', 'Konfirmasi Hadir baru dibuka saat jam rapat dimulai (' . substr($rapat['waktu_mulai'], 0, 5) . ').');
            redirect('peserta/presensi.php?id=' . $idRapat);
        }

        // Validasi kode 4 digit dari moderator
        if ($kodeInput === '' || $kodeInput !== (string) $rapat['kode_presensi']) {
            setFlash('error', 'Kode presensi 4 digit salah. Silakan periksa kembali kode dari moderator dan coba lagi.');
            setFlash('open_modal_hadir', '1');
            redirect('peserta/presensi.php?id=' . $idRapat);
        }

        $batasTepatWaktu = $waktuMulaiTs + (15 * 60);
        $ketepatan       = $now > $batasTepatWaktu ? 'terlambat' : 'tepat_waktu';

        $stmtIns = $pdo->prepare("
            INSERT INTO presensi (id_peserta, status, alasan_izin, attended_at, status_ketepatan)
            VALUES (?, 'hadir', NULL, ?, ?)
        ");
        $stmtIns->execute([$rapat['id_peserta'], $sekarang, $ketepatan]);
    } else {
        // Izin atau Sakit: hanya bisa diajukan sebelum rapat dimulai
        if ($now >= $waktuMulaiTs) {
            setFlash('error', 'Pengajuan Izin dan Sakit hanya dapat dilakukan sebelum rapat dimulai.');
            redirect('peserta/presensi.php?id=' . $idRapat);
        }

        if ($alasanIzin === '') {
            $pesanError = $status === 'sakit'
                ? 'Keterangan sakit wajib diisi.'
                : 'Alasan izin wajib diisi.';
            setFlash('error', $pesanError);
            redirect('peserta/presensi.php?id=' . $idRapat);
        }

        // Simpan waktu pengajuan Izin / Sakit di attended_at
        $stmtIns = $pdo->prepare("
            INSERT INTO presensi (id_peserta, status, alasan_izin, attended_at, status_ketepatan)
            VALUES (?, ?, ?, ?, NULL)
        ");
        $stmtIns->execute([$rapat['id_peserta'], $status, $alasanIzin, $sekarang]);
    }

    redirect('peserta/presensi.php?id=' . $idRapat);
}

redirect('dashboard.php');