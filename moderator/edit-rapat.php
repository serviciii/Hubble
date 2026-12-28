<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userLogin = wajibLogin($pdo);
$idRapat   = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM rapat WHERE id_rapat = ? AND dibuat_oleh = ? AND status != 'dibatalkan' LIMIT 1");
$stmt->execute([$idRapat, $userLogin['id_user']]);
$rapat = $stmt->fetch();

if (!$rapat) {
    redirect('dashboard.php');
}

$errorMsg         = getFlash('error');
$berulangDefault  = !empty($rapat['pola_berulang']) ? '1' : '0';
$berulangAktif    = old('berulang', $berulangDefault) === '1';
$polaDipilih      = old('pola_berulang', $rapat['pola_berulang'] ?? '');

$linkDb           = trim((string) ($rapat['link_meeting'] ?? ''));
$tanpaLinkDefault = ($linkDb === '' || $linkDb === '-') ? '1' : '0';
$tanpaLinkAktif   = old('tanpa_link', $tanpaLinkDefault) === '1';
$linkValue        = old('link_meeting', $linkDb === '-' ? '' : $linkDb);

$pageTitle  = 'Mengedit rapat - Hubble';
$pageDesc   = 'Mengedit dan membatalkan rapat di Hubble.';
$activeMenu = 'rapat';

include __DIR__ . '/../includes/header.php';
?>

  <h1 class="page-title">Mengedit rapat dan membatalkan rapat</h1>

  <?php if ($errorMsg): ?>
    <div class="alert-error"><?= e($errorMsg) ?></div>
  <?php endif; ?>

  <div class="meeting-layout">
    <form class="meeting-form" id="meeting-form" method="POST" action="<?= base_url('proses/rapat-moderator.php') ?>">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id_rapat" value="<?= $rapat['id_rapat'] ?>">
      <input type="hidden" name="berulang" id="input-berulang" value="<?= $berulangAktif ? '1' : '0' ?>">
      <input type="hidden" name="pola_berulang" id="input-pola-berulang" value="<?= e($polaDipilih) ?>">
      <input type="hidden" name="tanpa_link" id="input-tanpa-link" value="<?= $tanpaLinkAktif ? '1' : '0' ?>">

      <div class="mf-title-row">
        <label class="mf-label mf-title-label" for="judul">Judul Rapat</label>
        <div class="mf-repeat">
          <span class="mf-label">Berulang</span>
          <button type="button" class="switch <?= $berulangAktif ? 'on' : '' ?>" id="switch-berulang"
            aria-label="Berulang" aria-pressed="<?= $berulangAktif ? 'true' : 'false' ?>"></button>
        </div>
      </div>
      <div class="mf-field">
        <input class="mf-input" type="text" id="judul" name="judul" value="<?= e(old('judul', $rapat['judul'])) ?>"
          placeholder="Rapat koordinasi mingguan" required>
      </div>

      <!-- Muncul tepat di bawah Judul Rapat (mobile/tablet) & di kanan (desktop) saat Berulang aktif -->
      <div class="pattern-col" id="pattern-col" <?= $berulangAktif ? '' : 'hidden' ?>>
        <span class="mf-label">Pola Berulang</span>
        <div class="pattern-buttons">
          <button type="button" class="btn-pattern <?= $polaDipilih === 'harian' ? 'selected' : '' ?>" data-value="harian">Harian</button>
          <button type="button" class="btn-pattern <?= $polaDipilih === 'mingguan' ? 'selected' : '' ?>" data-value="mingguan">Mingguan</button>
          <button type="button" class="btn-pattern <?= $polaDipilih === 'bulanan' ? 'selected' : '' ?>" data-value="bulanan">Bulanan</button>
        </div>
      </div>

      <div class="mf-row mf-field">
        <div>
          <label class="mf-label" for="tanggal">Tanggal</label>
          <input class="mf-input" type="date" id="tanggal" name="tanggal" min="<?= e($rapat['tanggal'] < date('Y-m-d') ? $rapat['tanggal'] : date('Y-m-d')) ?>"
            value="<?= e(old('tanggal', $rapat['tanggal'])) ?>" required>
        </div>
        <div>
          <label class="mf-label" for="lokasi">Lokasi</label>
          <input class="mf-input" type="text" id="lokasi" name="lokasi" value="<?= e(old('lokasi', $rapat['lokasi'] ?? '')) ?>"
            placeholder="Room 12" required>
        </div>
      </div>

      <div class="mf-row mf-field">
        <div>
          <label class="mf-label" for="waktu-mulai">Waktu mulai</label>
          <input class="mf-input" type="text" id="waktu-mulai" name="waktu_mulai" placeholder="00:00"
            value="<?= e(old('waktu_mulai', substr($rapat['waktu_mulai'], 0, 5))) ?>" required>
        </div>
        <div>
          <label class="mf-label" for="waktu-selesai">Waktu selesai</label>
          <input class="mf-input" type="text" id="waktu-selesai" name="waktu_selesai" placeholder="00:00"
            value="<?= e(old('waktu_selesai', substr($rapat['waktu_selesai'], 0, 5))) ?>" required>
        </div>
      </div>

      <div class="mf-field">
        <div class="mf-title-row">
          <label class="mf-label mf-title-label" for="link">Link video conference</label>
          <div class="mf-repeat">
            <span class="mf-label">Tanpa link (Offline)</span>
            <button type="button" class="switch <?= $tanpaLinkAktif ? 'on' : '' ?>" id="switch-tanpa-link"
              aria-label="Tanpa link video conference"
              aria-pressed="<?= $tanpaLinkAktif ? 'true' : 'false' ?>"></button>
          </div>
        </div>
        <input class="mf-input" type="url" id="link" name="link_meeting"
          value="<?= $tanpaLinkAktif ? '' : e($linkValue) ?>"
          placeholder="<?= $tanpaLinkAktif ? 'Tidak ada link (rapat offline)' : 'https://meet.google.com/xxx-yyyy-zzz' ?>"
          <?= $tanpaLinkAktif ? 'disabled' : 'required' ?>>
      </div>

      <div class="mf-field">
        <label class="mf-label" for="passcode">Passcode (Opsional - kosongkan jika tidak diubah)</label>
        <input class="mf-input" type="text" id="passcode" name="passcode" placeholder="Masukkan passcode baru">
      </div>

      <div class="mf-field">
        <label class="mf-label" for="agenda">Agenda</label>
        <textarea class="mf-textarea" id="agenda" name="agenda"
          placeholder="1. Pembukaan&#10;2. Pembahasan progres&#10;3. Penutup" required><?= e(old('agenda', $rapat['agenda'] ?? '')) ?></textarea>
      </div>

      <div class="mf-actions">
        <button type="submit" class="btn-form btn-form-primary" id="btn-simpan">Simpan perubahan</button>
        <button type="button" class="btn-form btn-form-outline dark" id="btn-batal"
          data-href="<?= base_url('moderator/detail-rapat.php?id=' . $rapat['id_rapat']) ?>">Batalkan perubahan</button>
        <button type="submit" form="form-batalkan-rapat" class="btn-form btn-form-danger" id="btn-batalkan-rapat"
          onclick="return confirm('Yakin ingin membatalkan rapat ini?')">Batalkan rapat</button>
      </div>
    </form>

    <form id="form-batalkan-rapat" method="POST" action="<?= base_url('proses/rapat-moderator.php') ?>" hidden>
      <input type="hidden" name="aksi" value="batalkan">
      <input type="hidden" name="id_rapat" value="<?= $rapat['id_rapat'] ?>">
    </form>
  </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
  flatpickr('#waktu-mulai, #waktu-selesai', {
    enableTime: true,
    noCalendar: true,
    dateFormat: 'H:i',
    time_24hr: true,
    onReady: function (selectedDates, dateStr, instance) {
      [instance.hourElement, instance.minuteElement].forEach(function (el) {
        if (!el) return;
        el.setAttribute('maxlength', '2');
        el.addEventListener('input', function () {
          this.value = this.value.replace(/\D/g, '').slice(0, 2);
        });
      });
    }
  });

  (function () {
    const switchBtn = document.getElementById('switch-tanpa-link');
    const inputFlag = document.getElementById('input-tanpa-link');
    const linkInput = document.getElementById('link');
    if (!switchBtn || !inputFlag || !linkInput) return;

    const DEFAULT_PLACEHOLDER  = 'https://meet.google.com/xxx-yyyy-zzz';
    const DISABLED_PLACEHOLDER = 'Tidak ada link (rapat offline)';
    let savedLink = linkInput.value;

    switchBtn.addEventListener('click', function () {
      const isOff = inputFlag.value !== '1';
      switchBtn.classList.toggle('on', isOff);
      switchBtn.setAttribute('aria-pressed', isOff ? 'true' : 'false');
      inputFlag.value = isOff ? '1' : '0';

      if (isOff) {
        if (linkInput.value.trim() !== '') {
          savedLink = linkInput.value;
        }
        linkInput.value = '';
        linkInput.disabled = true;
        linkInput.required = false;
        linkInput.placeholder = DISABLED_PLACEHOLDER;
        linkInput.setCustomValidity('');
      } else {
        linkInput.disabled = false;
        linkInput.required = true;
        linkInput.placeholder = DEFAULT_PLACEHOLDER;
        linkInput.value = savedLink;
      }
    });
  })();
</script>