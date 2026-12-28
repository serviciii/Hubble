<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userLogin = wajibLogin($pdo);
$idRapat   = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($idRapat > 0) {
    $stmt = $pdo->prepare("SELECT * FROM rapat WHERE id_rapat = ? AND dibuat_oleh = ? AND status != 'dibatalkan' LIMIT 1");
    $stmt->execute([$idRapat, $userLogin['id_user']]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM rapat WHERE dibuat_oleh = ? AND status != 'dibatalkan' ORDER BY id_rapat DESC LIMIT 1");
    $stmt->execute([$userLogin['id_user']]);
}
$rapat = $stmt->fetch();

if (!$rapat) {
    redirect('dashboard.php');
}

// Pastikan kode_presensi 4 digit tersedia (untuk rapat lama yang masih NULL)
if ($rapat['kode_presensi'] === null || $rapat['kode_presensi'] === '') {
    $kodeAuto = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE rapat SET kode_presensi = ? WHERE id_rapat = ?')->execute([$kodeAuto, $rapat['id_rapat']]);
    $rapat['kode_presensi'] = $kodeAuto;
}

// Tentukan 4 fase waktu presensi otomatis
$now            = time();
$waktuMulaiTs   = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_mulai']);
$waktuSelesaiTs = strtotime($rapat['tanggal'] . ' ' . $rapat['waktu_selesai']);
$batasKoreksiTs = $waktuSelesaiTs + 3600; // 1 jam setelah rapat selesai

if ($now < $waktuMulaiTs) {
    $fase = 'belum';
} elseif ($now <= $waktuSelesaiTs) {
    $fase = 'berlangsung';
} elseif ($now <= $batasKoreksiTs) {
    $fase = 'koreksi';
} else {
    $fase = 'terkunci';
}

// Koreksi aktif mulai jam rapat dimulai sampai 1 jam setelah rapat selesai
$bisaKoreksi = ($now >= $waktuMulaiTs && $now <= $batasKoreksiTs);

// Ambil daftar peserta (Anggota & Notulis, kecuali moderator/pembuat rapat) + status presensi
$stmtPeserta = $pdo->prepare("
    SELECT pr.id_peserta, pr.role, u.nama, u.email,
           p.status AS status_presensi, p.alasan_izin, p.attended_at, p.waktu_koreksi
    FROM peserta_rapat pr
    JOIN users u ON u.id_user = pr.id_user
    LEFT JOIN presensi p ON p.id_peserta = pr.id_peserta
    WHERE pr.id_rapat = ? AND pr.id_user != ?
    ORDER BY pr.id_peserta ASC
");
$stmtPeserta->execute([$rapat['id_rapat'], $rapat['dibuat_oleh']]);
$pesertaList = $stmtPeserta->fetchAll();

$totalPeserta = count($pesertaList);
$jumlahHadir  = 0;
$jumlahIzin   = 0;
$jumlahSakit  = 0;

foreach ($pesertaList as $p) {
    if ($p['status_presensi'] === 'hadir') {
        $jumlahHadir++;
    } elseif ($p['status_presensi'] === 'izin') {
        $jumlahIzin++;
    } elseif ($p['status_presensi'] === 'sakit') {
        $jumlahSakit++;
    }
}
$rataKehadiran = $totalPeserta > 0 ? round(($jumlahHadir / $totalPeserta) * 100) : 0;

$suksesMsg  = getFlash('sukses');
$errorMsg   = getFlash('error');
$pageTitle  = 'Presensi - Hubble';
$pageDesc   = 'Presensi rapat di Hubble: kode kehadiran dan koreksi status peserta.';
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
        <a href="<?= base_url('moderator/edit-rapat.php?id=' . $rapat['id_rapat']) ?>" class="btn-detail">Edit Rapat</a>
    </div>
</div>

<nav class="tabs tabs-padded">
    <a href="<?= base_url('moderator/detail-rapat.php?id=' . $rapat['id_rapat']) ?>" class="tab">Info &amp; agenda</a>
    <a href="<?= base_url('moderator/presensi.php?id=' . $rapat['id_rapat']) ?>" class="tab active">Presensi</a>
    <a href="<?= base_url('moderator/notulensi.php?id=' . $rapat['id_rapat']) ?>" class="tab">Notulensi</a>
</nav>

<?php if ($suksesMsg): ?>
<div class="alert-success alert-full"><?= e($suksesMsg) ?></div>
<?php endif; ?>

<?php if ($errorMsg): ?>
<div class="alert-error alert-full"><?= e($errorMsg) ?></div>
<?php endif; ?>

<div class="tab-card">
    <section id="state-open">
        <div class="stats-row stats-big">
            <div class="stat-card">
                <div class="stat-label">Rata-rata kehadiran</div>
                <div class="stat-value"><?= $rataKehadiran ?>%</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Hadir / Izin / Sakit</div>
                <div class="stat-value" style="font-size: 22px;"><?= $jumlahHadir ?> / <?= $jumlahIzin ?> /
                    <?= $jumlahSakit ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total peserta</div>
                <div class="stat-value"><?= $totalPeserta ?></div>
            </div>
        </div>

        <?php if ($fase === 'belum'): ?>
        <div class="presence-banner" style="background: #f4f6fa; border-color: #cbd5e1;">
            <div class="presence-banner-text" style="color: #1e293b;">
                <span>
                    <strong>Rapat belum dimulai.</strong> Pengajuan <strong>Izin &amp; Sakit</strong> sudah terbuka
                    untuk peserta.
                    Kode presensi 4 digit baru akan tampil otomatis saat rapat dimulai pukul
                    <strong><?= substr($rapat['waktu_mulai'], 0, 5) ?></strong>.
                </span>
            </div>
        </div>

        <?php elseif ($fase === 'berlangsung'): ?>
        <div class="presence-banner" style="height: auto; min-height: 60px; padding: 14px 20px; margin-bottom: 12px;">
            <div class="presence-banner-text">
                <svg viewBox="0 0 30 30" aria-hidden="true">
                    <circle cx="15" cy="15" r="13" fill="none" stroke="#2FB162" stroke-width="2" />
                    <path d="M8.5 15.5 L13 20 L21.5 10.5" fill="none" stroke="#2FB162" stroke-width="2" />
                </svg>
                <span>
                    Presensi Hadir sedang berlangsung hingga
                    <strong><?= substr($rapat['waktu_selesai'], 0, 5) ?></strong> (koreksi status aktif hingga
                    <strong><?= date('H:i', $batasKoreksiTs) ?></strong>).
                </span>
            </div>
        </div>

        <div class="presence-code-box"
            style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 12px 20px; margin-bottom: 22px;">
            <div>
                <div style="font-size: 13px; font-weight: 600; color: #1e293b;">Kode Presensi 4 Digit</div>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Bagikan kode ini kepada peserta untuk
                    mengisi presensi hadir.</div>
            </div>
            <div
                style="display: flex; align-items: center; gap: 12px; background: #fff; border: 1.5px solid #2FB162; padding: 6px 14px; border-radius: 10px;">
                <strong id="kode-presensi-mod"
                    style="font-family: 'Roboto Mono', monospace; font-size: 22px; letter-spacing: 4px; color: #111;">
                    <?= e($rapat['kode_presensi']) ?>
                </strong>
                <button type="button" class="btn-copy-detail" data-copy-target="kode-presensi-mod"
                    style="padding: 5px 12px; font-size: 12px; font-weight: 500; border: 1px solid #333; border-radius: 6px; background: #fff; cursor: pointer;">
                    Salin
                </button>
            </div>
        </div>

        <?php elseif ($fase === 'koreksi'): ?>
        <div class="presence-banner" style="background: #fffbeb; border-color: #f59e0b;">
            <div class="presence-banner-text" style="color: #92400e;">
                <span>
                    <strong>Masa Koreksi Aktif.</strong> Kode presensi 4 digit sudah disembunyikan.
                    Kamu memiliki waktu hingga pukul <strong><?= date('H:i', $batasKoreksiTs) ?></strong> (1 jam
                    setelah rapat) untuk mengoreksi status peserta yang keliru.
                </span>
            </div>
        </div>

        <?php else: ?>
        <div class="presence-banner" style="background: #f5f5f5; border-color: #888;">
            <div class="presence-banner-text" style="color: #333;">
                <span>
                    <strong>Presensi Terkunci Permanen.</strong> Rapat dan batas waktu 1 jam koreksi telah berakhir.
                    Data kehadiran tidak dapat diubah lagi.
                </span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabel presensi -->
        <div class="table-wrap">
            <table class="att-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th class="col-center">Waktu presensi</th>
                        <th class="col-right">Tindak lanjut</th>
                    </tr>
                </thead>
                <tbody id="att-body">
                    <?php if (empty($pesertaList)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #777; padding: 20px;">
                            Belum ada peserta yang bergabung ke rapat ini.
                        </td>
                    </tr>
                    <?php endif; ?>

                    <?php foreach ($pesertaList as $peserta): ?>
                    <?php
                        $statusKode  = $peserta['status_presensi'] ?: 'belum';
                        $waktuTampil = (in_array($statusKode, ['hadir', 'izin', 'sakit'], true) && !empty($peserta['attended_at']))
                            ? date('H:i', strtotime($peserta['attended_at']))
                            : '–';
                    ?>
                    <tr data-peserta-id="<?= $peserta['id_peserta'] ?>" data-name="<?= e($peserta['nama']) ?>"
                        data-email="<?= e($peserta['email']) ?>" data-status="<?= e($statusKode) ?>"
                        data-alasan="<?= e($peserta['alasan_izin'] ?? '') ?>">
                        <td><?= e($peserta['nama']) ?></td>
                        <td class="email"><?= e($peserta['email']) ?></td>
                        <td>
                            <?php if ($statusKode === 'hadir'): ?>
                            <span class="st-hadir">Hadir</span>
                            <?php elseif ($statusKode === 'izin'): ?>
                            <span class="st-izin">Izin</span>
                            <?php if (!empty($peserta['alasan_izin'])): ?>
                            <div style="font-size: 11px; color: #555; margin-top: 2px;">Alasan:
                                <?= e($peserta['alasan_izin']) ?></div>
                            <?php endif; ?>
                            <?php elseif ($statusKode === 'sakit'): ?>
                            <span class="st-izin" style="background: #ffedd5; color: #9a3412;">Sakit</span>
                            <?php if (!empty($peserta['alasan_izin'])): ?>
                            <div style="font-size: 11px; color: #555; margin-top: 2px;">Ket:
                                <?= e($peserta['alasan_izin']) ?></div>
                            <?php endif; ?>
                            <?php else: ?>
                            <span style="color: #888; font-size: 11px;">Belum diisi</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-center col-time"><?= $waktuTampil ?></td>
                        <td class="col-right">
                            <?php if ($bisaKoreksi): ?>
                            <button type="button" class="btn-koreksi">Koreksi</button>
                            <?php elseif ($fase === 'terkunci'): ?>
                            <span style="color: #888; font-size: 11px;">Terkunci</span>
                            <?php else: ?>
                            <span style="color: #888; font-size: 11px;">–</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Modal koreksi status presensi (aktif saat rapat + 1 jam setelahnya) -->
    <?php if ($bisaKoreksi): ?>
    <div class="modal-overlay" id="modal-koreksi">
        <div class="pm-card" role="dialog" aria-modal="true" aria-labelledby="koreksi-title">
            <button type="button" class="pm-close" data-close aria-label="Tutup">
                <svg viewBox="0 0 28 28" aria-hidden="true">
                    <path d="M3 3 L25 25 M25 3 L3 25" stroke="#000" stroke-width="1.5" fill="none" />
                </svg>
            </button>
            <h2 class="pm-title" id="koreksi-title">Koreksi Status Presensi</h2>
            <div class="pm-user">
                <svg class="pm-avatar" viewBox="0 0 32 32" aria-hidden="true">
                    <circle cx="16" cy="16" r="16" fill="#000" />
                    <circle cx="16" cy="12.5" r="5" fill="#fff" />
                    <path d="M6.5 27c1-5 5-8 9.5-8s8.5 3 9.5 8c-2.5 2.7-5.8 4-9.5 4s-7-1.3-9.5-4z" fill="#fff" />
                </svg>
                <div class="pm-user-info">
                    <span class="pm-user-name" id="koreksi-name">-</span>
                    <span class="pm-user-email" id="koreksi-email">-</span>
                </div>
            </div>
            <div class="pm-status-row">
                <span>Status saat ini</span>
                <span class="pm-pill" id="koreksi-current">-</span>
            </div>

            <form method="POST" action="<?= base_url('proses/presensi.php') ?>">
                <input type="hidden" name="aksi" value="koreksi">
                <input type="hidden" name="id_rapat" value="<?= $rapat['id_rapat'] ?>">
                <input type="hidden" name="id_peserta" id="koreksi-id-peserta">

                <p class="pm-sub">Ubah status menjadi:</p>
                <label class="pm-radio"><input type="radio" name="status" value="hadir" required> Hadir</label>
                <label class="pm-radio"><input type="radio" name="status" value="izin"> Izin</label>
                <label class="pm-radio"><input type="radio" name="status" value="sakit"> Sakit</label>

                <div id="koreksi-alasan-wrap" style="margin-top: 10px; display: none;">
                    <label for="koreksi-alasan-input"
                        style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
                        Keterangan Izin / Sakit:
                    </label>
                    <input type="text" id="koreksi-alasan-input" name="alasan_izin"
                        placeholder="Opsional (kosongkan jika memakai keterangan lama)"
                        style="width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 8px; font-size: 13px;">
                </div>

                <div class="pm-actions">
                    <button type="submit" class="pm-btn pm-btn-primary" id="btn-simpan-koreksi">Simpan</button>
                    <button type="button" class="pm-btn pm-btn-outline" data-close>Batal</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
(function() {
    const modal = document.getElementById('modal-koreksi');
    if (!modal) return;

    const alasanWrap = document.getElementById('koreksi-alasan-wrap');
    const alasanInput = document.getElementById('koreksi-alasan-input');
    const currentPill = document.getElementById('koreksi-current');
    const radios = modal.querySelectorAll('input[name="status"]');

    function toggleAlasanField() {
        const checked = modal.querySelector('input[name="status"]:checked');
        if (checked && (checked.value === 'izin' || checked.value === 'sakit')) {
            alasanWrap.style.display = 'block';
        } else {
            alasanWrap.style.display = 'none';
        }
    }

    radios.forEach(r => r.addEventListener('change', toggleAlasanField));

    document.querySelectorAll('.btn-koreksi').forEach(btn => {
        btn.addEventListener('click', function() {
            const tr = this.closest('tr');
            if (!tr) return;
            const status = tr.dataset.status || 'belum';
            const alasan = tr.dataset.alasan || '';

            document.getElementById('koreksi-id-peserta').value = tr.dataset.pesertaId;
            document.getElementById('koreksi-name').textContent = tr.dataset.name;
            document.getElementById('koreksi-email').textContent = tr.dataset.email;

            const labelMap = {
                hadir: 'Hadir',
                izin: 'Izin',
                sakit: 'Sakit',
                belum: 'Belum diisi'
            };
            currentPill.textContent = labelMap[status] || status;

            radios.forEach(r => {
                r.checked = (r.value === status);
            });
            if (alasanInput) alasanInput.value = alasan;
            toggleAlasanField();

            modal.classList.add('show');
        });
    });

    modal.querySelectorAll('[data-close]').forEach(el => {
        el.addEventListener('click', () => modal.classList.remove('show'));
    });
})();
</script>

<?php
include __DIR__ . '/../includes/footer.php';
?>