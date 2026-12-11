<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userLogin = wajibLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

$aksi    = trim($_POST['aksi'] ?? '');
$idRapat = isset($_POST['id_rapat']) ? (int) $_POST['id_rapat'] : 0;

if ($idRapat <= 0) {
    redirect('dashboard.php');
}

// Ambil data rapat aktif
$stmtRapat = $pdo->prepare("SELECT * FROM rapat WHERE id_rapat = ? AND status != 'dibatalkan' LIMIT 1");
$stmtRapat->execute([$idRapat]);
$rapat = $stmtRapat->fetch();

if (!$rapat) {
    redirect('dashboard.php');
}

$isModerator = ((int) $rapat['dibuat_oleh'] === (int) $userLogin['id_user']);

// Cek peran user pada tabel peserta_rapat
$stmtPesertaSaya = $pdo->prepare("SELECT * FROM peserta_rapat WHERE id_rapat = ? AND id_user = ? LIMIT 1");
$stmtPesertaSaya->execute([$idRapat, $userLogin['id_user']]);
$pesertaSaya = $stmtPesertaSaya->fetch() ?: null;

$isNotulis = ($pesertaSaya && $pesertaSaya['role'] === 'Notulis');

// Pastikan hanya Moderator atau Notulis yang berhak memproses notulensi
if (!$isModerator && !$isNotulis) {
    redirect('dashboard.php');
}

// Cek apakah record notulen sudah ada
$stmtNotulen = $pdo->prepare("SELECT * FROM notulen WHERE id_rapat = ? LIMIT 1");
$stmtNotulen->execute([$idRapat]);
$notulen = $stmtNotulen->fetch() ?: null;

// ==================================================
// AKSI KHUSUS MODERATOR
// ==================================================
if ($isModerator) {
    // 1. Moderator merangkap sebagai notulis saat belum ada peserta
    if ($aksi === 'tunjuk_sendiri') {
        $pdo->prepare("
            UPDATE peserta_rapat
            SET role = CASE WHEN id_user = ? THEN 'Moderator' ELSE 'Anggota' END
            WHERE id_rapat = ? AND role = 'Notulis'
        ")->execute([$rapat['dibuat_oleh'], $idRapat]);

        if ($pesertaSaya) {
            $pdo->prepare("UPDATE peserta_rapat SET role = 'Notulis' WHERE id_peserta = ?")
                ->execute([$pesertaSaya['id_peserta']]);
        } else {
            $pdo->prepare("INSERT INTO peserta_rapat (id_rapat, id_user, role) VALUES (?, ?, 'Notulis')")
                ->execute([$idRapat, $userLogin['id_user']]);
        }

        setFlash('sukses_tunjuk_nama', $userLogin['nama']);
        redirect('moderator/notulensi.php?id=' . $idRapat);
    }

    // 2. Moderator menunjuk / mengganti notulis ke salah satu peserta
    if ($aksi === 'tunjuk') {
        $idPeserta = isset($_POST['id_peserta']) ? (int) $_POST['id_peserta'] : 0;

        $stmtTarget = $pdo->prepare("
            SELECT pr.id_peserta, pr.role, u.nama
            FROM peserta_rapat pr
            JOIN users u ON u.id_user = pr.id_user
            WHERE pr.id_peserta = ? AND pr.id_rapat = ?
            LIMIT 1
        ");
        $stmtTarget->execute([$idPeserta, $idRapat]);
        $target = $stmtTarget->fetch();

        if (!$target) {
            redirect('moderator/notulensi.php?id=' . $idRapat);
        }

        if ($target['role'] === 'Notulis') {
            setFlash('error_sama', '1');
            redirect('moderator/notulensi.php?id=' . $idRapat);
        }

        $pdo->prepare("
            UPDATE peserta_rapat
            SET role = CASE WHEN id_user = ? THEN 'Moderator' ELSE 'Anggota' END
            WHERE id_rapat = ? AND role = 'Notulis'
        ")->execute([$rapat['dibuat_oleh'], $idRapat]);

        $pdo->prepare("UPDATE peserta_rapat SET role = 'Notulis' WHERE id_peserta = ?")
            ->execute([$target['id_peserta']]);

        unset($_SESSION['revisi_saved'][$idRapat]);
        setFlash('sukses_tunjuk_nama', $target['nama']);
        redirect('moderator/notulensi.php?id=' . $idRapat);
    }

    // 3. Moderator menyimpan draf saat merangkap sebagai notulis
    if ($aksi === 'simpan_draft' && $isNotulis) {
        $isiNotulen = trim($_POST['isi_notulen'] ?? '');

        if ($notulen) {
            $pdo->prepare("UPDATE notulen SET isi_notulen = ?, status = 'draft' WHERE id_rapat = ?")
                ->execute([$isiNotulen, $idRapat]);
        } else {
            $pdo->prepare("INSERT INTO notulen (id_rapat, isi_notulen, status) VALUES (?, ?, 'draft')")
                ->execute([$idRapat, $isiNotulen]);
        }

        setFlash('sukses_draft', 'Draft notulensi berhasil disimpan.');
        redirect('moderator/notulensi.php?id=' . $idRapat);
    }

    // 4. Moderator memfinalisasi / mempublikasikan notulensi
    if ($aksi === 'publikasi') {
        if (isset($_POST['isi_notulen'])) {
            $isiNotulen = trim($_POST['isi_notulen']);
            if ($notulen) {
                $pdo->prepare("UPDATE notulen SET isi_notulen = ?, status = 'finalized' WHERE id_rapat = ?")
                    ->execute([$isiNotulen, $idRapat]);
            } else {
                $pdo->prepare("INSERT INTO notulen (id_rapat, isi_notulen, status) VALUES (?, ?, 'finalized')")
                    ->execute([$idRapat, $isiNotulen]);
            }
        } else {
            if ($notulen) {
                $pdo->prepare("UPDATE notulen SET status = 'finalized' WHERE id_rapat = ?")
                    ->execute([$idRapat]);
            } else {
                $pdo->prepare("INSERT INTO notulen (id_rapat, isi_notulen, status) VALUES (?, '', 'finalized')")
                    ->execute([$idRapat]);
            }
        }

        unset($_SESSION['revisi_saved'][$idRapat]);
        redirect('moderator/notulensi.php?id=' . $idRapat);
    }

    // 5. Moderator meminta revisi kepada peserta notulis
    if ($aksi === 'revisi') {
        $reviewNote = trim($_POST['review_note'] ?? '');

        if ($notulen) {
            $pdo->prepare("UPDATE notulen SET status = 'revision_requested', review_note = ? WHERE id_rapat = ?")
                ->execute([$reviewNote, $idRapat]);
        } else {
            $pdo->prepare("INSERT INTO notulen (id_rapat, isi_notulen, status, review_note) VALUES (?, '', 'revision_requested', ?)")
                ->execute([$idRapat, $reviewNote]);
        }

        unset($_SESSION['revisi_saved'][$idRapat]);
        redirect('moderator/notulensi.php?id=' . $idRapat);
    }

    redirect('moderator/notulensi.php?id=' . $idRapat);
}

// ==================================================
// AKSI PESERTA NOTULIS (notulis/notulensi.php)
// ==================================================
if ($isNotulis) {
    // 1. Simpan draf notulensi (bisa diedit berkali-kali sebelum diajukan)
    if ($aksi === 'simpan_draf' || $aksi === 'simpan_draft' || $aksi === 'draft') {
        $isiNotulen = trim($_POST['isi_notulen'] ?? '');

        if ($isiNotulen === '') {
            setFlash('error', 'Isi draf notulensi tidak boleh kosong.');
            redirect('notulis/notulensi.php?id=' . $idRapat);
        }

        // Pertahankan status revision_requested jika sedang revisi agar catatan moderator tetap tampil
        $statusBaru = ($notulen && $notulen['status'] === 'revision_requested') ? 'revision_requested' : 'draft';

        if ($notulen) {
            $pdo->prepare("UPDATE notulen SET isi_notulen = ?, status = ? WHERE id_rapat = ?")
                ->execute([$isiNotulen, $statusBaru, $idRapat]);
        } else {
            $pdo->prepare("INSERT INTO notulen (id_rapat, id_penulis_peserta, isi_notulen, status) VALUES (?, ?, ?, 'draft')")
                ->execute([$idRapat, $pesertaSaya['id_peserta'], $isiNotulen]);
        }

        if ($statusBaru === 'revision_requested') {
            $_SESSION['revisi_saved'][$idRapat] = md5($isiNotulen . '|' . ($notulen['review_note'] ?? ''));
        }

        setFlash('sukses', 'Draf notulensi berhasil disimpan. Kamu masih bisa mengeditnya atau langsung mengajukan ke moderator.');
        redirect('notulis/notulensi.php?id=' . $idRapat);
    }

    // 2. Ajukan draf notulensi ke moderator (hanya boleh jika draf sudah disimpan & tidak ada editan belum tersimpan)
    if ($aksi === 'ajukan' || $aksi === 'submit') {
        $isiInput     = trim($_POST['isi_notulen'] ?? '');
        $isiTersimpan = trim($notulen['isi_notulen'] ?? '');

        if (!$notulen || $isiTersimpan === '') {
            setFlash('error', 'Draf notulensi belum disimpan. Silakan tulis dan klik "Simpan Draf" terlebih dahulu sebelum mengajukan ke moderator.');
            redirect('notulis/notulensi.php?id=' . $idRapat);
        }

        if ($isiInput !== $isiTersimpan) {
            setFlash('error', 'Ada perubahan pada draf yang belum disimpan. Silakan klik "Simpan Draf" terlebih dahulu sebelum mengajukan ke moderator.');
            redirect('notulis/notulensi.php?id=' . $idRapat);
        }

        if ($notulen['status'] === 'revision_requested') {
            $hashRevisi = md5($isiTersimpan . '|' . ($notulen['review_note'] ?? ''));
            if (($_SESSION['revisi_saved'][$idRapat] ?? '') !== $hashRevisi) {
                setFlash('error', 'Simpan draf hasil revisi terlebih dahulu sebelum mengajukan ulang ke moderator.');
                redirect('notulis/notulensi.php?id=' . $idRapat);
            }
        }

        $pdo->prepare("UPDATE notulen SET status = 'submitted', review_note = NULL WHERE id_rapat = ?")
            ->execute([$idRapat]);

        unset($_SESSION['revisi_saved'][$idRapat]);
        setFlash('sukses', 'Notulensi berhasil diajukan ke moderator.');
        redirect('notulis/notulensi.php?id=' . $idRapat);
    }

    // 3. Tarik kembali pengajuan notulensi ke draf untuk diedit lagi
    if ($aksi === 'tarik') {
        if ($notulen && $notulen['status'] === 'submitted') {
            $pdo->prepare("UPDATE notulen SET status = 'draft' WHERE id_rapat = ?")
                ->execute([$idRapat]);
            setFlash('sukses', 'Pengajuan draf berhasil ditarik. Silakan ubah dan simpan draf kembali.');
        }

        redirect('notulis/notulensi.php?id=' . $idRapat);
    }

    redirect('notulis/notulensi.php?id=' . $idRapat);
}