-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: db
-- Waktu pembuatan: 19 Des 2026 pada 02.54
-- Versi server: 8.0.46
-- Versi PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `hubble`
--

CREATE DATABASE IF NOT EXISTS `hubble`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hubble`;

-- --------------------------------------------------------

--
-- Struktur dari tabel `notulen`
--

CREATE TABLE `notulen` (
  `id_notulen` bigint UNSIGNED NOT NULL,
  `id_rapat` bigint UNSIGNED NOT NULL,
  `id_penulis_peserta` bigint UNSIGNED DEFAULT NULL,
  `isi_notulen` longtext COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','submitted','revision_requested','finalized') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `finalized_at` datetime DEFAULT NULL,
  `reviewed_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `review_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `peserta_rapat`
--

CREATE TABLE `peserta_rapat` (
  `id_peserta` bigint UNSIGNED NOT NULL,
  `id_rapat` bigint UNSIGNED NOT NULL,
  `id_user` bigint UNSIGNED NOT NULL,
  `role` enum('Notulis','Anggota') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Anggota',
  `joined_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `presensi`
--

CREATE TABLE `presensi` (
  `id_presensi` bigint UNSIGNED NOT NULL,
  `id_peserta` bigint UNSIGNED NOT NULL,
  `status` enum('hadir','izin','sakit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `alasan_izin` text COLLATE utf8mb4_unicode_ci,
  `attended_at` datetime DEFAULT NULL,
  `status_ketepatan` enum('tepat_waktu','terlambat') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `overridden_at` datetime DEFAULT NULL,
  `overridden_by_user_id` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `rapat`
--

CREATE TABLE `rapat` (
  `id_rapat` bigint UNSIGNED NOT NULL,
  `dibuat_oleh` bigint UNSIGNED NOT NULL,
  `judul` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal` date NOT NULL,
  `waktu_mulai` time NOT NULL,
  `waktu_selesai` time NOT NULL,
  `lokasi` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_meeting` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `passcode` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agenda` text COLLATE utf8mb4_unicode_ci,
  `pola_berulang` enum('harian','mingguan','bulanan') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kode_rapat` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('terjadwal','dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'terjadwal',
  `kode_presensi` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` bigint UNSIGNED NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `google_id` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `notulen`
--
ALTER TABLE `notulen`
  ADD PRIMARY KEY (`id_notulen`),
  ADD UNIQUE KEY `uq_notulen_rapat` (`id_rapat`),
  ADD KEY `idx_notulen_penulis` (`id_penulis_peserta`),
  ADD KEY `idx_notulen_reviewer` (`reviewed_by_user_id`);

--
-- Indeks untuk tabel `peserta_rapat`
--
ALTER TABLE `peserta_rapat`
  ADD PRIMARY KEY (`id_peserta`),
  ADD UNIQUE KEY `uq_peserta_rapat_user` (`id_rapat`,`id_user`),
  ADD KEY `idx_peserta_user` (`id_user`);

--
-- Indeks untuk tabel `presensi`
--
ALTER TABLE `presensi`
  ADD PRIMARY KEY (`id_presensi`),
  ADD UNIQUE KEY `uq_presensi_peserta` (`id_peserta`),
  ADD KEY `idx_presensi_override_user` (`overridden_by_user_id`);

--
-- Indeks untuk tabel `rapat`
--
ALTER TABLE `rapat`
  ADD PRIMARY KEY (`id_rapat`),
  ADD UNIQUE KEY `uq_rapat_kode` (`kode_rapat`),
  ADD KEY `idx_rapat_dibuat_oleh` (`dibuat_oleh`),
  ADD KEY `idx_rapat_tanggal_waktu` (`tanggal`,`waktu_mulai`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_google_id` (`google_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `notulen`
--
ALTER TABLE `notulen`
  MODIFY `id_notulen` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `peserta_rapat`
--
ALTER TABLE `peserta_rapat`
  MODIFY `id_peserta` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `presensi`
--
ALTER TABLE `presensi`
  MODIFY `id_presensi` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `rapat`
--
ALTER TABLE `rapat`
  MODIFY `id_rapat` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `notulen`
--
ALTER TABLE `notulen`
  ADD CONSTRAINT `fk_notulen_penulis` FOREIGN KEY (`id_penulis_peserta`) REFERENCES `peserta_rapat` (`id_peserta`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notulen_rapat` FOREIGN KEY (`id_rapat`) REFERENCES `rapat` (`id_rapat`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notulen_reviewer` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peserta_rapat`
--
ALTER TABLE `peserta_rapat`
  ADD CONSTRAINT `fk_peserta_rapat` FOREIGN KEY (`id_rapat`) REFERENCES `rapat` (`id_rapat`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peserta_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `presensi`
--
ALTER TABLE `presensi`
  ADD CONSTRAINT `fk_presensi_override_user` FOREIGN KEY (`overridden_by_user_id`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_presensi_peserta` FOREIGN KEY (`id_peserta`) REFERENCES `peserta_rapat` (`id_peserta`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `rapat`
--
ALTER TABLE `rapat`
  ADD CONSTRAINT `fk_rapat_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id_user`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
