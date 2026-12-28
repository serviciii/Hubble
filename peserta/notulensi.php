<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userLogin = wajibLogin($pdo);
$idRapat   = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($idRapat > 0) {
    $stmt = $pdo->prepare("
        SELECT r.*, pr.role
        FROM peserta_rapat pr
        JOIN rapat r ON r.id_rapat = pr.id_rapat
        WHERE pr.id_user = ? AND pr.id_rapat = ? AND r.status != 'dibatalkan'
        LIMIT 1
    ");
    $stmt->execute([$userLogin['id_user'], $idRapat]);
} else {
    $stmt = $pdo->prepare("
        SELECT r.*, pr.role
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

// Jika ternyata pengguna adalah Moderator atau Notulis, arahkan ke halamannya masing-masing
$isModerator = ((int) $rapat['dibuat_oleh'] === (int) $userLogin['id_user']);
if ($isModerator) {
    redirect('moderator/notulensi.php?id=' . $rapat['id_rapat']);
}
if ($rapat['role'] === 'Notulis') {
    redirect('notulis/notulensi.php?id=' . $rapat['id_rapat']);
}

$stmtNotulen = $pdo->prepare("SELECT * FROM notulen WHERE id_rapat = ? LIMIT 1");
$stmtNotulen->execute([$rapat['id_rapat']]);
$notulen = $stmtNotulen->fetch() ?: null;

$pageTitle  = 'Notulensi - Hubble';
$pageDesc   = 'Notulensi rapat untuk anggota di Hubble.';
$activeMenu = 'rapat';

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
    <a href="<?= base_url('peserta/detail-rapat.php?id=' . $rapat['id_rapat']) ?>" class="tab">Jadwal &amp; agenda</a>
    <a href="<?= base_url('peserta/presensi.php?id=' . $rapat['id_rapat']) ?>" class="tab">Presensi</a>
    <a href="<?= base_url('peserta/notulensi.php?id=' . $rapat['id_rapat']) ?>" class="tab active">Notulensi</a>
</nav>

<div class="tab-card">
    <section class="nt-published">
        <h2>Notulen</h2>
        <?php if ($notulen && $notulen['status'] === 'finalized'): ?>
        <div class="nt-published-text"><?= nl2br(e($notulen['isi_notulen'] ?: 'Tidak ada catatan notulensi.')) ?></div>
        <?php else: ?>
        <p class="nt-empty-note">Notulensi rapat belum dipublikasikan oleh moderator.</p>
        <?php endif; ?>
    </section>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>