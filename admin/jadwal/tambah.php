<?php
// Memulai session agar data pengguna yang sedang login dapat digunakan.
session_start();

// Memastikan hanya admin yang bisa mengakses halaman ini.
// Jika pengguna belum login atau bukan admin, arahkan ke halaman login.
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit; // Menghentikan proses agar halaman tidak dilanjutkan.
}

// Menghubungkan halaman dengan database.
require_once __DIR__ . "/../../config/database.php";

// Mengambil daftar pasien aktif
// Membuat query untuk mengambil ID pasien dan nama lengkap pasien.
// INNER JOIN digunakan untuk menghubungkan tabel pasien dengan users.
$query_pasien = "SELECT
                    pasien.id_pasien,
                    users.nama_lengkap
                 FROM pasien
                 INNER JOIN users ON pasien.id_user = users.id_user
                 WHERE pasien.status_pasien = 'aktif'
                 ORDER BY users.nama_lengkap ASC";

// Menjalankan query untuk mengambil data pasien aktif.
$result_pasien = mysqli_query($conn, $query_pasien);

// Memeriksa apakah query pasien berhasil dijalankan.
if (!$result_pasien) {
    die("Gagal mengambil data pasien: " . mysqli_error($conn));
}

// Mengambil dokter aktif untuk pemilihan otomatis
// Membuat query untuk mengambil ID dokter, nama dokter, dan hari praktik.
// Hanya dokter dengan status aktif yang akan diambil.
$query_dokter = "SELECT id_dokter, nama_dokter, hari_praktik
                 FROM dokter
                 WHERE status_dokter = 'aktif'";

// Menjalankan query untuk mengambil data dokter aktif.
$result_dokter = mysqli_query($conn, $query_dokter);

// Memeriksa apakah query dokter berhasil dijalankan.
if (!$result_dokter) {
    die("Gagal mengambil data dokter: " . mysqli_error($conn));
}

// Membuat daftar dokter berdasarkan hari praktik
// Array ini digunakan untuk menyimpan informasi dokter berdasarkan hari praktiknya.
$dokter_per_hari = [];

// Mengambil setiap baris data dokter dari hasil query.
while ($dokter = mysqli_fetch_assoc($result_dokter)) {

    // Menjadikan hari praktik sebagai key atau indeks array.
    // ID dokter disimpan sebagai integer dan nama dokter disimpan sebagai string.
    $dokter_per_hari[$dokter['hari_praktik']] = [
        'id' => (int) $dokter['id_dokter'],
        'nama' => $dokter['nama_dokter']
    ];
}

// Menyiapkan variabel untuk menyimpan pesan kesalahan.
$pesan = "";

// Menyiapkan nilai awal untuk setiap input form.
// Nilai kosong berarti belum ada data yang dipilih.
$id_pasien = "";
$tanggal_kontrol = "";

// Menentukan nilai awal jam mulai dan jam selesai.
$jam_mulai = "18:00";
$jam_selesai = "21:00";

// Proses penyimpanan jadwal
// Memeriksa apakah form dikirim menggunakan metode POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Mengambil ID pasien dari form dan mengubahnya menjadi integer.
    // Jika tidak ada input, nilai awalnya adalah 0.
    $id_pasien = (int) ($_POST['id_pasien'] ?? 0);

    // Mengambil tanggal kontrol dari form.
    $tanggal_kontrol = $_POST['tanggal_kontrol'] ?? "";

    // Mengambil jam mulai dari form.
    $jam_mulai = $_POST['jam_mulai'] ?? "";

    // Mengambil jam selesai dari form.
    $jam_selesai = $_POST['jam_selesai'] ?? "";

    // Membuat array untuk menghubungkan angka hari dengan nama hari.
    // Angka 1 sampai 7 mengikuti format hari dari DateTime::format('N').
    $nama_hari = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu'
    ];

    // Memeriksa apakah semua data wajib sudah diisi.
    if (
        $id_pasien <= 0 ||
        $tanggal_kontrol === "" ||
        $jam_mulai === "" ||
        $jam_selesai === ""
    ) {
        // Jika ada data yang kosong atau ID pasien tidak valid, tampilkan pesan.
        $pesan = "Semua data wajib diisi.";
    } else {

        // Mengubah tanggal dari input menjadi objek DateTime.
        // Format !Y-m-d digunakan untuk memastikan format tahun-bulan-tanggal.
        $tanggal_obj = DateTime::createFromFormat(
            '!Y-m-d',
            $tanggal_kontrol
        );

        // Memeriksa apakah tanggal berhasil dibuat dan formatnya sesuai.
        if (
            !$tanggal_obj ||
            $tanggal_obj->format('Y-m-d') !== $tanggal_kontrol
        ) {
            // Jika format tanggal tidak valid, tampilkan pesan kesalahan.
            $pesan = "Tanggal kontrol tidak valid.";

        // Memastikan tanggal kontrol tidak lebih awal dari tanggal hari ini.
        } elseif ($tanggal_kontrol < date('Y-m-d')) {
            $pesan = "Tanggal kontrol tidak boleh sebelum hari ini.";
        } else {

            // Mengambil nama hari dari tanggal yang dipilih.
            // format('N') menghasilkan angka 1 untuk Senin sampai 7 untuk Minggu.
            // Angka tersebut digunakan sebagai indeks array nama_hari.
            $hari = $nama_hari[(int) $tanggal_obj->format('N')];

            // Memeriksa format dan rentang jam
            // preg_match() digunakan untuk memeriksa apakah format jam sesuai HH:MM.
            // Kedua input harus memiliki format dua digit jam dan dua digit menit.
            $format_jam_valid =
                preg_match('/^\d{2}:\d{2}$/', $jam_mulai) &&
                preg_match('/^\d{2}:\d{2}$/', $jam_selesai);

            // Memeriksa apakah tanggal yang dipilih adalah hari Minggu.
            if ($hari === 'Minggu') {
                // Klinik tidak beroperasi pada hari Minggu.
                $pesan = "Klinik tutup pada hari Minggu.";

            // Memeriksa apakah format jam valid dan berada dalam jam operasional.
            // Jam mulai tidak boleh sebelum 18:00.
            // Jam selesai tidak boleh setelah 21:00.
            // Jam mulai juga harus lebih kecil daripada jam selesai.
            } elseif (
                !$format_jam_valid ||
                $jam_mulai < '18:00' ||
                $jam_selesai > '21:00' ||
                $jam_mulai >= $jam_selesai
            ) {
                // Jika salah satu kondisi tidak terpenuhi, tampilkan pesan kesalahan.
                $pesan = "Rentang waktu harus berada antara pukul 18.00–21.00 dan jam selesai harus lebih besar dari jam mulai.";
            } else {

                // Memeriksa pasien aktif
                // Membuat prepared statement untuk mencari pasien berdasarkan ID.
                // Pasien harus memiliki status aktif.
                $cek_pasien = mysqli_prepare(
                    $conn,
                    "SELECT id_pasien
                     FROM pasien
                     WHERE id_pasien = ?
                     AND status_pasien = 'aktif'"
                );

                // Menghubungkan parameter ID pasien dengan query.
                // Huruf i menunjukkan bahwa parameter bertipe integer.
                mysqli_stmt_bind_param(
                    $cek_pasien,
                    "i",
                    $id_pasien
                );

                // Menjalankan query pemeriksaan pasien.
                mysqli_stmt_execute($cek_pasien);

                // Mengambil hasil query dalam bentuk result set.
                $hasil_pasien = mysqli_stmt_get_result($cek_pasien);

                // Memeriksa apakah pasien ditemukan.
                // Jika jumlah baris hasil query adalah 0, pasien tidak tersedia.
                if (mysqli_num_rows($hasil_pasien) === 0) {
                    $pesan = "Pasien tidak ditemukan atau sudah tidak aktif.";
                } else {

                    // Menentukan dokter otomatis berdasarkan hari
                    // Membuat prepared statement untuk mencari dokter yang praktik pada hari tersebut.
                    // LIMIT 1 membatasi hasil yang diambil menjadi satu dokter.
                    // Dokter juga harus memiliki status aktif.
                    $cek_dokter = mysqli_prepare(
                        $conn,
                        "SELECT id_dokter
                         FROM dokter
                         WHERE hari_praktik = ?
                         AND status_dokter = 'aktif'
                         LIMIT 1"
                    );

                    // Menghubungkan nama hari dengan parameter query.
                    // Huruf s menunjukkan bahwa parameter bertipe string.
                    mysqli_stmt_bind_param(
                        $cek_dokter,
                        "s",
                        $hari
                    );

                    // Menjalankan query pencarian dokter.
                    mysqli_stmt_execute($cek_dokter);

                    // Mengambil hasil query dokter.
                    $hasil_dokter = mysqli_stmt_get_result($cek_dokter);

                    // Mengambil satu baris data dokter dalam bentuk array asosiatif.
                    $data_dokter = mysqli_fetch_assoc($hasil_dokter);

                    // Memeriksa apakah dokter ditemukan untuk hari yang dipilih.
                    if (!$data_dokter) {
                        // Jika tidak ada dokter aktif, tampilkan pesan.
                        $pesan = "Dokter untuk hari tersebut belum tersedia.";
                    } else {

                        // Mengambil ID dokter dari hasil query dan mengubahnya menjadi integer.
                        $id_dokter = (int) $data_dokter['id_dokter'];

                        // Menyimpan jadwal kontrol
                        // Membuat query INSERT untuk menyimpan jadwal baru ke tabel jadwal_kontrol.
                        // Data yang disimpan meliputi pasien, dokter, tanggal, jam mulai, dan jam selesai.
                        $query_simpan = "INSERT INTO jadwal_kontrol
                                        (
                                            id_pasien,
                                            id_dokter,
                                            tanggal_kontrol,
                                            jam_mulai,
                                            jam_selesai
                                        )
                                        VALUES (?, ?, ?, ?, ?)";

                        // Menyiapkan query INSERT menggunakan prepared statement.
                        $stmt = mysqli_prepare(
                            $conn,
                            $query_simpan
                        );

                        // Menghubungkan lima parameter dengan query INSERT.
                        // i = integer, s = string.
                        // Dua parameter pertama berupa integer dan tiga berikutnya berupa string.
                        mysqli_stmt_bind_param(
                            $stmt,
                            "iisss",
                            $id_pasien,
                            $id_dokter,
                            $tanggal_kontrol,
                            $jam_mulai,
                            $jam_selesai
                        );

                        // Menjalankan query untuk menyimpan jadwal ke database.
                        if (mysqli_stmt_execute($stmt)) {

                            // Jika penyimpanan berhasil, tampilkan notifikasi menggunakan JavaScript.
                            // window.location.href digunakan untuk mengarahkan admin ke halaman daftar jadwal.
                            echo "<script>
                                alert('Jadwal kontrol berhasil ditambahkan!');
                                window.location.href = 'index.php';
                            </script>";

                            // Menghentikan proses setelah berhasil menyimpan dan mengarahkan halaman.
                            exit;
                        } else {
                            // Jika query gagal dijalankan, tampilkan pesan kesalahan.
                            $pesan = "Gagal menyimpan jadwal kontrol.";
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Menentukan karakter yang digunakan agar teks tampil dengan benar. -->
    <meta charset="UTF-8">

    <!-- Membuat tampilan halaman menyesuaikan ukuran layar perangkat. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Menentukan judul halaman pada tab browser. -->
    <title>Tambah Jadwal Kontrol - Innovation Dental Care</title>

    <!-- Menghubungkan Google Fonts untuk menggunakan jenis huruf Poppins. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Menghubungkan file CSS utama dari folder assets/css. -->
    <link rel="stylesheet" href="/innovation_dental_care/assets/css/style.css?v=3">

    <!-- CSS internal untuk mengatur tampilan khusus halaman tambah jadwal. -->
    <style>
        /* Mengatur tampilan card utama form jadwal. */
        .schedule-form-card {
            background: white; /* Memberikan warna latar putih. */
            border-radius: 20px; /* Membuat sudut card melengkung. */
            padding: 30px; /* Memberikan jarak antara isi dan tepi card. */
            box-shadow: 0 8px 25px rgba(70, 100, 130, 0.06); /* Memberikan bayangan halus. */
        }

        /* Mengatur jarak bagian judul form dengan bagian di bawahnya. */
        .schedule-form-heading {
            margin-bottom: 25px;
        }

        /* Mengatur tampilan judul form. */
        .schedule-form-heading h3 {
            color: #34445c; /* Mengatur warna teks. */
            font-size: 17px; /* Mengatur ukuran huruf. */
            margin-bottom: 6px; /* Memberikan jarak bawah. */
        }

        /* Mengatur tampilan deskripsi form. */
        .schedule-form-heading p {
            color: #8a98a9;
            font-size: 11px;
        }

        /* Mengatur kotak informasi jam operasional klinik. */
        .schedule-info {
            background: linear-gradient(115deg, #e5f1ff, #e4f7ed); /* Memberikan latar gradasi. */
            border: 1px solid #dceee9; /* Memberikan garis tepi. */
            border-radius: 13px; /* Membuat sudut melengkung. */
            padding: 15px 18px; /* Mengatur jarak isi kotak. */
            margin-bottom: 25px; /* Memberikan jarak bawah. */
            color: #597b83;
            font-size: 11px;
            line-height: 1.8; /* Mengatur jarak antarbaris teks. */
        }

        /* Mengatur warna teks tebal pada kotak informasi. */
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

        /* Mengatur jarak setiap kelompok input form. */
        .schedule-form-group {
            margin-bottom: 20px;
        }

        /* Mengatur tampilan label pada setiap input. */
        .schedule-form-group label {
            display: block; /* Membuat label berada pada baris tersendiri. */
            color: #526176;
            font-size: 12px;
            font-weight: 600; /* Membuat teks lebih tebal. */
            margin-bottom: 9px;
        }

        /* Mengatur tampilan input dan select pada form. */
        .schedule-form-group input,
        .schedule-form-group select {
            display: block;
            width: 100%; /* Membuat input memenuhi lebar container. */
            padding: 13px 15px;
            border: 1px solid #e2eaf0;
            border-radius: 11px;
            background: #fbfdff;
            color: #526176;
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            outline: none; /* Menghilangkan outline bawaan browser. */
            box-sizing: border-box; /* Memasukkan padding dan border ke perhitungan lebar. */
            transition: 0.25s; /* Membuat perubahan tampilan lebih halus. */
        }

        /* Mengatur tampilan input ketika sedang dipilih atau diklik. */
        .schedule-form-group input:focus,
        .schedule-form-group select:focus {
            border-color: #91c9d6;
            box-shadow: 0 0 0 3px rgba(145, 201, 214, 0.15);
        }

        /* Mengatur tampilan informasi dokter yang bertugas. */
        .schedule-doctor-info {
            background: linear-gradient(115deg, #f0f8ff, #eefaf3);
            border: 1px solid #e0eee9;
            color: #718b91;
            padding: 15px;
            border-radius: 12px;
            font-size: 11px;
            line-height: 1.7;
        }

        /* Mengatur teks nama dokter agar tampil sebagai blok tersendiri. */
        .schedule-doctor-info strong {
            display: block;
            color: #4c8e86;
            font-size: 13px;
            margin-top: 5px;
        }

        /* Mengatur posisi tombol simpan dan kembali. */
        .schedule-form-actions {
            display: flex; /* Menggunakan flexbox untuk menyusun tombol. */
            gap: 12px; /* Memberikan jarak antartombol. */
            margin-top: 28px;
            flex-wrap: wrap; /* Mengizinkan tombol turun ke baris berikutnya jika diperlukan. */
        }

        /* Mengatur tampilan dasar tombol simpan dan kembali. */
        .schedule-save-button,
        .schedule-back-button {
            display: inline-block;
            padding: 12px 22px;
            border: none;
            border-radius: 11px;
            font-family: 'Poppins', sans-serif;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none; /* Menghilangkan garis bawah pada tautan. */
            cursor: pointer; /* Mengubah kursor menjadi tangan saat diarahkan. */
            transition: 0.25s;
        }

        /* Mengatur tampilan khusus tombol simpan. */
        .schedule-save-button {
            background: linear-gradient(120deg, #80bce2, #83d2b2);
            color: white;
            box-shadow: 0 5px 12px rgba(100, 170, 180, 0.15);
        }

        /* Memberikan efek ketika kursor diarahkan ke tombol simpan. */
        .schedule-save-button:hover {
            transform: translateY(-2px); /* Menggeser tombol sedikit ke atas. */
            box-shadow: 0 6px 15px rgba(100, 170, 180, 0.25);
        }

        /* Mengatur tampilan khusus tombol kembali. */
        .schedule-back-button {
            background: #f0f3f7;
            color: #758397;
        }

        /* Mengubah warna latar tombol kembali ketika diarahkan kursor. */
        .schedule-back-button:hover {
            background: #e5eaf0;
        }

        /* Media query untuk mengatur tampilan ketika lebar layar maksimal 768 piksel. */
        @media (max-width: 768px) {

            /* Mengurangi padding card pada perangkat dengan layar kecil. */
            .schedule-form-card {
                padding: 20px;
            }

            /* Menyusun tombol secara vertikal pada layar kecil. */
            .schedule-form-actions {
                flex-direction: column;
            }

            /* Membuat tombol memenuhi lebar container pada layar kecil. */
            .schedule-save-button,
            .schedule-back-button {
                width: 100%;
                text-align: center;
                box-sizing: border-box;
            }
        }
    </style>
</head>

<!-- Menggunakan class admin-page untuk menerapkan tampilan khusus halaman admin. -->
<body class="admin-page">

<!-- Container utama yang membungkus sidebar dan konten halaman. -->
<div class="admin-layout">

    <!-- SIDEBAR -->
    <!-- Bagian navigasi samping untuk admin. -->
    <aside class="admin-sidebar">

        <!-- Logo dan nama klinik yang mengarah ke dashboard admin. -->
        <a href="../dashboard.php" class="admin-brand">
            <img src="../../assets/images/Logo-IDC.png" alt="Logo Klinik">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <!-- Label kelompok menu navigasi. -->
        <div class="sidebar-label">MENU UTAMA</div>

        <!-- Daftar navigasi halaman admin. -->
        <nav class="admin-menu">

            <!-- Menu menuju dashboard. -->
            <a href="../dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <!-- Menu menuju data pasien. -->
            <a href="../pasien/index.php">
                <span>♙</span> Data Pasien
            </a>

            <!-- Menu menuju data dokter. -->
            <a href="../dokter/index.php">
                <span>✚</span> Data Dokter
            </a>

            <!-- Menu menuju daftar jadwal kontrol.
                 Class active menunjukkan menu sedang dipilih. -->
            <a href="index.php" class="active">
                <span>▣</span> Jadwal Kontrol
            </a>

            <!-- Menu menuju pengajuan perubahan jadwal. -->
            <a href="../pengajuan/index.php">
                <span>↻</span> Pengajuan Perubahan
            </a>
        </nav>

        <!-- Bagian bawah sidebar untuk tombol logout. -->
        <div class="sidebar-bottom">

            <!-- Menu logout yang meminta konfirmasi sebelum pengguna keluar. -->
            <a href="../../auth/logout.php"
               onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <!-- Bagian utama halaman yang berisi informasi dan form. -->
    <main class="admin-main">

        <!-- Header halaman admin. -->
        <header class="admin-topbar">
            <div>
                <!-- Label panel administrator. -->
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>

                <!-- Judul halaman. -->
                <h2>Tambah Jadwal Kontrol</h2>
            </div>

            <!-- Menampilkan profil admin yang sedang login. -->
            <div class="admin-profile">
                <div class="profile-icon">A</div>
                <div>
                    <!-- Mengambil nama admin dari session dan mengamankan output HTML. -->
                    <strong><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>

                    <!-- Menampilkan peran pengguna. -->
                    <small>Administrator</small>
                </div>
            </div>
        </header>

        <!-- WELCOME -->
        <!-- Bagian sambutan yang menjelaskan fungsi halaman. -->
        <section class="admin-welcome patient-welcome">
            <div>
                <span>PENGELOLAAN JADWAL KONTROL</span>
                <h1>Tambah Jadwal Baru</h1>
                <p>Atur jadwal kunjungan kontrol pasien Innovation Dental Care.</p>
            </div>

            <!-- Dekorasi berupa emoji gigi. -->
            <div class="welcome-decoration">🦷</div>
        </section>

        <!-- FORM -->
        <!-- Card utama yang berisi form penambahan jadwal. -->
        <section class="schedule-form-card">

            <!-- Judul dan penjelasan form. -->
            <div class="schedule-form-heading">
                <h3>Form Tambah Jadwal</h3>
                <p>Lengkapi informasi berikut untuk membuat jadwal kontrol pasien.</p>
            </div>

            <!-- Menampilkan informasi jam operasional klinik. -->
            <div class="schedule-info">
                <strong>Informasi Jam Operasional Klinik</strong><br>
                Klinik beroperasi Senin–Sabtu pukul 18.00–21.00 WIB.
                Dokter akan ditentukan otomatis berdasarkan hari kontrol.
            </div>

            <!-- Memeriksa apakah terdapat pesan kesalahan dari proses PHP. -->
            <?php if ($pesan !== "") : ?>

                <!-- Menampilkan pesan kesalahan yang sudah diamankan dengan htmlspecialchars(). -->
                <div class="schedule-error">
                    <?= htmlspecialchars($pesan); ?>
                </div>
            <?php endif; ?>

            <!-- Form untuk mengirim data jadwal menggunakan metode POST. -->
            <form method="POST">

                <!-- Kelompok input untuk memilih pasien. -->
                <div class="schedule-form-group">
                    <label for="id_pasien">Nama Pasien</label>

                    <!-- Dropdown untuk memilih pasien aktif. -->
                    <select name="id_pasien" id="id_pasien" required>

                        <!-- Pilihan awal sebelum admin memilih pasien. -->
                        <option value="">-- Pilih Pasien --</option>

                        <!-- Mengambil setiap data pasien dari hasil query pasien. -->
                        <?php while ($pasien = mysqli_fetch_assoc($result_pasien)) : ?>

                            <!-- Menampilkan nama pasien.
                                 value berisi ID pasien yang akan dikirim ke PHP.
                                 selected digunakan untuk mempertahankan pilihan setelah form dikirim. -->
                            <option
                                value="<?= (int) $pasien['id_pasien']; ?>"
                                <?= $id_pasien == $pasien['id_pasien'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($pasien['nama_lengkap']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Kelompok input untuk memilih tanggal kontrol. -->
                <div class="schedule-form-group">
                    <label for="tanggal_kontrol">Tanggal Kontrol</label>

                    <!-- Input tanggal.
                         min membatasi tanggal paling awal yang dapat dipilih adalah hari ini.
                         value mempertahankan tanggal yang sebelumnya dimasukkan. -->
                    <input
                        type="date"
                        id="tanggal_kontrol"
                        name="tanggal_kontrol"
                        min="<?= date('Y-m-d'); ?>"
                        value="<?= htmlspecialchars($tanggal_kontrol); ?>"
                        required>
                </div>

                <!-- Bagian untuk menampilkan dokter yang bertugas secara otomatis. -->
                <div class="schedule-form-group">
                    <label>Dokter yang Bertugas</label>

                    <div class="schedule-doctor-info">
                        Dokter akan ditentukan otomatis berdasarkan tanggal kontrol.

                        <!-- JavaScript akan mengubah isi elemen ini berdasarkan tanggal pilihan. -->
                        <strong id="nama_dokter">Pilih tanggal kontrol terlebih dahulu.</strong>
                    </div>
                </div>

                <!-- Kelompok input untuk menentukan jam mulai kunjungan. -->
                <div class="schedule-form-group">
                    <label for="jam_mulai">Jam Mulai Kunjungan</label>

                    <!-- Input jam dengan batas minimal pukul 18:00 dan maksimal 21:00.
                         Nilai awal diambil dari variabel PHP jam_mulai. -->
                    <input
                        type="time"
                        id="jam_mulai"
                        name="jam_mulai"
                        min="18:00"
                        max="21:00"
                        value="<?= htmlspecialchars($jam_mulai); ?>"
                        required>
                </div>

                <!-- Kelompok input untuk menentukan jam selesai kunjungan. -->
                <div class="schedule-form-group">
                    <label for="jam_selesai">Jam Selesai Kunjungan</label>

                    <!-- Input jam selesai dengan batas operasional klinik.
                         Nilai awal diambil dari variabel PHP jam_selesai. -->
                    <input
                        type="time"
                        id="jam_selesai"
                        name="jam_selesai"
                        min="18:00"
                        max="21:00"
                        value="<?= htmlspecialchars($jam_selesai); ?>"
                        required>
                </div>

                <!-- Bagian tombol untuk menyimpan jadwal atau kembali ke daftar jadwal. -->
                <div class="schedule-form-actions">

                    <!-- Tombol submit untuk mengirim seluruh data form ke PHP. -->
                    <button type="submit" class="schedule-save-button">
                        Simpan Jadwal
                    </button>

                    <!-- Tautan untuk kembali ke halaman daftar jadwal. -->
                    <a href="index.php" class="schedule-back-button">
                        Kembali
                    </a>
                </div>

            </form>

        </section>

        <!-- Footer yang menampilkan tahun sekarang dan nama klinik. -->
        <footer class="admin-footer">
            © <?= date('Y'); ?> Innovation Dental Care Pontianak
        </footer>

    </main>

</div>

<!-- JavaScript untuk menampilkan dokter secara otomatis berdasarkan tanggal yang dipilih. -->
<script>
    // Daftar dokter dari database.
    // json_encode() mengubah array PHP menjadi format JSON agar bisa digunakan JavaScript.
    // JSON_HEX_* digunakan untuk mengubah karakter khusus menjadi bentuk yang aman.
    const dokterPerHari = <?= json_encode(
        $dokter_per_hari,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ); ?>;

    // Mengambil elemen input tanggal dari HTML berdasarkan ID-nya.
    const inputTanggal = document.getElementById('tanggal_kontrol');

    // Mengambil elemen HTML tempat nama dokter akan ditampilkan.
    const namaDokter = document.getElementById('nama_dokter');

    // Nama hari berdasarkan JavaScript.
    // Urutan dimulai dari Minggu karena getDay() menghasilkan 0 untuk Minggu.
    const namaHari = [
        'Minggu',
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu'
    ];

    // Membuat fungsi untuk menampilkan dokter berdasarkan tanggal kontrol.
    function tampilkanDokter() {

        // Mengambil tanggal yang dipilih admin dari input tanggal.
        const tanggal = inputTanggal.value;

        // Memeriksa apakah tanggal belum dipilih.
        if (!tanggal) {

            // Menampilkan petunjuk jika tanggal belum diisi.
            namaDokter.textContent = 'Pilih tanggal kontrol terlebih dahulu.';

            // Menghentikan fungsi agar proses berikutnya tidak dijalankan.
            return;
        }

        // Membuat objek Date dari tanggal yang dipilih.
        // T00:00:00 digunakan untuk menetapkan waktu tengah malam.
        const tanggalDipilih = new Date(tanggal + 'T00:00:00');

        // Mengambil angka hari menggunakan getDay(),
        // kemudian mencocokkannya dengan array namaHari.
        const hari = namaHari[tanggalDipilih.getDay()];

        // Memeriksa apakah tanggal yang dipilih adalah hari Minggu.
        if (hari === 'Minggu') {

            // Menampilkan informasi bahwa klinik tutup pada hari Minggu.
            namaDokter.textContent = 'Klinik tutup pada hari Minggu.';

            // Menghentikan fungsi.
            return;
        }

        // Mengambil informasi dokter dari array berdasarkan nama hari.
        const dokter = dokterPerHari[hari];

        // Memeriksa apakah dokter tersedia pada hari tersebut.
        if (dokter) {

            // Jika tersedia, tampilkan nama dokter dan hari praktiknya.
            namaDokter.textContent = dokter.nama + ' (' + hari + ')';
        } else {

            // Jika tidak tersedia, tampilkan informasi bahwa dokter belum tersedia.
            namaDokter.textContent = 'Dokter untuk hari tersebut belum tersedia.';
        }
    }

    // Menjalankan fungsi tampilkanDokter() setiap kali tanggal pada input berubah.
    inputTanggal.addEventListener('change', tampilkanDokter);

    // Menjalankan fungsi saat halaman pertama kali dibuka.
    // Tujuannya agar dokter langsung ditampilkan jika tanggal sudah terisi.
    tampilkanDokter();
</script>

</body>
</html>