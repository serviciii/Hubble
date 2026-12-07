<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userLogin = wajibLogin($pdo);
$idRapat   = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($idRapat > 0) {
    $stmt = $pdo->prepare("
        SELECT r.*, pr.id_peserta, pr.role
        FROM peserta_rapat pr
        JOIN rapat r ON r.id_rapat = pr.id_rapat
        WHERE pr.id_user = ? AND pr.id_rapat = ? AND r.status != 'dibatalkan'
        LIMIT 1
    ");
    $stmt->execute([$userLogin['id_user'], $idRapat]);
} else {
    $stmt = $pdo->prepare("
        SELECT r.*, pr.id_peserta, pr.role
        FROM peserta_rapat pr
        JOIN rapat r ON r.id_rapat = pr.id_rapat
        WHERE pr.id_user = ? AND pr.role != 'Moderator' AND r.status != 'dibatalkan'
        ORDER BY pr.id_peserta DESC
        LIMIT 1
    ");
    $stmt->execute([$userLogin['id_user']]);
}
$rapat = $stmt->fetch();

if (!$rapat) {
    redirect('dashboard.php');
}

// Ambil nama moderator dari pembuat rapat (dibuat_oleh)
$stmtMod = $pdo->prepare("SELECT nama FROM users WHERE id_user = ? LIMIT 1");
$stmtMod->execute([$rapat['dibuat_oleh']]);
$moderatorNama = $stmtMod->fetchColumn() ?: '-';

// Ambil daftar peserta (Anggota & Notulis)
$stmtPeserta = $pdo->prepare("
    SELECT pr.role, u.nama
    FROM peserta_rapat pr
    JOIN users u ON u.id_user = pr.id_user
    WHERE pr.id_rapat = ? AND pr.role != 'Moderator'
");
$stmtPeserta->execute([$rapat['id_rapat']]);
$pesertaList = $stmtPeserta->fetchAll();

$notulisNama = 'Belum ditunjuk';
foreach ($pesertaList as $p) {
    if ($p['role'] === 'Notulis') $notulisNama = $p['nama'];
}

$linkNotulensi = $rapat['role'] === 'Notulis'
    ? base_url('notulis/notulensi.php?id=' . $rapat['id_rapat'])
    : base_url('peserta/notulensi.php?id=' . $rapat['id_rapat']);

$popupJoinBerhasil = getFlash('popup_join_berhasil');
$pageTitle         = $rapat['judul'] . ' - Hubble';
$pageDesc          = 'Detail rapat untuk anggota di Hubble: jadwal dan agenda.';
$activeMenu        = 'rapat';

include __DIR__ . '/../includes/header.php';
?>

<div class="detail-header">
    <div>
        <h1><?= e($rapat['judul']) ?></h1>
        <p>
            <?= formatTanggalIndo($rapat['tanggal']) ?>&nbsp;
            <?= substr($rapat['waktu_mulai'], 0, 5) ?> - <?= substr($rapat['waktu_selesai'], 0, 5) ?>
        </p>
    </div>
    <div class="detail-buttons">
        <a href="<?= e($rapat['link_meeting'] ?: 'https://meet.google.com/') ?>" target="_blank" rel="noopener"
            class="btn-detail">Buka link meeting</a>
    </div>
</div>

<!-- Bar tab anggota (3 tab) -->
<nav class="tabs">
    <a href="<?= base_url('peserta/detail-rapat.php?id=' . $rapat['id_rapat']) ?>" class="tab active">Jadwal &amp;
        Agenda</a>
    <a href="<?= base_url('peserta/presensi.php?id=' . $rapat['id_rapat']) ?>" class="tab">Presensi</a>
    <a href="<?= $linkNotulensi ?>" class="tab">Notulensi</a>
</nav>

<div class="tab-card">
    <div class="detail-body">
        <section>
            <h2 class="detail-section-title">Agenda</h2>
            <div class="agenda-list">
                <?php if (!empty($rapat['agenda'])): ?>
                <?= nl2br(e($rapat['agenda'])) ?>
                <?php else: ?>
                Belum ada catatan agenda untuk rapat ini.
                <?php endif; ?>
            </div>
        </section>

        <aside class="detail-card">
            <h2 class="detail-section-title">Detail</h2>
            Kode Rapat: <strong><?= e($rapat['kode_rapat']) ?></strong><br>
            Lokasi: <?= e($rapat['lokasi'] ?: '-') ?><br>
            Moderator: <?= e($moderatorNama) ?><br>
            Notulis: <?= e($notulisNama) ?><br>
            Peserta: <?= count($pesertaList) ?>
        </aside>
    </div>
</div>

<?php if ($popupJoinBerhasil): ?>
<div class="modal-overlay join-overlay show" id="modal-berhasil-link">
    <div class="join-card join-result" role="dialog" aria-modal="true">
        <h2 class="join-title">Berhasil Join</h2>
        <p class="join-sub">Kamu telah bergabung ke dalam rapat ini</p>
        <svg class="join-icon" viewBox="0 0 146 146" aria-hidden="true">
            <circle cx="73" cy="73" r="65" fill="none" stroke="#2FB162" stroke-width="10" />
            <path d="M45 75 L64 94 L102 54" fill="none" stroke="#2FB162" stroke-width="11" stroke-linecap="round"
                stroke-linejoin="round" />
        </svg>
        <button type="button" class="join-btn" id="btn-tutup-berhasil-link">Mengerti</button>
    </div>
</div>
<script>
(function () {
    var overlay = document.getElementById('modal-berhasil-link');
    var btnTutup = document.getElementById('btn-tutup-berhasil-link');
    if (btnTutup && overlay) {
        btnTutup.addEventListener('click', function () {
            overlay.classList.remove('show');
        });
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) overlay.classList.remove('show');
        });
    }
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>