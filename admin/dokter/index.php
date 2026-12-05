
<?php
// Memulai session agar data pengguna yang login bisa digunakan di halaman ini.
session_start();

// Mengecek apakah pengguna sudah login dan memiliki hak akses admin.
// Jika ID pengguna belum ada atau role bukan admin, pengguna diarahkan ke halaman login.
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");

    // Menghentikan proses agar pengguna tidak bisa mengakses halaman ini.
    exit;
}

// Memanggil file konfigurasi database untuk menghubungkan PHP dengan MySQL.
// __DIR__ menunjukkan lokasi folder file PHP saat ini.
// require_once memastikan file hanya dipanggil satu kali.
require_once __DIR__ . "/../../config/database.php";

// Membuat perintah SQL untuk mengambil seluruh data dari tabel dokter.
// ORDER BY FIELD digunakan untuk mengurutkan hari praktik sesuai urutan hari,
// mulai Senin sampai Sabtu.
$query = "SELECT * FROM dokter
          ORDER BY FIELD(hari_praktik,
          'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')";

// Menjalankan perintah SQL menggunakan koneksi database $conn.
// Hasil query disimpan ke dalam variabel $result.
$result = mysqli_query($conn, $query);

// Mengecek apakah query berhasil dijalankan.
// Jika gagal, program menampilkan pesan kesalahan database.
if (!$result) {
    die("Gagal mengambil data dokter: " . mysqli_error($conn));
}

// Menghitung jumlah seluruh data dokter yang berhasil diambil dari database.
$total_dokter = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Menentukan karakter agar teks dan simbol dapat ditampilkan dengan benar. -->
    <meta charset="UTF-8">

    <!-- Mengatur tampilan agar menyesuaikan ukuran layar perangkat. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Menentukan judul halaman yang tampil pada tab browser. -->
    <title>Data Dokter - Innovation Dental Care</title>

    <!-- Menghubungkan Google Fonts agar website menggunakan font Poppins. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Menghubungkan file CSS untuk mengatur tampilan dan desain halaman. -->
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<!-- Memberikan class admin-page untuk menerapkan desain khusus halaman admin. -->
<body class="admin-page">

<!-- Pembungkus utama seluruh tampilan dashboard admin. -->
<div class="admin-layout">

    <!-- SIDEBAR: Bagian menu navigasi di sebelah kiri halaman. -->
    <aside class="admin-sidebar">

        <!-- Logo dan nama klinik yang jika diklik mengarah ke dashboard admin. -->
        <a href="../dashboard.php" class="admin-brand">
            <img src="../../assets/images/Logo-IDC.png" alt="Logo Klinik">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <!-- Judul kelompok menu navigasi. -->
        <div class="sidebar-label">MENU UTAMA</div>

        <!-- Daftar menu untuk berpindah ke halaman admin lainnya. -->
        <nav class="admin-menu">

            <!-- Menu untuk membuka dashboard admin. -->
            <a href="../dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <!-- Menu untuk membuka halaman data pasien. -->
            <a href="../pasien/index.php">
                <span>♙</span> Data Pasien
            </a>

            <!-- Menu data dokter. Class active menandakan halaman yang sedang dibuka. -->
            <a href="index.php" class="active">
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

        <!-- Bagian menu logout yang terletak di bawah sidebar. -->
        <div class="sidebar-bottom">

            <!-- Mengarahkan pengguna ke proses logout.
                 JavaScript confirm meminta konfirmasi sebelum logout dilakukan. -->
            <a href="../../auth/logout.php"
               onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT: Bagian utama untuk menampilkan isi halaman admin. -->
    <main class="admin-main">

        <!-- TOPBAR: Bagian atas halaman yang menampilkan judul dan profil admin. -->
        <header class="admin-topbar">

            <div>
                <!-- Menampilkan keterangan bahwa halaman digunakan oleh administrator. -->
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>

                <!-- Judul halaman yang sedang dibuka. -->
                <h2>Data Dokter</h2>
            </div>

            <!-- Menampilkan informasi profil admin yang sedang login. -->
            <div class="admin-profile">

                <!-- Menampilkan huruf A sebagai ikon profil admin. -->
                <div class="profile-icon">A</div>

                <div>
                    <!-- Mengambil nama admin dari session.
                         Jika tidak tersedia, nama yang ditampilkan adalah Admin. -->
                    <strong><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>

                    <!-- Menampilkan keterangan peran pengguna. -->
                    <small>Administrator</small>
                </div>
            </div>
        </header>

        <!-- WELCOME: Bagian pengenalan halaman data dokter. -->
        <section class="admin-welcome patient-welcome">

            <div>
                <!-- Keterangan fungsi halaman. -->
                <span>PENGELOLAAN DATA DOKTER</span>

                <!-- Judul utama bagian pengenalan. -->
                <h1>Data Dokter Klinik</h1>

                <!-- Deskripsi informasi yang tersedia di halaman ini. -->
                <p>
                    Informasi dokter yang bertugas di Innovation Dental Care
                    beserta hari dan jam praktiknya.
                </p>
            </div>

            <!-- Dekorasi berupa ikon gigi. -->
            <div class="welcome-decoration">🦷</div>
        </section>

        <!-- TABEL DOKTER: Bagian untuk menampilkan data dokter dari database. -->
        <section class="admin-content-card">

            <div class="content-heading">

                <div>
                    <!-- Judul tabel data dokter. -->
                    <h3>Daftar Dokter</h3>

                    <!-- Menampilkan jumlah dokter yang terdaftar.
                         Nilainya diambil dari variabel $total_dokter. -->
                    <p>
                        Terdapat
                        <strong><?= $total_dokter; ?></strong>
                        dokter terdaftar.
                    </p>
                </div>
            </div>

            <!-- Pembungkus tabel agar tabel dapat menyesuaikan ukuran layar. -->
            <div class="admin-table-wrapper">

                <!-- Tabel untuk menampilkan daftar dokter. -->
                <table class="admin-table patient-table">

                    <!-- THEAD: Bagian kepala tabel yang berisi nama kolom. -->
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Dokter</th>
                            <th>Hari Praktik</th>
                            <th>Jam Mulai</th>
                            <th>Jam Selesai</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <!-- TBODY: Bagian isi tabel yang berisi data dokter. -->
                    <tbody>

                    <?php
                    // Membuat nomor urut dimulai dari angka 1.
                    $no = 1;

                    // Mengecek apakah terdapat data dokter di database.
                    if ($total_dokter > 0) {

                        // Mengambil data dokter satu per satu dalam bentuk array asosiatif.
                        // Perulangan terus berjalan selama masih ada data.
                        while ($row = mysqli_fetch_assoc($result)) {
                    ?>

                        <tr>
                            <!-- Menampilkan nomor urut dan menaikkannya setiap baris. -->
                            <td><?= $no++; ?></td>

                            <!-- Menampilkan nama dokter.
                                 htmlspecialchars membantu mengamankan output dari HTML. -->
                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['nama_dokter']); ?>
                                </strong>
                            </td>

                            <!-- Menampilkan hari praktik dokter. -->
                            <td>
                                <?= htmlspecialchars($row['hari_praktik']); ?>
                            </td>

                            <!-- Mengubah format jam mulai menjadi jam dan menit (HH:MM). -->
                            <td>
                                <?= date('H:i', strtotime($row['jam_mulai'])); ?> WIB
                            </td>

                            <!-- Mengubah format jam selesai menjadi jam dan menit (HH:MM). -->
                            <td>
                                <?= date('H:i', strtotime($row['jam_selesai'])); ?> WIB
                            </td>

                            <!-- Menampilkan status dokter.
                                 ucfirst membuat huruf pertama menjadi huruf kapital. -->
                            <td>
                                <span class="patient-status status-pasien-<?= htmlspecialchars($row['status_dokter']); ?>">
                                    <?= ucfirst(htmlspecialchars($row['status_dokter'])); ?>
                                </span>
                            </td>
                        </tr>

                    <?php
                        }

                    // Jika jumlah dokter tidak lebih dari 0, tampilkan pesan berikut.
                    } else {
                    ?>

                        <!-- Baris pemberitahuan ketika belum ada data dokter. -->
                        <tr>
                            <!-- colspan="6" membuat kolom pesan memenuhi enam kolom tabel. -->
                            <td colspan="6" class="admin-empty">
                                Belum ada data dokter.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>
                </table>

            </div>

        </section>

        <!-- FOOTER: Bagian bawah halaman yang menampilkan hak cipta. -->
        <footer class="admin-footer">

            <!-- date('Y') mengambil tahun saat ini secara otomatis. -->
            © <?= date('Y'); ?> Innovation Dental Care Pontianak

        </footer>

    </main>

</div>

</body>
</html>