
<?php
// Memulai session untuk menyimpan dan mengakses informasi pengguna.
session_start();

// Memeriksa apakah pengguna sudah login dan memiliki role admin.
// Jika tidak memenuhi syarat, arahkan ke halaman login.
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit; // Menghentikan eksekusi kode.
}

// Memanggil file koneksi database.
require_once __DIR__ . "/../../config/database.php";

// Memeriksa apakah parameter ID jadwal tersedia dan berupa angka.
// ID digunakan untuk menentukan jadwal yang akan diedit.
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

// Mengubah ID dari URL menjadi integer untuk menghindari input selain angka.
$id_jadwal = (int) $_GET['id'];

// Menyiapkan variabel untuk menyimpan pesan kesalahan.
$pesan = "";

// Mengambil data jadwal berdasarkan ID yang dipilih.
// JOIN digunakan untuk menggabungkan data dari beberapa tabel:
// jadwal_kontrol, pasien, users, dan dokter.
$query = mysqli_query($conn, "
    SELECT
        jadwal_kontrol.*,
        users.nama_lengkap,
        dokter.nama_dokter
    FROM jadwal_kontrol
    JOIN pasien ON jadwal_kontrol.id_pasien = pasien.id_pasien
    JOIN users ON pasien.id_user = users.id_user
    JOIN dokter ON jadwal_kontrol.id_dokter = dokter.id_dokter
    WHERE jadwal_kontrol.id_jadwal = $id_jadwal
");

// Memeriksa apakah query gagal atau data jadwal tidak ditemukan.
if (!$query || mysqli_num_rows($query) == 0) {
    die("Jadwal kontrol tidak ditemukan.");
}

// Mengambil satu baris data jadwal dalam bentuk array asosiatif.
$data = mysqli_fetch_assoc($query);

// Menyiapkan array untuk menyimpan nama dokter berdasarkan hari praktik.
$dokter_per_hari = [];

// Mengambil nama dan hari praktik dokter yang statusnya aktif.
$query_dokter = mysqli_query($conn, "
    SELECT nama_dokter, hari_praktik
    FROM dokter
    WHERE status_dokter = 'aktif'
");

// Mengambil data dokter satu per satu.
// Nama dokter disimpan ke array berdasarkan hari praktiknya.
while ($dokter = mysqli_fetch_assoc($query_dokter)) {
    $dokter_per_hari[$dokter['hari_praktik']] = $dokter['nama_dokter'];
}

// Memeriksa apakah halaman menerima data melalui metode POST.
// POST terjadi ketika tombol simpan ditekan.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil nilai tanggal dan jam yang dikirim melalui formulir.
    // Operator ?? memberikan nilai kosong jika input belum tersedia.
    $tanggal = $_POST['tanggal_kontrol'] ?? "";
    $jam_mulai = $_POST['jam_mulai'] ?? "";
    $jam_selesai = $_POST['jam_selesai'] ?? "";

    // Membuat array untuk mengubah angka hari menjadi nama hari.
    // Angka 1 adalah Senin dan angka 7 adalah Minggu.
    $hari = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu'
    ];

    // Memeriksa apakah tanggal sesuai format Y-m-d.
    // Tanda ! membuat waktu diatur ke awal hari.
    $tanggal_obj = DateTime::createFromFormat('!Y-m-d', $tanggal);

    // Memeriksa apakah format jam mulai dan jam selesai adalah HH:MM.
    // preg_match digunakan untuk mencocokkan data dengan pola tertentu.
    $format_jam_valid =
        preg_match('/^\d{2}:\d{2}$/', $jam_mulai) &&
        preg_match('/^\d{2}:\d{2}$/', $jam_selesai);

    // Memeriksa apakah semua kolom sudah diisi.
    if ($tanggal === "" || $jam_mulai === "" || $jam_selesai === "") {
        $pesan = "Semua kolom wajib diisi.";

    // Memeriksa apakah tanggal benar-benar valid dan formatnya sesuai.
    } elseif (
        !$tanggal_obj ||
        $tanggal_obj->format('Y-m-d') !== $tanggal
    ) {
        $pesan = "Tanggal tidak valid.";

    // Memastikan tanggal kontrol tidak boleh sebelum tanggal hari ini.
    } elseif ($tanggal < date('Y-m-d')) {
        $pesan = "Tanggal kontrol tidak boleh sebelum hari ini.";

    } else {

        // Mengambil angka hari dari tanggal.
        // Format N menghasilkan angka 1 sampai 7.
        // Angka tersebut kemudian diubah menjadi nama hari menggunakan array $hari.
        $nama_hari = $hari[(int) $tanggal_obj->format('N')];

        // Memeriksa apakah tanggal kontrol jatuh pada hari Minggu.
        // Klinik tidak beroperasi pada hari Minggu.
        if ($nama_hari === 'Minggu') {
            $pesan = "Klinik tutup pada hari Minggu.";

        // Memeriksa format jam dan batas jam operasional klinik.
        // Jam mulai tidak boleh sebelum 18.00.
        // Jam selesai tidak boleh setelah 21.00.
        // Jam selesai harus lebih besar dari jam mulai.
        } elseif (
            !$format_jam_valid ||
            $jam_mulai < '18:00' ||
            $jam_selesai > '21:00' ||
            $jam_mulai >= $jam_selesai
        ) {
            $pesan = "Jam kontrol harus antara 18.00 sampai 21.00 dan jam selesai harus setelah jam mulai.";

        } else {

            // Mencari ID dokter yang aktif berdasarkan hari praktik.
            // Tanda ? merupakan placeholder untuk prepared statement.
            $stmt_dokter = mysqli_prepare($conn, "
                SELECT id_dokter
                FROM dokter
                WHERE hari_praktik = ?
                AND status_dokter = 'aktif'
                LIMIT 1
            ");

            // Mengisi placeholder ? dengan nilai nama hari.
            // Huruf s berarti data yang dikirim bertipe string.
            mysqli_stmt_bind_param($stmt_dokter, "s", $nama_hari);

            // Menjalankan query pencarian dokter.
            mysqli_stmt_execute($stmt_dokter);

            // Mengambil hasil query yang sudah dijalankan.
            $hasil_dokter = mysqli_stmt_get_result($stmt_dokter);

            // Mengambil satu baris hasil pencarian dokter.
            $data_dokter = mysqli_fetch_assoc($hasil_dokter);

            // Memeriksa apakah ada dokter aktif pada hari tersebut.
            if (!$data_dokter) {
                $pesan = "Dokter tidak tersedia pada hari tersebut.";

            } else {

                // Mengambil ID dokter dan mengubahnya menjadi integer.
                $id_dokter = (int) $data_dokter['id_dokter'];

                // Membuat query UPDATE untuk memperbarui jadwal kontrol.
                // Data yang diperbarui adalah dokter, tanggal, jam mulai, dan jam selesai.
                $stmt_update = mysqli_prepare($conn, "
                    UPDATE jadwal_kontrol
                    SET
                        id_dokter = ?,
                        tanggal_kontrol = ?,
                        jam_mulai = ?,
                        jam_selesai = ?
                    WHERE id_jadwal = ?
                ");

                // Menghubungkan nilai input dengan placeholder pada query UPDATE.
                // i = integer, s = string.
                mysqli_stmt_bind_param(
                    $stmt_update,
                    "isssi",
                    $id_dokter,
                    $tanggal,
                    $jam_mulai,
                    $jam_selesai,
                    $id_jadwal
                );

                // Menjalankan query untuk menyimpan perubahan jadwal.
                if (mysqli_stmt_execute($stmt_update)) {

                    // Jika berhasil, tampilkan pesan dan arahkan kembali ke halaman daftar jadwal.
                    echo "<script>
                        alert('Jadwal kontrol berhasil diperbarui!');
                        window.location.href = 'index.php';
                    </script>";
                    exit;

                } else {

                    // Jika gagal, tampilkan pesan kesalahan database.
                    $pesan = "Gagal memperbarui jadwal: " . mysqli_error($conn);
                }
            }
        }
    }

    // Memperbarui data yang ditampilkan pada formulir.
    // Tujuannya agar input yang sudah dimasukkan tidak hilang
    // ketika terjadi kesalahan validasi.
    $data['tanggal_kontrol'] = $tanggal;
    $data['jam_mulai'] = $jam_mulai;
    $data['jam_selesai'] = $jam_selesai;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Mengatur karakter agar teks dapat ditampilkan dengan benar. -->
    <meta charset="UTF-8">

    <!-- Membuat tampilan menyesuaikan ukuran layar perangkat. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul halaman yang tampil pada tab browser. -->
    <title>Edit Jadwal Kontrol - Innovation Dental Care</title>

    <!-- Menghubungkan Google Fonts untuk menggunakan font Poppins. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Menghubungkan file CSS utama website. -->
    <link rel="stylesheet" href="/innovation_dental_care/assets/css/style.css?v=3">

    <!-- CSS internal untuk mengatur tampilan khusus halaman edit jadwal. -->
    <style>
        /* Membuat kotak utama formulir dengan latar putih, sudut membulat, dan bayangan. */
        .schedule-form-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(70, 100, 130, 0.06);
        }

        /* Memberikan jarak pada bagian judul formulir. */
        .schedule-form-heading {
            margin-bottom: 25px;
        }

        /* Mengatur warna, ukuran, dan jarak judul formulir. */
        .schedule-form-heading h3 {
            color: #34445c;
            font-size: 17px;
            margin-bottom: 6px;
        }

        /* Mengatur tampilan teks penjelasan formulir. */
        .schedule-form-heading p {
            color: #8a98a9;
            font-size: 11px;
        }

        /* Mengatur kotak informasi pasien dan jam operasional. */
        .schedule-info {
            background: linear-gradient(115deg, #e5f1ff, #e4f7ed);
            border: 1px solid #dceee9;
            border-radius: 13px;
            padding: 15px 18px;
            margin-bottom: 25px;
            color: #597b83;
            font-size: 11px;
            line-height: 1.8;
        }

        /* Memberikan warna khusus pada teks tebal di kotak informasi. */
        .schedule-info strong {
            color: #477c80;
        }

        /* Mengatur tampilan kotak pesan kesalahan. */
        .schedule-error {
            background: #fff0f2;
            color: #c66c80;
            border: 1px solid #f8dce3;
            padding: 13px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 12px;
        }

        /* Memberikan jarak antar kelompok input formulir. */
        .schedule-form-group {
            margin-bottom: 20px;
        }

        /* Mengatur tampilan label pada setiap input. */
        .schedule-form-group label {
            display: block;
            color: #526176;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        /* Mengatur ukuran, warna, garis tepi, dan font input. */
        .schedule-form-group input {
            display: block;
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #e2eaf0;
            border-radius: 11px;
            background: #fbfdff;
            color: #526176;
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            outline: none;
            box-sizing: border-box;
            transition: 0.25s;
        }

        /* Memberikan efek ketika input sedang dipilih atau diklik. */
        .schedule-form-group input:focus {
            border-color: #91c9d6;
            box-shadow: 0 0 0 3px rgba(145, 201, 214, 0.15);
        }

        /* Mengatur tampilan input yang hanya bisa dibaca dan tidak bisa diedit. */
        .schedule-form-group input[readonly] {
            background: #f4f9f8;
            color: #568b84;
            font-weight: 600;
            cursor: default;
        }

        /* Mengatur posisi dan jarak tombol formulir. */
        .schedule-form-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
            flex-wrap: wrap;
        }

        /* Memberikan pengaturan dasar untuk tombol simpan dan kembali. */
        .schedule-save-button,
        .schedule-back-button {
            display: inline-block;
            padding: 12px 22px;
            border: none;
            border-radius: 11px;
            font-family: 'Poppins', sans-serif;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.25s;
        }

        /* Mengatur warna dan bayangan tombol simpan. */
        .schedule-save-button {
            background: linear-gradient(120deg, #80bce2, #83d2b2);
            color: white;
            box-shadow: 0 5px 12px rgba(100, 170, 180, 0.15);
        }

        /* Memberikan efek tombol simpan ketika kursor diarahkan ke tombol. */
        .schedule-save-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(100, 170, 180, 0.25);
        }

        /* Mengatur warna tombol kembali. */
        .schedule-back-button {
            background: #f0f3f7;
            color: #758397;
        }

        /* Mengubah warna tombol kembali ketika kursor diarahkan ke tombol. */
        .schedule-back-button:hover {
            background: #e5eaf0;
        }

        /* Mengatur tampilan formulir ketika dibuka melalui layar berukuran kecil. */
        @media (max-width: 768px) {

            /* Mengurangi padding kotak formulir pada layar kecil. */
            .schedule-form-card {
                padding: 20px;
            }

            /* Menyusun tombol secara vertikal pada layar kecil. */
            .schedule-form-actions {
                flex-direction: column;
            }

            /* Membuat tombol memenuhi lebar kotak formulir. */
            .schedule-save-button,
            .schedule-back-button {
                width: 100%;
                text-align: center;
                box-sizing: border-box;
            }
        }
    </style>
</head>

<!-- Memberikan class admin-page untuk menerapkan desain khusus halaman admin. -->
<body class="admin-page">

<!-- Pembungkus utama seluruh tampilan dashboard admin. -->
<div class="admin-layout">

    <!-- SIDEBAR: Bagian navigasi di sebelah kiri halaman. -->
    <aside class="admin-sidebar">

        <!-- Logo dan nama klinik yang mengarah ke dashboard admin. -->
        <a href="../dashboard.php" class="admin-brand">
            <img src="../../assets/images/Logo-IDC.png" alt="Logo Klinik">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <!-- Judul kelompok menu navigasi. -->
        <div class="sidebar-label">MENU UTAMA</div>

        <!-- Daftar menu untuk berpindah ke halaman admin lainnya. -->
        <nav class="admin-menu">

            <!-- Menu dashboard admin. -->
            <a href="../dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <!-- Menu data pasien. -->
            <a href="../pasien/index.php">
                <span>♙</span> Data Pasien
            </a>

            <!-- Menu data dokter. -->
            <a href="../dokter/index.php">
                <span>✚</span> Data Dokter
            </a>

            <!-- Menu jadwal kontrol. Class active menandakan halaman yang sedang dibuka. -->
            <a href="index.php" class="active">
                <span>▣</span> Jadwal Kontrol
            </a>

            <!-- Menu pengajuan perubahan jadwal. -->
            <a href="../pengajuan/index.php">
                <span>↻</span> Pengajuan Perubahan
            </a>
        </nav>

        <!-- Bagian menu logout di bawah sidebar. -->
        <div class="sidebar-bottom">

            <!-- Mengarahkan ke proses logout setelah pengguna menyetujui konfirmasi. -->
            <a href="../../auth/logout.php"
               onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT: Bagian utama yang berisi konten halaman. -->
    <main class="admin-main">

        <!-- TOPBAR: Menampilkan judul halaman dan profil admin. -->
        <header class="admin-topbar">

            <div>
                <!-- Keterangan panel administrator. -->
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>

                <!-- Judul halaman. -->
                <h2>Edit Jadwal Kontrol</h2>
            </div>

            <!-- Informasi profil admin yang sedang login. -->
            <div class="admin-profile">
                <!-- Ikon profil admin. -->
                <div class="profile-icon">A</div>

                <div>
                    <!-- Menampilkan nama admin dari session. -->
                    <strong><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>

                    <!-- Menampilkan peran pengguna. -->
                    <small>Administrator</small>
                </div>
            </div>
        </header>

        <!-- WELCOME: Bagian pengenalan halaman edit jadwal. -->
        <section class="admin-welcome patient-welcome">
            <div>
                <span>PENGELOLAAN JADWAL KONTROL</span>
                <h1>Edit Jadwal Kontrol</h1>
                <p>Perbarui informasi jadwal kunjungan pasien Innovation Dental Care.</p>
            </div>

            <!-- Ikon dekorasi gigi. -->
            <div class="welcome-decoration">🦷</div>
        </section>

        <!-- FORM: Bagian formulir untuk mengedit jadwal kontrol. -->
        <section class="schedule-form-card">

            <div class="schedule-form-heading">
                <!-- Judul dan keterangan formulir. -->
                <h3>Form Edit Jadwal</h3>
                <p>Periksa dan sesuaikan informasi jadwal kontrol pasien.</p>
            </div>

            <!-- Menampilkan informasi pasien dan jam operasional klinik. -->
            <div class="schedule-info">
                <strong>Informasi Pasien</strong><br>

                <!-- Menampilkan nama pasien dari hasil query database. -->
                Nama pasien:
                <?= htmlspecialchars($data['nama_lengkap']); ?>

                <br>

                <!-- Menampilkan ketentuan hari dan jam operasional klinik. -->
                Klinik beroperasi Senin–Sabtu pukul 18.00–21.00 WIB.
                Dokter akan mengikuti hari praktik berdasarkan tanggal kontrol.
            </div>

            <!-- Jika terdapat pesan kesalahan, tampilkan pesan tersebut. -->
            <?php if ($pesan !== "") : ?>
                <div class="schedule-error">
                    <?= htmlspecialchars($pesan); ?>
                </div>
            <?php endif; ?>

            <!-- Form menggunakan POST untuk mengirim data perubahan jadwal ke server. -->
            <form method="POST">

                <!-- Input tanggal kontrol. -->
                <div class="schedule-form-group">
                    <label for="tanggal_kontrol">Tanggal Kontrol</label>

                    <!-- Mengisi tanggal dengan data lama.
                         min membatasi pilihan tanggal agar tidak sebelum hari ini.
                         required membuat input wajib diisi. -->
                    <input
                        type="date"
                        name="tanggal_kontrol"
                        id="tanggal_kontrol"
                        value="<?= htmlspecialchars($data['tanggal_kontrol']); ?>"
                        min="<?= date('Y-m-d'); ?>"
                        required>
                </div>

                <!-- Input nama dokter yang bertugas. -->
                <div class="schedule-form-group">
                    <label for="nama_dokter">Dokter yang Bertugas</label>

                    <!-- readonly membuat nama dokter hanya bisa dilihat, tidak diedit langsung.
                         Nama dokter akan disesuaikan otomatis berdasarkan tanggal kontrol. -->
                    <input
                        type="text"
                        id="nama_dokter"
                        value="<?= htmlspecialchars($data['nama_dokter']); ?>"
                        readonly>
                </div>

                <!-- Input jam mulai kontrol. -->
                <div class="schedule-form-group">
                    <label for="jam_mulai">Jam Mulai Kunjungan</label>

                    <!-- Menampilkan jam mulai sebelumnya.
                         substr mengambil lima karakter pertama, yaitu HH:MM.
                         min dan max membatasi pilihan jam pada 18.00 sampai 21.00. -->
                    <input
                        type="time"
                        name="jam_mulai"
                        id="jam_mulai"
                        value="<?= htmlspecialchars(substr($data['jam_mulai'], 0, 5)); ?>"
                        min="18:00"
                        max="21:00"
                        required>
                </div>

                <!-- Input jam selesai kontrol. -->
                <div class="schedule-form-group">
                    <label for="jam_selesai">Jam Selesai Kunjungan</label>

                    <!-- Menampilkan jam selesai sebelumnya dengan format HH:MM. -->
                    <input
                        type="time"
                        name="jam_selesai"
                        id="jam_selesai"
                        value="<?= htmlspecialchars(substr($data['jam_selesai'], 0, 5)); ?>"
                        min="18:00"
                        max="21:00"
                        required>
                </div>

                <!-- Tombol untuk menyimpan perubahan atau kembali ke daftar jadwal. -->
                <div class="schedule-form-actions">

                    <!-- Tombol submit mengirimkan data formulir menggunakan POST. -->
                    <button type="submit" class="schedule-save-button">
                        Simpan Perubahan
                    </button>

                    <!-- Tombol kembali ke halaman daftar jadwal tanpa menyimpan perubahan. -->
                    <a href="index.php" class="schedule-back-button">
                        Kembali
                    </a>
                </div>

            </form>

        </section>

        <!-- FOOTER: Menampilkan informasi hak cipta dan tahun saat ini. -->
        <footer class="admin-footer">
            © <?= date('Y'); ?> Innovation Dental Care Pontianak
        </footer>

    </main>

</div>

<!-- JAVASCRIPT: Mengatur perubahan nama dokter secara otomatis berdasarkan tanggal. -->
<script>

    // Mengubah array PHP $dokter_per_hari menjadi objek JavaScript.
    // JSON_HEX digunakan untuk mengamankan karakter khusus saat dimasukkan ke JavaScript.
    const dokterPerHari = <?= json_encode(
        $dokter_per_hari,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ); ?>;

    // Mengambil elemen input tanggal dan input nama dokter dari HTML.
    const inputTanggal = document.getElementById('tanggal_kontrol');
    const inputDokter = document.getElementById('nama_dokter');

    // Membuat fungsi untuk menampilkan nama dokter berdasarkan tanggal yang dipilih.
    function tampilkanDokter() {

        // Jika tanggal belum dipilih, kosongkan nama dokter.
        if (!inputTanggal.value) {
            inputDokter.value = "";
            return;
        }

        // Mengubah nilai tanggal menjadi objek Date.
        // T00:00:00 memastikan waktu menggunakan awal hari.
        const tanggal = new Date(inputTanggal.value + 'T00:00:00');

        // Membuat array nama hari sesuai hasil getDay().
        // getDay() menghasilkan angka 0 untuk Minggu sampai 6 untuk Sabtu.
        const hari = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu'
        ];

        // Mengambil nama hari berdasarkan tanggal yang dipilih.
        const namaHari = hari[tanggal.getDay()];

        // Jika hari Minggu, tampilkan informasi bahwa klinik tutup.
        if (namaHari === 'Minggu') {
            inputDokter.value = "Klinik tutup";

        } else {

            // Mengambil nama dokter berdasarkan hari praktik dari objek dokterPerHari.
            // Jika tidak ada dokter, tampilkan pesan dokter tidak tersedia.
            inputDokter.value =
                dokterPerHari[namaHari] || "Dokter tidak tersedia";
        }
    }

    // Menjalankan fungsi tampilkanDokter setiap kali tanggal diubah.
    inputTanggal.addEventListener('change', tampilkanDokter);

    // Menjalankan fungsi sekali saat halaman pertama kali dibuka
    // agar nama dokter langsung sesuai dengan tanggal yang sudah terisi.
    tampilkanDokter();

</script>

</body>
</html>