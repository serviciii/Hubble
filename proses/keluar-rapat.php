<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userLogin = wajibLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

$idRapat = (int) ($_POST['id_rapat'] ?? 0);

if ($idRapat <= 0) {
    redirect('dashboard.php');
}

// Cek keanggotaan user di rapat tersebut
$stmt = $pdo->prepare("
    SELECT pr.id_peserta, pr.role, r.dibuat_oleh
    FROM peserta_rapat pr
    JOIN rapat r ON r.id_rapat = pr.id_rapat
    WHERE pr.id_user = ? AND pr.id_rapat = ? AND r.status != 'dibatalkan'
    LIMIT 1
");
$stmt->execute([$userLogin['id_user'], $idRapat]);
$keanggotaan = $stmt->fetch();

if (!$keanggotaan) {
    redirect('dashboard.php');
}

// Moderator pembuat rapat tidak boleh keluar (harus lewat menu Batalkan Rapat)
if ($keanggotaan['role'] === 'Moderator' || (int) $keanggotaan['dibuat_oleh'] === (int) $userLogin['id_user']) {
    setFlash('error', 'Moderator tidak dapat keluar dari rapat yang dibuat sendiri.');
    redirect('moderator/detail-rapat.php?id=' . $idRapat);
}

// Hapus peserta dari rapat (data presensi otomatis terhapus karena ON DELETE CASCADE)
$stmtHapus = $pdo->prepare('DELETE FROM peserta_rapat WHERE id_peserta = ?');
$stmtHapus->execute([$keanggotaan['id_peserta']]);

setFlash('sukses', 'Kamu berhasil keluar dari rapat.');
redirect('dashboard.php');