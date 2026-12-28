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
    redirect('moderator/presensi.php?id=' . $rapat['id_rapat']);
}

// Ambil catatan presensi milik peserta ini
$stmtPres = $pdo->prepare("SELECT * FROM presensi WHERE id_peserta = ? LIMIT 1");
$stmtPres->execute([$rapat['id_peserta']]);
$presensiSaya = $stmtPres->fetch() ?: null;

// Penentuan fase waktu presensi
$now            = time();
$waktuMulaiTs   = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_mulai']);
$waktuSelesaiTs = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_selesai']);

if ($now < $waktuMulaiTs) {
    $fase = 'belum';
} elseif ($now <= $waktuSelesaiTs) {
    $fase = 'berlangsung';
} else {
    $fase = 'ditutup';
}

$linkNotulensi = $rapat['role'] === 'Notulis'
    ? base_url('notulis/notulensi.php?id=' . $rapat['id_rapat'])
    : base_url('peserta/notulensi.php?id=' . $rapat['id_rapat']);

$errorMsg      = getFlash('error');
$bukaFormHadir = getFlash('open_modal_hadir');
$pageTitle     = 'Presensi - Hubble';
$pageDesc      = 'Presensi rapat untuk anggota di Hubble: tandai kehadiran atau ajukan izin.';
$activeMenu    = 'rapat';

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
    <a href="<?= base_url('peserta/detail-rapat.php?id=' . $rapat['id_rapat']) ?>" class="tab">Jadwal &amp; Agenda</a>
    <a href="<?= base_url('peserta/presensi.php?id=' . $rapat['id_rapat']) ?>" class="tab active">Presensi</a>
    <a href="<?= $linkNotulensi ?>" class="tab">Notulensi</a>
</nav>

<?php if ($errorMsg): ?>
<div class="alert-error alert-full"><?= e($errorMsg) ?></div>
<?php endif; ?>

<div class="tab-card">
    <?php if ($presensiSaya): ?>
    <!-- Tampilan C: presensi berhasil dicatat -->
    <section class="pa-success" data-view="berhasil">
        <svg class="pa-success-icon" viewBox="0 0 146 146" aria-hidden="true">
            <circle cx="73" cy="73" r="65" fill="none" stroke="#2FB162" stroke-width="10" />
            <path d="M45 75 L64 94 L102 54" fill="none" stroke="#2FB162" stroke-width="11" stroke-linecap="round"
                stroke-linejoin="round" />
        </svg>
        <h2>Presensi berhasil dicatat</h2>
        <p>Status kamu:</p>
        <?php if ($presensiSaya['status'] === 'hadir'): ?>
        <span class="pa-status-pill" title="Hadir">
            <span class="pa-status-dot dot-hadir"></span>
            <span class="pa-status-text">Hadir</span>
        </span>
        <?php elseif ($presensiSaya['status'] === 'sakit'): ?>
        <?php $teksStatus = 'Sakit' . (!empty($presensiSaya['alasan_izin']) ? ' (' . $presensiSaya['alasan_izin'] . ')' : ''); ?>
        <span class="pa-status-pill pill-sakit" title="<?= e($teksStatus) ?>">
            <span class="pa-status-dot dot-sakit"></span>
            <span class="pa-status-text"><?= e($teksStatus) ?></span>
        </span>
        <?php else: ?>
        <?php $teksStatus = 'Izin' . (!empty($presensiSaya['alasan_izin']) ? ' (' . $presensiSaya['alasan_izin'] . ')' : ''); ?>
        <span class="pa-status-pill pill-izin" title="<?= e($teksStatus) ?>">
            <span class="pa-status-dot dot-izin"></span>
            <span class="pa-status-text"><?= e($teksStatus) ?></span>
        </span>
        <?php endif; ?>
    </section>

    <?php elseif ($fase === 'belum'): ?>
    <!-- Tampilan A: Sebelum rapat dimulai (hanya ada tombol Izin merah & Sakit oranye) -->
    <section class="pa-open" data-view="pilihan">
        <div class="pa-banner">
            <div class="pa-banner-title">
                <svg viewBox="0 0 38 38" aria-hidden="true">
                    <circle cx="19" cy="19" r="17" fill="none" stroke="#3358FF" stroke-width="2" />
                    <path d="M19 9 V19 L25.5 24" fill="none" stroke="#3358FF" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                </svg>
                <span>Rapat belum dimulai</span>
            </div>
            <p>Presensi hadir dibuka pukul <?= substr($rapat['waktu_mulai'], 0, 5) ?>. Jika berhalangan, ajukan Izin
                atau Sakit sekarang.</p>
        </div>

        <h2 class="pa-heading">Berhalangan hadir?</h2>
        <p class="pa-subheading">Pilih salah satu untuk mengajukan keterangan sebelum rapat dimulai</p>

        <div class="pa-choices">
            <button type="button" class="pa-choice pa-choice-izin" id="btn-izin">
                <span class="pa-choice-row">
                    <svg viewBox="0 0 40 40" aria-hidden="true">
                        <circle cx="20" cy="20" r="18" fill="none" stroke="#A01C1C" stroke-width="2.4" />
                        <circle cx="20" cy="11.5" r="2.2" fill="#A01C1C" />
                        <path d="M20 17 V30" stroke="#A01C1C" stroke-width="3.2" stroke-linecap="round" />
                    </svg>
                    Izin
                </span>
                <span class="pa-choice-sub">Saya tidak bisa hadir</span>
            </button>

            <button type="button" class="pa-choice pa-choice-sakit" id="btn-sakit">
                <span class="pa-choice-row">
                    <svg viewBox="0 0 40 40" aria-hidden="true">
                        <circle cx="20" cy="20" r="18" fill="none" stroke="#C2410C" stroke-width="2.4" />
                        <path d="M20 12 V28 M12 20 H28" stroke="#C2410C" stroke-width="3.2" stroke-linecap="round" />
                    </svg>
                    Sakit
                </span>
                <span class="pa-choice-sub">Saya berhalangan karena sakit</span>
            </button>
        </div>
    </section>

    <!-- Form Izin / Sakit -->
    <section class="pa-izin" data-view="form-izin" hidden>
        <button type="button" class="pa-back" data-kembali>&larr; Kembali</button>

        <div class="pa-picked">
            <p>Kamu memilih:</p>
            <span class="pa-badge" id="badge-status-izin">Izin</span>
        </div>

        <form method="POST" action="<?= base_url('proses/presensi.php') ?>">
            <input type="hidden" name="aksi" value="simpan_peserta">
            <input type="hidden" name="id_rapat" value="<?= $rapat['id_rapat'] ?>">
            <input type="hidden" name="status" id="input-status-izin" value="izin">

            <label class="pa-label" for="alasan-izin" id="label-alasan-izin">Alasan izin</label>
            <textarea class="pa-textarea" id="alasan-izin" name="alasan_izin"
                placeholder="Contoh: ada kegiatan lain yang bersamaan." required></textarea>

            <button type="submit" class="pa-submit" id="btn-kirim-izin">Kirim Presensi</button>
        </form>
    </section>

    <?php elseif ($fase === 'berlangsung'): ?>
    <!-- Tampilan B: Rapat sedang berlangsung (cuma ada tombol Hadir) -->
    <section class="pa-open" data-view="pilihan" <?= $bukaFormHadir ? 'hidden' : '' ?>>
        <div class="pa-banner">
            <div class="pa-banner-title">
                <svg viewBox="0 0 38 38" aria-hidden="true">
                    <circle cx="19" cy="19" r="17" fill="none" stroke="#3358FF" stroke-width="2" />
                    <path d="M19 9 V19 L25.5 24" fill="none" stroke="#3358FF" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                </svg>
                <span>Presensi dibuka</span>
            </div>
            <p>Kamu bisa isi hingga pukul <?= substr($rapat['waktu_selesai'], 0, 5) ?></p>
        </div>

        <h2 class="pa-heading">Tandai kehadiran kamu</h2>
        <p class="pa-subheading">Klik tombol di bawah untuk memasukkan kode presensi</p>

        <div class="pa-choices">
            <button type="button" class="pa-choice pa-choice-hadir" id="btn-hadir">
                <span class="pa-choice-row">
                    <svg viewBox="0 0 34 34" aria-hidden="true">
                        <path d="M3 17.5 L12.5 27 L31 7" fill="none" stroke="#1F8A34" stroke-width="1.6" />
                    </svg>
                    Hadir
                </span>
                <span class="pa-choice-sub">Saya mengikuti rapat ini</span>
            </button>
        </div>
    </section>

    <!-- Form Input Kode Presensi (muncul setelah tombol Hadir diklik atau saat kode salah) -->
    <section class="pa-izin" data-view="form-hadir" <?= $bukaFormHadir ? '' : 'hidden' ?>>
        <button type="button" class="pa-back" data-kembali>&larr; Kembali</button>

        <div class="pa-picked">
            <p>Kamu memilih:</p>
            <span class="pa-badge pa-badge-hadir">Hadir</span>
        </div>

        <form method="POST" action="<?= base_url('proses/presensi.php') ?>">
            <input type="hidden" name="aksi" value="simpan_peserta">
            <input type="hidden" name="id_rapat" value="<?= $rapat['id_rapat'] ?>">
            <input type="hidden" name="status" value="hadir">

            <label class="pa-label" for="kode-presensi">Masukkan 4 digit kode presensi dari moderator</label>
            <input type="text" class="pa-kode-input" id="kode-presensi" name="kode_presensi" maxlength="4"
                pattern="\d{4}" inputmode="numeric" autocomplete="off" placeholder="••••" required>

            <button type="submit" class="pa-submit" id="btn-kirim-hadir">Kirim Presensi</button>
        </form>
    </section>

    <?php else: ?>
    <!-- Tampilan E: presensi sudah ditutup & belum mengisi -->
    <section class="pa-closed" data-view="ditutup">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#000"
                d="M12 1.5a5 5 0 0 0-5 5V9H6a3 3 0 0 0-3 3v8a3 3 0 0 0 3 3h12a3 3 0 0 0 3-3v-8a3 3 0 0 0-3-3h-1V6.5a5 5 0 0 0-5-5zm-3 5a3 3 0 0 1 6 0V9H9V6.5zm3 7.5a1.5 1.5 0 0 1 1 2.6V19h-2v-2.4A1.5 1.5 0 0 1 12 14z" />
        </svg>
        <h2>Presensi sudah ditutup</h2>
        <p>Kamu tidak melakukan presensi untuk rapat ini.<br>Hubungi moderator jika kamu sebenarnya hadir.</p>
    </section>
    <?php endif; ?>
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

<script>
(function() {
    const viewPilihan = document.querySelector('[data-view="pilihan"]');
    const viewFormIzin = document.querySelector('[data-view="form-izin"]');
    const viewFormHadir = document.querySelector('[data-view="form-hadir"]');

    const btnHadir = document.getElementById('btn-hadir');
    const btnIzin = document.getElementById('btn-izin');
    const btnSakit = document.getElementById('btn-sakit');
    const kodeInput = document.getElementById('kode-presensi');

    const badgeStatus = document.getElementById('badge-status-izin');
    const inputStatus = document.getElementById('input-status-izin');
    const labelAlasan = document.getElementById('label-alasan-izin');
    const textareaIzin = document.getElementById('alasan-izin');

    if (btnHadir && viewPilihan && viewFormHadir) {
        btnHadir.addEventListener('click', function() {
            viewPilihan.hidden = true;
            viewFormHadir.hidden = false;
            if (kodeInput) kodeInput.focus();
        });
    }

    if (kodeInput) {
        kodeInput.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 4);
        });
    }

    function bukaFormKeterangan(jenis) {
        if (!viewPilihan || !viewFormIzin) return;
        viewPilihan.hidden = true;
        viewFormIzin.hidden = false;
        inputStatus.value = jenis;

        if (jenis === 'sakit') {
            badgeStatus.textContent = 'Sakit';
            badgeStatus.className = 'pa-badge pa-badge-sakit';
            labelAlasan.textContent = 'Keterangan sakit';
            textareaIzin.placeholder = 'Contoh: demam / sedang dalam perawatan.';
        } else {
            badgeStatus.textContent = 'Izin';
            badgeStatus.className = 'pa-badge';
            labelAlasan.textContent = 'Alasan izin';
            textareaIzin.placeholder = 'Contoh: ada kegiatan lain yang bersamaan.';
        }
        textareaIzin.focus();
    }

    if (btnIzin) {
        btnIzin.addEventListener('click', () => bukaFormKeterangan('izin'));
    }
    if (btnSakit) {
        btnSakit.addEventListener('click', () => bukaFormKeterangan('sakit'));
    }

    document.querySelectorAll('[data-kembali]').forEach(btn => {
        btn.addEventListener('click', function() {
            if (viewFormIzin) viewFormIzin.hidden = true;
            if (viewFormHadir) viewFormHadir.hidden = true;
            if (viewPilihan) viewPilihan.hidden = false;
        });
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>