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
        WHERE pr.id_user = ? AND r.dibuat_oleh != ? AND r.status != 'dibatalkan'
        ORDER BY pr.id_peserta DESC
        LIMIT 1
    ");
    $stmt->execute([$userLogin['id_user'], $userLogin['id_user']]);
}
$rapat = $stmt->fetch();

if (!$rapat) {
    redirect('dashboard.php');
}

$isModerator = ((int) $rapat['dibuat_oleh'] === (int) $userLogin['id_user']);
if ($isModerator) {
    redirect('moderator/detail-rapat.php?id=' . $rapat['id_rapat']);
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
    WHERE pr.id_rapat = ? AND pr.id_user != ?
");
$stmtPeserta->execute([$rapat['id_rapat'], $rapat['dibuat_oleh']]);
$pesertaList = $stmtPeserta->fetchAll();

$notulisNama = 'Belum ditunjuk';
foreach ($pesertaList as $p) {
    if ($p['role'] === 'Notulis') $notulisNama = $p['nama'];
}

$linkNotulensi = $rapat['role'] === 'Notulis'
    ? base_url('notulis/notulensi.php?id=' . $rapat['id_rapat'])
    : base_url('peserta/notulensi.php?id=' . $rapat['id_rapat']);

$popupJoinBerhasil = getFlash('popup_join_berhasil');
$errorMsg          = getFlash('error');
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
        <?php if (linkMeetingValid($rapat['link_meeting'] ?? null)): ?>
        <a href="<?= e(trim($rapat['link_meeting'])) ?>" target="_blank" rel="noopener noreferrer"
            class="btn-detail">Buka link meeting</a>
        <?php else: ?>
        <a role="link" aria-disabled="true" tabindex="-1" class="btn-detail is-disabled"
            title="Tidak ada link video conference (rapat offline)">Buka link meeting</a>
        <?php endif; ?>

        <?php if (!$isModerator): ?>
        <button type="button" class="btn-detail btn-detail-danger" id="btn-buka-keluar-rapat">
            Keluar Rapat
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Bar tab anggota (3 tab) -->
<nav class="tabs">
    <a href="<?= base_url('peserta/detail-rapat.php?id=' . $rapat['id_rapat']) ?>" class="tab active">Jadwal &amp;
        Agenda</a>
    <a href="<?= base_url('peserta/presensi.php?id=' . $rapat['id_rapat']) ?>" class="tab">Presensi</a>
    <a href="<?= $linkNotulensi ?>" class="tab">Notulensi</a>
</nav>

<?php if ($errorMsg): ?>
<div class="alert-error alert-full"><?= e($errorMsg) ?></div>
<?php endif; ?>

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

<?php if (!$isModerator): ?>
<!-- Modal konfirmasi keluar rapat -->
<div class="modal-overlay" id="modal-keluar-rapat">
    <div class="pm-card" role="dialog" aria-modal="true" aria-labelledby="keluar-rapat-title">
        <button type="button" class="pm-close" id="btn-close-keluar-rapat" aria-label="Tutup">
            <svg viewBox="0 0 28 28" aria-hidden="true">
                <path d="M3 3 L25 25 M25 3 L3 25" stroke="#000" stroke-width="1.5" fill="none" />
            </svg>
        </button>
        <h2 class="pm-title" id="keluar-rapat-title">Keluar dari Rapat?</h2>
        <p class="pm-text">
            Kamu akan dihapus dari daftar peserta rapat <strong><?= e($rapat['judul']) ?></strong> beserta catatan
            presensimu di rapat ini.
        </p>
        <form method="POST" action="<?= base_url('proses/keluar-rapat.php') ?>" class="pm-actions">
            <input type="hidden" name="id_rapat" value="<?= $rapat['id_rapat'] ?>">
            <button type="submit" class="pm-btn pm-btn-primary" style="background: #dc2626; border-color: #dc2626;">Ya,
                Keluar</button>
            <button type="button" class="pm-btn pm-btn-outline" id="btn-batal-keluar-rapat">Batal</button>
        </form>
    </div>
</div>
<script>
(function() {
    var modalKeluar = document.getElementById('modal-keluar-rapat');
    var btnBuka = document.getElementById('btn-buka-keluar-rapat');
    var btnClose = document.getElementById('btn-close-keluar-rapat');
    var btnBatal = document.getElementById('btn-batal-keluar-rapat');

    if (btnBuka && modalKeluar) {
        btnBuka.addEventListener('click', function() {
            modalKeluar.classList.add('show');
        });
    }
    if (btnClose && modalKeluar) {
        btnClose.addEventListener('click', function() {
            modalKeluar.classList.remove('show');
        });
    }
    if (btnBatal && modalKeluar) {
        btnBatal.addEventListener('click', function() {
            modalKeluar.classList.remove('show');
        });
    }
    if (modalKeluar) {
        modalKeluar.addEventListener('click', function(e) {
            if (e.target === modalKeluar) modalKeluar.classList.remove('show');
        });
    }
})();
</script>
<?php endif; ?>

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
(function() {
    var overlay = document.getElementById('modal-berhasil-link');
    var btnTutup = document.getElementById('btn-tutup-berhasil-link');
    if (btnTutup && overlay) {
        btnTutup.addEventListener('click', function() {
            overlay.classList.remove('show');
        });
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) overlay.classList.remove('show');
        });
    }
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>