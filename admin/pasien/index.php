<?php
// Memulai session supaya data login admin bisa digunakan di halaman ini.
session_start();

// Cek apakah pengguna sudah login dan memiliki hak akses sebagai admin.
// Kalau belum login atau bukan admin, pengguna akan diarahkan ke halaman login.
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit; // Menghentikan kode agar halaman tidak bisa diakses tanpa izin.
}

// Menghubungkan halaman ini dengan file konfigurasi database.
// __DIR__ digunakan untuk mengambil lokasi folder file PHP saat ini.
require_once __DIR__ . "/../../config/database.php";

// Membuat perintah SQL untuk mengambil data pasien dari database.
// Data pasien digabung dengan tabel users karena nama, username, dan email
// disimpan di tabel users, sedangkan data perawatan disimpan di tabel pasien.
$query = "SELECT
            pasien.id_pasien,
            users.nama_lengkap,
            users.username,
            users.email,
            pasien.no_telepon,
            pasien.jenis_perawatan,
            pasien.status_pasien
          FROM pasien
          INNER JOIN users
          ON pasien.id_user = users.id_user
          ORDER BY pasien.id_pasien DESC";

// Menjalankan perintah SQL menggunakan koneksi database.
$result = mysqli_query($conn, $query);

// Mengecek apakah query berhasil dijalankan.
// Kalau gagal, tampilkan pesan error dari database.
if (!$result) {
    die("Gagal mengambil data pasien: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Mengatur karakter agar teks seperti huruf dan simbol bisa ditampilkan dengan benar. -->
    <meta charset="UTF-8">

    <!-- Mengatur tampilan halaman agar menyesuaikan ukuran layar perangkat. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul yang muncul pada tab browser. -->
    <title>Data Pasien - Innovation Dental Care</title>

    <!-- Menghubungkan halaman dengan Google Fonts untuk menggunakan jenis huruf Poppins. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Menghubungkan halaman dengan file CSS utama agar tampilannya sesuai desain website. -->
    <link rel="stylesheet" href="../../assets/css/style.css">

    <!-- CSS tambahan khusus untuk pesan pasien yang statusnya tidak aktif. -->
    <style>
        .patient-inactive-message {
            display: block;
            margin-top: 5px;
            color: #d77f91;
            font-size: 10px;
            font-weight: 500;
        }
    </style>
</head>

<!-- Memberikan class admin-page agar halaman menggunakan tampilan khusus admin. -->
<body class="admin-page">

<!-- Pembungkus utama yang mengatur tata letak sidebar dan konten admin. -->
<div class="admin-layout">

    <!-- SIDEBAR: Bagian menu navigasi di sebelah kiri halaman. -->
    <aside class="admin-sidebar">

        <!-- Logo dan nama klinik yang jika diklik akan menuju dashboard admin. -->
        <a href="../dashboard.php" class="admin-brand">
            <img src="../../assets/images/Logo-IDC.png" alt="Logo Klinik">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <!-- Judul kelompok menu pada sidebar. -->
        <div class="sidebar-label">MENU UTAMA</div>

        <!-- Daftar menu untuk berpindah antarhalaman admin. -->
        <nav class="admin-menu">

            <!-- Menu untuk membuka dashboard admin. -->
            <a href="../dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <!-- Menu Data Pasien diberi class active karena sedang berada di halaman ini. -->
            <a href="index.php" class="active">
                <span>♙</span> Data Pasien
            </a>

            <!-- Menu untuk membuka halaman data dokter. -->
            <a href="../dokter/index.php">
                <span>✚</span> Data Dokter
            </a>

            <!-- Menu untuk membuka halaman jadwal kontrol. -->
            <a href="../jadwal/index.php">
                <span>▣</span> Jadwal Kontrol
            </a>

            <!-- Menu untuk membuka halaman pengajuan perubahan jadwal. -->
            <a href="../pengajuan/index.php">
                <span>↻</span> Pengajuan Perubahan
            </a>

        </nav>

        <!-- Bagian bawah sidebar yang berisi tombol logout. -->
        <div class="sidebar-bottom">

            <!-- Ketika diklik, pengguna diarahkan ke proses logout.
                 confirm() digunakan untuk meminta konfirmasi sebelum logout. -->
            <a href="../../auth/logout.php"
               onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT: Bagian utama yang menampilkan isi halaman admin. -->
    <main class="admin-main">

        <!-- TOPBAR: Bagian atas halaman yang menampilkan judul dan profil admin. -->
        <header class="admin-topbar">

            <div>
                <!-- Keterangan bahwa halaman ini merupakan panel administrator. -->
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>

                <!-- Judul halaman yang sedang dibuka. -->
                <h2>Data Pasien</h2>
            </div>

            <!-- Menampilkan informasi akun admin yang sedang login. -->
            <div class="admin-profile">

                <!-- Huruf A digunakan sebagai ikon profil admin. -->
                <div class="profile-icon">A</div>

                <div>
                    <!-- Mengambil nama admin dari session.
                         htmlspecialchars() digunakan agar teks aman ditampilkan di HTML.
                         Jika nama tidak tersedia, tulisan yang ditampilkan adalah Admin. -->
                    <strong>
                        <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin'); ?>
                    </strong>

                    <!-- Menampilkan peran pengguna yang sedang login. -->
                    <small>Administrator</small>
                </div>
            </div>

        </header>

        <!-- KONTEN DATA PASIEN: Bagian yang berisi daftar dan pengelolaan pasien. -->
        <section class="admin-content-card">

            <div class="content-heading">

                <div>
                    <!-- Judul dan keterangan untuk daftar pasien. -->
                    <h3>Daftar Pasien</h3>
                    <p>Kelola data pasien Innovation Dental Care.</p>
                </div>

                <!-- Tombol untuk membuka halaman tambah pasien. -->
                <a href="tambah.php" class="patient-add-button">
                    + Tambah Pasien
                </a>

            </div>

            <!-- TABEL PASIEN: Menampilkan data pasien yang sudah diambil dari database. -->
            <div class="admin-table-wrapper">

                <table class="admin-table patient-table">

                    <!-- Bagian kepala tabel yang berisi nama setiap kolom. -->
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pasien</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Perawatan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <!-- Bagian isi tabel yang menampilkan data pasien dari database. -->
                    <tbody>

                        <!-- Mengecek apakah query menghasilkan setidaknya satu data pasien. -->
                        <?php if (mysqli_num_rows($result) > 0) { ?>

                            <!-- Membuat nomor urut tabel yang dimulai dari angka 1. -->
                            <?php $no = 1; ?>

                            <!-- Mengambil data pasien satu per satu dalam bentuk array asosiatif.
                                 Perulangan berhenti ketika semua data sudah ditampilkan. -->
                            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                                <?php
                                // Mengubah status menjadi huruf kecil dan mengganti spasi dengan underscore.
                                // Contoh: "Tidak Aktif" menjadi "tidak_aktif".
                                // Hasilnya digunakan untuk menentukan class CSS.
                                $status = strtolower(
                                    str_replace(' ', '_', $row['status_pasien'])
                                );

                                // Mengubah status agar lebih enak dibaca saat ditampilkan.
                                // Contoh: "tidak_aktif" menjadi "Tidak aktif".
                                $status_tampil = ucfirst(
                                    str_replace('_', ' ', $row['status_pasien'])
                                );
                                ?>

                                <tr>

                                    <!-- Menampilkan nomor urut pasien, lalu menambahnya satu angka. -->
                                    <td><?= $no++; ?></td>

                                    <!-- Menampilkan nama lengkap pasien.
                                         htmlspecialchars() membantu mencegah teks HTML berbahaya dijalankan. -->
                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($row['nama_lengkap']); ?>
                                        </strong>
                                    </td>

                                    <!-- Menampilkan username pasien. -->
                                    <td>
                                        <?= htmlspecialchars($row['username']); ?>
                                    </td>

                                    <!-- Menampilkan email pasien. -->
                                    <td>
                                        <?= htmlspecialchars($row['email']); ?>
                                    </td>

                                    <!-- Menampilkan nomor telepon pasien. -->
                                    <td>
                                        <?= htmlspecialchars($row['no_telepon']); ?>
                                    </td>

                                    <!-- Menampilkan jenis perawatan yang dijalani pasien. -->
                                    <td>
                                        <?= htmlspecialchars($row['jenis_perawatan']); ?>
                                    </td>

                                    <!-- Menampilkan status aktif atau tidak aktif pasien. -->
                                    <td>

                                        <!-- Class CSS dibuat berdasarkan status pasien.
                                             Contohnya status-pasien-aktif atau status-pasien-tidak_aktif.
                                             Tulisan status_tampil ditampilkan sebagai label status. -->
                                        <span class="patient-status status-pasien-<?= htmlspecialchars($status); ?>">
                                            <?= htmlspecialchars($status_tampil); ?>
                                        </span>

                                        <!-- Jika status pasien tidak aktif, tampilkan keterangan tambahan. -->
                                        <?php if ($status === 'tidak_aktif') { ?>
                                            <small class="patient-inactive-message">
                                                Pasien sudah tidak aktif.
                                            </small>
                                        <?php } ?>

                                    </td>

                                    <!-- Kolom aksi untuk melakukan pengelolaan data pasien. -->
                                    <td class="patient-actions">

                                        <!-- Tombol Edit mengarah ke halaman edit.php.
                                             ID pasien dikirim melalui URL menggunakan metode GET.
                                             (int) digunakan untuk memastikan ID berupa angka. -->
                                        <a
                                            href="edit.php?id=<?= (int) $row['id_pasien']; ?>"
                                            class="patient-edit-button">
                                            Edit
                                        </a>

                                    </td>

                                </tr>

                            <!-- Mengulang proses selama masih ada data pasien. -->
                            <?php } ?>

                        <!-- Jika jumlah data pasien lebih dari 0, bagian di atas dijalankan. -->
                        <?php } else { ?>

                            <!-- Jika belum ada data pasien, tampilkan pesan pada tabel.
                                 colspan="8" membuat pesan memenuhi delapan kolom tabel. -->
                            <tr>
                                <td colspan="8" class="admin-empty">
                                    Belum ada data pasien.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- FOOTER: Menampilkan informasi hak cipta dan tahun saat ini. -->
        <footer class="admin-footer">

            <!-- date('Y') mengambil tahun sekarang secara otomatis. -->
            © <?= date('Y'); ?> Innovation Dental Care Pontianak

        </footer>

    </main>

</div>

</body>
</html>