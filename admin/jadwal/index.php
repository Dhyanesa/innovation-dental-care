<?php
// Memulai session agar data login admin dapat digunakan pada halaman ini.
session_start();

// Memastikan hanya admin yang bisa mengakses halaman.
// Jika ID user tidak tersedia atau role bukan admin, arahkan ke halaman login.
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit; // Menghentikan proses agar halaman tidak dilanjutkan.
}

// Memanggil file koneksi database agar variabel $conn dapat digunakan.
require_once __DIR__ . "/../../config/database.php";

// Menyiapkan variabel untuk menyimpan pesan dan jenis pesan.
$pesan = "";
$jenis_pesan = "";

// Membuat token keamanan CSRF jika belum tersedia di session.
// Token digunakan untuk memastikan permintaan POST berasal dari form yang sah.
if (empty($_SESSION['csrf_token'])) {
    // random_bytes(32) menghasilkan data acak sebanyak 32 byte.
    // bin2hex() mengubah data tersebut menjadi bentuk teks heksadesimal.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Memeriksa apakah halaman menerima data menggunakan metode POST.
// POST digunakan ketika admin menekan tombol Selesaikan.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil token CSRF dari form.
    // Jika tidak ditemukan, nilai default-nya adalah string kosong.
    $token = $_POST['csrf_token'] ?? '';

    // Mengambil ID jadwal dari form dan memastikan nilainya berupa bilangan bulat.
    $id_jadwal = filter_input(INPUT_POST, 'id_jadwal', FILTER_VALIDATE_INT);

    // Membandingkan token dari form dengan token yang tersimpan di session.
    // hash_equals() digunakan untuk membandingkan token secara aman.
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        // Jika token tidak cocok, tampilkan pesan kesalahan.
        $pesan = "Permintaan tidak valid.";
        $jenis_pesan = "error";

    // Memastikan ID jadwal yang diterima valid.
    } elseif (!$id_jadwal) {
        $pesan = "Data jadwal tidak valid.";
        $jenis_pesan = "error";

    } else {

        // Menyiapkan query UPDATE untuk mengubah status kontrol menjadi selesai.
        // Jadwal hanya bisa diselesaikan jika:
        // 1. ID jadwal sesuai.
        // 2. Status kontrol masih terjadwal.
        // 3. Pasien sudah mengonfirmasi kehadiran.
        // Tanda ? digunakan sebagai parameter untuk prepared statement.
        $stmt = mysqli_prepare($conn, "
            UPDATE jadwal_kontrol
            SET status_kontrol = 'selesai'
            WHERE id_jadwal = ?
            AND status_kontrol = 'terjadwal'
            AND status_konfirmasi = 'hadir'
        ");

        // Menghubungkan nilai ID jadwal dengan parameter query.
        // Huruf i menunjukkan bahwa parameter bertipe integer.
        mysqli_stmt_bind_param($stmt, "i", $id_jadwal);

        // Menjalankan query UPDATE yang sudah disiapkan.
        mysqli_stmt_execute($stmt);

        // Memeriksa apakah ada baris data yang berhasil diperbarui.
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            // Menutup prepared statement setelah query selesai.
            mysqli_stmt_close($stmt);

            // Mengarahkan kembali admin ke halaman daftar jadwal.
            // Parameter status digunakan untuk menampilkan pesan berhasil.
            header("Location: index.php?status=selesai");
            exit; // Menghentikan proses setelah redirect.
        } else {
            // Jika tidak ada data yang berubah, tampilkan pesan kesalahan.
            // Hal ini bisa terjadi jika pasien belum konfirmasi hadir
            // atau status jadwal bukan lagi terjadwal.
            $pesan = "Jadwal tidak dapat diselesaikan. Pastikan pasien sudah mengonfirmasi kehadiran dan jadwal masih terjadwal.";
            $jenis_pesan = "error";
        }

        // Menutup prepared statement untuk membebaskan sumber daya.
        mysqli_stmt_close($stmt);
    }
}

// Memeriksa apakah URL memiliki parameter status dengan nilai selesai.
// Parameter ini berasal dari proses redirect setelah kontrol berhasil diselesaikan.
if (isset($_GET['status']) && $_GET['status'] === 'selesai') {
    // Menampilkan pesan keberhasilan kepada admin.
    $pesan = "Kontrol pasien berhasil ditandai selesai.";
    $jenis_pesan = "success";
}

// Membuat query untuk mengambil seluruh data jadwal kontrol pasien.
// Data pasien dan dokter diambil menggunakan INNER JOIN.
$query = "SELECT
            jadwal_kontrol.id_jadwal,
            jadwal_kontrol.tanggal_kontrol,
            jadwal_kontrol.jam_mulai,
            jadwal_kontrol.jam_selesai,
            jadwal_kontrol.status_konfirmasi,
            jadwal_kontrol.status_kontrol,
            users.nama_lengkap,
            dokter.nama_dokter
          FROM jadwal_kontrol
          INNER JOIN pasien
            ON jadwal_kontrol.id_pasien = pasien.id_pasien
          INNER JOIN users
            ON pasien.id_user = users.id_user
          INNER JOIN dokter
            ON jadwal_kontrol.id_dokter = dokter.id_dokter
          ORDER BY jadwal_kontrol.tanggal_kontrol DESC,
                   jadwal_kontrol.jam_mulai ASC";

// Menjalankan query untuk mengambil data jadwal kontrol dari database.
$result = mysqli_query($conn, $query);

// Memeriksa apakah query berhasil dijalankan.
if (!$result) {
    // Jika gagal, hentikan program dan tampilkan pesan error database.
    die("Gagal mengambil data jadwal: " . mysqli_error($conn));
}

// Menghitung jumlah seluruh jadwal kontrol yang berhasil diambil.
$total_jadwal = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Menentukan karakter agar teks dapat menampilkan huruf dan simbol dengan benar. -->
    <meta charset="UTF-8">

    <!-- Mengatur tampilan halaman agar responsif pada berbagai ukuran layar. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Menentukan judul halaman yang muncul pada tab browser. -->
    <title>Jadwal Kontrol - Innovation Dental Care</title>

    <!-- Menghubungkan Google Fonts agar halaman menggunakan jenis huruf Poppins. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Menghubungkan file CSS eksternal untuk mengatur tampilan halaman. -->
    <link rel="stylesheet" href="/innovation_dental_care/assets/css/style.css?v=2">
</head>

<!-- Memberikan class admin-page agar halaman menggunakan styling khusus admin. -->
<body class="admin-page">

<!-- Container utama yang membungkus sidebar dan konten halaman. -->
<div class="admin-layout">

    <!-- Sidebar untuk menampilkan navigasi halaman admin. -->
    <aside class="admin-sidebar">

        <!-- Logo dan nama klinik yang juga menjadi tautan menuju dashboard. -->
        <a href="../dashboard.php" class="admin-brand">
            <img src="../../assets/images/Logo-IDC.png" alt="Logo Klinik">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <!-- Judul kelompok menu navigasi. -->
        <div class="sidebar-label">MENU UTAMA</div>

        <!-- Daftar menu navigasi admin. -->
        <nav class="admin-menu">

            <!-- Menu untuk membuka dashboard admin. -->
            <a href="../dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <!-- Menu untuk membuka halaman data pasien. -->
            <a href="../pasien/index.php">
                <span>♙</span> Data Pasien
            </a>

            <!-- Menu untuk membuka halaman data dokter. -->
            <a href="../dokter/index.php">
                <span>✚</span> Data Dokter
            </a>

            <!-- Menu jadwal kontrol yang diberi class active karena sedang dibuka. -->
            <a href="../jadwal/index.php" class="active">
                <span>▣</span> Jadwal Kontrol
            </a>

            <!-- Menu untuk membuka halaman pengajuan perubahan jadwal. -->
            <a href="../pengajuan/index.php">
                <span>↻</span> Pengajuan Perubahan
            </a>
        </nav>

        <!-- Bagian bawah sidebar yang berisi tombol logout. -->
        <div class="sidebar-bottom">

            <!-- Mengarahkan admin ke proses logout.
                 confirm() meminta konfirmasi sebelum logout dilakukan. -->
            <a href="../../auth/logout.php" onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- Bagian utama yang menampilkan isi halaman admin. -->
    <main class="admin-main">

        <!-- Header halaman yang berisi judul dan informasi profil admin. -->
        <header class="admin-topbar">

            <div>
                <!-- Label panel administrator. -->
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>

                <!-- Judul halaman. -->
                <h2>Jadwal Kontrol</h2>
            </div>

            <!-- Menampilkan informasi akun admin yang sedang login. -->
            <div class="admin-profile">

                <!-- Ikon profil menggunakan huruf A. -->
                <div class="profile-icon">A</div>

                <div>
                    <!-- Mengambil nama admin dari session.
                         htmlspecialchars() mengamankan teks sebelum ditampilkan. -->
                    <strong><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>

                    <!-- Menampilkan role pengguna. -->
                    <small>Administrator</small>
                </div>
            </div>

        </header>

        <!-- Bagian sambutan yang menjelaskan fungsi halaman jadwal kontrol. -->
        <section class="admin-welcome patient-welcome">
            <div>
                <span>PENGELOLAAN JADWAL KONTROL</span>
                <h1>Jadwal Kontrol Pasien</h1>
                <p>
                    Pantau jadwal kontrol, status konfirmasi kehadiran,
                    dan penyelesaian kontrol pasien dengan mudah.
                </p>
            </div>

            <!-- Dekorasi berupa emoji gigi. -->
            <div class="welcome-decoration">🦷</div>
        </section>

        <!-- Menampilkan pesan jika variabel pesan tidak kosong. -->
        <?php if ($pesan !== ""): ?>

            <!-- Class CSS ditentukan berdasarkan jenis pesan, misalnya success atau error. -->
            <div class="schedule-message <?= htmlspecialchars($jenis_pesan); ?>">

                <!-- Menampilkan isi pesan dengan htmlspecialchars() untuk keamanan. -->
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <!-- Card utama yang berisi tabel daftar jadwal kontrol pasien. -->
        <section class="admin-content-card">

            <!-- Bagian judul tabel dan tombol untuk menambahkan jadwal. -->
            <div class="content-heading">
                <div>
                    <h3>Daftar Jadwal Pasien</h3>
                    <p>
                        <!-- Menampilkan jumlah seluruh jadwal yang terdaftar. -->
                        Terdapat <strong><?= $total_jadwal; ?></strong>
                        jadwal kontrol terdaftar.
                    </p>
                </div>

                <!-- Tautan menuju halaman tambah jadwal kontrol. -->
                <a href="tambah.php" class="patient-add-button">
                    + Tambah Jadwal
                </a>
            </div>

            <!-- Wrapper tabel agar tabel dapat menyesuaikan ukuran layar. -->
            <div class="admin-table-wrapper">

                <!-- Tabel untuk menampilkan informasi jadwal kontrol pasien. -->
                <table class="admin-table patient-table">

                    <!-- Bagian kepala tabel yang berisi nama setiap kolom. -->
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pasien</th>
                            <th>Dokter</th>
                            <th>Tanggal Kontrol</th>
                            <th>Jam Mulai</th>
                            <th>Jam Selesai</th>
                            <th>Konfirmasi</th>
                            <th>Status Kontrol</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <!-- Bagian isi tabel yang menampilkan data dari database. -->
                    <tbody>

                    <?php
                    // Membuat nomor urut tabel dimulai dari angka 1.
                    $no = 1;

                    // Memeriksa apakah terdapat data jadwal kontrol.
                    if ($total_jadwal > 0) {

                        // Mengambil setiap baris hasil query dalam bentuk associative array.
                        while ($row = mysqli_fetch_assoc($result)) {

                            // Mengambil status konfirmasi pasien dari hasil query.
                            $status_konfirmasi = $row['status_konfirmasi'];

                            // Mengambil status kontrol pasien dari hasil query.
                            $status_kontrol = $row['status_kontrol'];

                            // Membuat nama class CSS berdasarkan status konfirmasi.
                            $class_konfirmasi = 'status-' . $status_konfirmasi;

                            // Membuat nama class CSS berdasarkan status kontrol.
                            $class_kontrol = 'status-' . $status_kontrol;
                    ?>

                        <!-- Menampilkan satu baris data jadwal kontrol. -->
                        <tr>

                            <!-- Menampilkan nomor urut dan menaikkannya untuk baris berikutnya. -->
                            <td><?= $no++; ?></td>

                            <!-- Menampilkan nama lengkap pasien. -->
                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['nama_lengkap']); ?>
                                </strong>
                            </td>

                            <!-- Menampilkan nama dokter yang menangani pasien. -->
                            <td>
                                <?= htmlspecialchars($row['nama_dokter']); ?>
                            </td>

                            <!-- Mengubah format tanggal database menjadi hari-bulan-tahun. -->
                            <td>
                                <?= date('d-m-Y', strtotime($row['tanggal_kontrol'])); ?>
                            </td>

                            <!-- Mengubah format jam mulai menjadi jam dan menit, lalu menambahkan WIB. -->
                            <td>
                                <?= date('H:i', strtotime($row['jam_mulai'])); ?> WIB
                            </td>

                            <!-- Mengubah format jam selesai menjadi jam dan menit, lalu menambahkan WIB. -->
                            <td>
                                <?= date('H:i', strtotime($row['jam_selesai'])); ?> WIB
                            </td>

                            <!-- Menampilkan status konfirmasi kehadiran pasien. -->
                            <td>

                                <!-- Class CSS dibuat berdasarkan status konfirmasi.
                                     ucwords() membuat huruf awal setiap kata menjadi kapital,
                                     sedangkan str_replace() mengganti underscore dengan spasi. -->
                                <span class="admin-status schedule-status <?= htmlspecialchars($class_konfirmasi); ?>">
                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $status_konfirmasi))); ?>
                                </span>
                            </td>

                            <!-- Menampilkan status penyelesaian kontrol pasien. -->
                            <td>
                                <span class="admin-status schedule-status <?= htmlspecialchars($class_kontrol); ?>">
                                    <?= htmlspecialchars(ucfirst($status_kontrol)); ?>
                                </span>
                            </td>

                            <!-- Kolom yang berisi tombol aksi untuk setiap jadwal. -->
                            <td class="schedule-actions">

                                <!-- Memeriksa apakah jadwal masih memiliki status terjadwal. -->
                                <?php if ($status_kontrol === 'terjadwal'): ?>

                                    <!-- Tombol untuk membuka halaman edit jadwal.
                                         ID jadwal dikirim melalui parameter GET. -->
                                    <a
                                        href="edit.php?id=<?= (int) $row['id_jadwal']; ?>"
                                        class="patient-edit-button">
                                        Edit
                                    </a>

                                    <!-- Tombol Selesaikan hanya ditampilkan jika pasien sudah mengonfirmasi hadir. -->
                                    <?php if ($status_konfirmasi === 'hadir'): ?>

                                        <!-- Form untuk mengirim ID jadwal dan token keamanan menggunakan POST.
                                             onsubmit menampilkan konfirmasi sebelum form dikirim. -->
                                        <form method="POST"
                                              class="schedule-finish-form"
                                              onsubmit="return confirm('Apakah pasien benar-benar sudah selesai melakukan kontrol?');">

                                            <!-- Input tersembunyi untuk mengirim token CSRF. -->
                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">

                                            <!-- Input tersembunyi untuk mengirim ID jadwal yang akan diselesaikan. -->
                                            <input type="hidden"
                                                   name="id_jadwal"
                                                   value="<?= (int) $row['id_jadwal']; ?>">

                                            <!-- Tombol untuk mengirim form dan menjalankan proses penyelesaian kontrol. -->
                                            <button type="submit" class="schedule-finish-button">
                                                Selesaikan
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                <!-- Jika status kontrol bukan terjadwal, tombol aksi tidak ditampilkan. -->
                                <?php else: ?>

                                    <span class="schedule-no-action">
                                        Tidak ada aksi
                                    </span>

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php
                        }
                    } else {
                    ?>

                        <!-- Ditampilkan jika belum ada data jadwal kontrol di database. -->
                        <tr>
                            <!-- colspan="9" membuat pesan memenuhi sembilan kolom tabel. -->
                            <td colspan="9" class="admin-empty">
                                Belum ada jadwal kontrol pasien.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Footer yang menampilkan tahun saat ini dan nama klinik. -->
        <footer class="admin-footer">
            © <?= date('Y'); ?> Innovation Dental Care Pontianak
        </footer>

    </main>

</div>

</body>
</html>