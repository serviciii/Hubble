<?php
$activeMenu    = $activeMenu ?? 'dashboard';
$userLogin     = $userLogin ?? getUserLogin($pdo);
$linkRapatSaya = base_url('dashboard.php?view=rapat');
?>

<aside class="sidebar">
    <!-- Logo utama -->
    <a href="<?= base_url('dashboard.php') ?>" class="logo">
        <div class="logo-circle"></div>
        <span class="logo-text">Hubble</span>
    </a>

    <!-- Tombol Hamburger (hanya tampil di mobile <= 768px) -->
    <button type="button" class="mobile-menu-btn" id="btn-mobile-menu" aria-label="Buka menu navigasi"
        aria-expanded="false">
        <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
            <path d="M3 6h18M3 12h18M3 18h18" stroke="#000" stroke-width="2" stroke-linecap="round" />
        </svg>
    </button>

    <!-- Latar gelap saat drawer mobile terbuka -->
    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

    <!-- Pembungkus menu & profil (Sidebar di desktop, Drawer di mobile) -->
    <div class="sidebar-nav-drawer" id="sidebar-drawer">
        <!-- Header khusus drawer mobile -->
        <div class="mobile-drawer-header">
            <div class="logo">
                <div class="logo-circle"></div>
                <span class="logo-text">Hubble</span>
            </div>
            <button type="button" class="mobile-close-btn" id="btn-close-menu" aria-label="Tutup menu navigasi">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
                    <path d="M5 5l14 14M19 5L5 19" stroke="#000" stroke-width="2" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <!-- Menu navigasi: Dashboard & Rapat saya -->
        <ul class="sidebar-menu">
            <li class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <a href="<?= base_url('dashboard.php') ?>">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    Dashboard
                </a>
            </li>
            <li class="<?= $activeMenu === 'rapat' ? 'active' : '' ?>">
                <a href="<?= $linkRapatSaya ?>">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" />
                        <line x1="16" y1="2" x2="16" y2="6" />
                        <line x1="8" y1="2" x2="8" y2="6" />
                        <line x1="3" y1="10" x2="21" y2="10" />
                    </svg>
                    Rapat saya
                </a>
            </li>
        </ul>

        <!-- Profil & Pengaturan Akun di bagian bawah -->
        <a href="<?= base_url('akun/pengaturan.php') ?>"
            class="sidebar-profile <?= $activeMenu === 'akun' ? 'active' : '' ?>">
            <img src="<?= base_url('assets/img/avatar.svg') ?>" alt="Avatar">
            <div class="sidebar-profile-info">
                <span class="sidebar-profile-name"><?= e($userLogin['nama'] ?? 'Hubble') ?></span>
                <span class="sidebar-profile-email"><?= e($userLogin['email'] ?? '') ?></span>
                <span class="mobile-account-label">Pengaturan Akun</span>
            </div>
        </a>
    </div>
</aside>