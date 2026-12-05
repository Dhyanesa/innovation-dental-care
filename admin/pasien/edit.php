<?php
// Memulai session agar data login admin dapat digunakan pada halaman ini.
session_start();

// Cek hak akses admin
// Memastikan hanya pengguna dengan role admin yang dapat membuka halaman edit pasien.
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    // Jika bukan admin atau belum login, arahkan ke halaman login.
    header("Location: ../../auth/login.php");
    exit; // Menghentikan proses halaman.
}

// Menghubungkan halaman dengan database.
require_once __DIR__ . "/../../config/database.php";

// Mengambil ID pasien dari URL menggunakan metode GET.
// Jika parameter id tidak tersedia, nilai default adalah 0.
// (int) digunakan untuk mengubah nilai menjadi bilangan bulat.
$id_pasien = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Memastikan ID pasien valid dan lebih besar dari 0.
if ($id_pasien <= 0) {
    // Jika ID tidak valid, kembali ke halaman daftar pasien.
    header("Location: index.php");
    exit;
}

// Mengambil data pasien dan akun pengguna
// Query JOIN digunakan untuk menggabungkan data dari tabel pasien dan users.
// Data yang diambil meliputi informasi pasien dan informasi akun pengguna.
$query = "SELECT
            pasien.*,
            users.id_user,
            users.nama_lengkap,
            users.username,
            users.email
          FROM pasien
          JOIN users ON pasien.id_user = users.id_user
          WHERE pasien.id_pasien = ?";

// Menyiapkan query menggunakan prepared statement.
// Tanda ? digunakan sebagai tempat parameter ID pasien.
$stmt = mysqli_prepare($conn, $query);

// Menghubungkan ID pasien ke parameter query.
// Huruf i menunjukkan bahwa parameter bertipe integer.
mysqli_stmt_bind_param($stmt, "i", $id_pasien);

// Menjalankan query untuk mengambil data pasien.
mysqli_stmt_execute($stmt);

// Mengambil hasil query dalam bentuk result set.
$result = mysqli_stmt_get_result($stmt);

// Mengambil satu baris data pasien dalam bentuk array asosiatif.
$pasien = mysqli_fetch_assoc($result);

// Memeriksa apakah data pasien berhasil ditemukan.
if (!$pasien) {
    // Jika data tidak ditemukan, tampilkan pesan dan hentikan proses.
    echo "Data pasien tidak ditemukan.";
    exit;
}

// Menyiapkan variabel untuk menyimpan pesan kesalahan.
$pesan = "";

// Membuat array berisi pilihan jenis perawatan yang tersedia pada form.
$pilihan_perawatan = [
    'Behel',
    'Kontrol Gigi',
    'Scaling',
    'Tambal Gigi'
];

// Memeriksa apakah jenis perawatan lama termasuk pilihan tersedia
// Mengambil jenis perawatan pasien yang tersimpan di database.
$jenis_lama = $pasien['jenis_perawatan'];

// Memeriksa apakah jenis perawatan lama terdapat dalam array pilihan.
// Parameter true membuat perbandingan dilakukan dengan memperhatikan tipe data.
if (in_array($jenis_lama, $pilihan_perawatan, true)) {

    // Jika ditemukan, gunakan jenis perawatan tersebut sebagai pilihan form.
    $jenis_perawatan_pilihan = $jenis_lama;

    // Kolom jenis perawatan lainnya dikosongkan.
    $jenis_perawatan_lainnya = '';
} else {

    // Jika jenis perawatan lama tidak termasuk pilihan yang tersedia,
    // dropdown akan memilih opsi Lainnya.
    $jenis_perawatan_pilihan = 'Lainnya';

    // Menyimpan jenis perawatan lama agar tetap ditampilkan pada kolom lainnya.
    $jenis_perawatan_lainnya = $jenis_lama;
}

// Memeriksa apakah form dikirim menggunakan metode POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Mengambil nama lengkap dari form dan menghapus spasi di awal serta akhir.
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');

    // Mengambil username dan menghapus spasi di awal serta akhir.
    $username = trim($_POST['username'] ?? '');

    // Mengambil email dan menghapus spasi di awal serta akhir.
    $email = trim($_POST['email'] ?? '');

    // Mengambil nomor telepon dan menghapus spasi di awal serta akhir.
    $no_telepon = trim($_POST['no_telepon'] ?? '');

    // Input password baru
    // Mengambil password baru dari form.
    // Jika tidak diisi, nilainya berupa string kosong.
    $password_baru = $_POST['password_baru'] ?? '';

    // Mengambil konfirmasi password baru dari form.
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    // Mengambil tanggal mulai perawatan.
    // Jika input kosong, nilai akan diatur menjadi null.
    $tanggal_mulai = !empty($_POST['tanggal_mulai_perawatan'])
        ? $_POST['tanggal_mulai_perawatan']
        : null;

    // Mengambil pilihan jenis perawatan dari dropdown.
    $jenis_perawatan_pilihan = $_POST['jenis_perawatan'] ?? '';

    // Mengambil jenis perawatan tambahan jika admin memilih Lainnya.
    // trim() menghapus spasi di awal dan akhir input.
    $jenis_perawatan_lainnya = trim($_POST['jenis_perawatan_lainnya'] ?? '');

    // Jika memilih Lainnya, gunakan isi kolom sendiri
    // Memeriksa apakah admin memilih pilihan Lainnya.
    if ($jenis_perawatan_pilihan === 'Lainnya') {

        // Jika memilih Lainnya, gunakan teks yang dimasukkan admin.
        $jenis_perawatan = $jenis_perawatan_lainnya;
    } else {

        // Jika memilih jenis perawatan yang tersedia,
        // gunakan nilai yang dipilih dari dropdown.
        $jenis_perawatan = $jenis_perawatan_pilihan;
    }

    // Mengambil status pasien dari form.
    $status_pasien = $_POST['status_pasien'] ?? '';

    // Validasi data
    // Memeriksa apakah nama, username, email, dan nomor telepon sudah diisi.
    if (
        $nama_lengkap === '' ||
        $username === '' ||
        $email === '' ||
        $no_telepon === ''
    ) {
        // Jika ada data wajib yang kosong, tampilkan pesan kesalahan.
        $pesan = "Semua data wajib diisi kecuali tanggal mulai perawatan.";

    // Memeriksa apakah nomor telepon terdiri dari 12 sampai 13 angka.
    // preg_match() mencocokkan input dengan pola yang ditentukan.
    // [0-9] berarti hanya angka 0 sampai 9.
    // {12,13} berarti jumlah angka minimal 12 dan maksimal 13.
    } elseif (!preg_match('/^[0-9]{12,13}$/', $no_telepon)) {
        $pesan = "Nomor HP harus terdiri dari 12 sampai 13 angka saja.";

    // Memeriksa apakah format email valid menggunakan filter_var().
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";

    // Memeriksa apakah salah satu kolom password diisi sementara kolom lainnya kosong.
    // Kedua kolom harus diisi bersama jika admin ingin mengganti password.
    } elseif (
        ($password_baru !== '' || $konfirmasi_password !== '') &&
        ($password_baru === '' || $konfirmasi_password === '')
    ) {
        $pesan = "Password baru dan konfirmasi password harus diisi.";

    // Memeriksa apakah password baru sama dengan konfirmasi password.
    } elseif (
        $password_baru !== '' &&
        $password_baru !== $konfirmasi_password
    ) {
        $pesan = "Password baru dan konfirmasi password tidak sama.";

    // Memeriksa panjang password baru.
    // strlen() digunakan untuk menghitung jumlah karakter.
    // Password minimal harus memiliki 8 karakter.
    } elseif (
        $password_baru !== '' &&
        strlen($password_baru) < 8
    ) {
        $pesan = "Password baru minimal harus 8 karakter.";

    // Memastikan jenis perawatan yang dipilih termasuk pilihan yang diperbolehkan.
    // array_merge() menggabungkan pilihan_perawatan dengan pilihan Lainnya.
    // in_array() memeriksa apakah nilai terdapat di dalam array.
    } elseif (
        !in_array($jenis_perawatan_pilihan, array_merge($pilihan_perawatan, ['Lainnya']), true)
    ) {
        $pesan = "Jenis perawatan tidak valid.";

    // Memastikan kolom jenis perawatan lainnya tidak kosong jika digunakan.
    } elseif ($jenis_perawatan === '') {
        $pesan = "Silakan isi jenis perawatan lainnya.";

    // Memastikan status pasien hanya boleh aktif atau tidak_aktif.
    } elseif (!in_array($status_pasien, ['aktif', 'tidak_aktif'], true)) {
        $pesan = "Status pasien tidak valid.";

    } else {

        // Mengecek username dan email agar tidak digunakan akun lain
        // Menyiapkan query untuk mencari username atau email yang sama.
        // id_user != ? digunakan agar akun pasien yang sedang diedit tidak dianggap duplikat.
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users
             WHERE (username = ? OR email = ?)
             AND id_user != ?"
        );

        // Menghubungkan tiga parameter ke query.
        // s = string untuk username.
        // s = string untuk email.
        // i = integer untuk ID pengguna.
        mysqli_stmt_bind_param(
            $cek,
            "ssi",
            $username,
            $email,
            $pasien['id_user']
        );

        // Menjalankan query pengecekan username dan email.
        mysqli_stmt_execute($cek);

        // Mengambil hasil query pengecekan.
        $hasil_cek = mysqli_stmt_get_result($cek);

        // Memeriksa apakah terdapat akun lain yang menggunakan username atau email tersebut.
        if (mysqli_num_rows($hasil_cek) > 0) {

            // Jika ditemukan duplikasi, tampilkan pesan kesalahan.
            $pesan = "Username atau email sudah digunakan pengguna lain.";

        } else {

            // Memulai transaksi database.
            // Transaksi digunakan agar beberapa perubahan data dapat diproses sebagai satu kesatuan.
            mysqli_begin_transaction($conn);

            // try digunakan untuk menjalankan proses pembaruan data.
            // Jika terjadi kesalahan, proses akan masuk ke bagian catch.
            try {

                // Memperbarui data akun pengguna
                // Menyiapkan query UPDATE untuk mengubah nama, username, dan email pada tabel users.
                $update_user = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET nama_lengkap = ?, username = ?, email = ?
                     WHERE id_user = ?"
                );

                // Menghubungkan data baru dengan parameter query.
                // s = string dan i = integer.
                mysqli_stmt_bind_param(
                    $update_user,
                    "sssi",
                    $nama_lengkap,
                    $username,
                    $email,
                    $pasien['id_user']
                );

                // Menjalankan query pembaruan data akun.
                if (!mysqli_stmt_execute($update_user)) {

                    // Jika gagal, lemparkan Exception agar ditangani oleh catch.
                    throw new Exception("Gagal memperbarui data akun.");
                }

                // Memperbarui password jika admin mengisi password baru
                // Jika password baru tidak kosong, sistem akan memproses perubahan password.
                if ($password_baru !== '') {

                    // Mengubah password menjadi hash menggunakan password_hash().
                    // PASSWORD_DEFAULT menggunakan algoritma hash bawaan PHP yang direkomendasikan.
                    // Password asli tidak disimpan langsung ke database.
                    $password_hash = password_hash(
                        $password_baru,
                        PASSWORD_DEFAULT
                    );

                    // Menyiapkan query untuk memperbarui password pada tabel users.
                    $update_password = mysqli_prepare(
                        $conn,
                        "UPDATE users
                         SET password = ?
                         WHERE id_user = ?"
                    );

                    // Menghubungkan password hash dan ID pengguna ke query.
                    // s = string dan i = integer.
                    mysqli_stmt_bind_param(
                        $update_password,
                        "si",
                        $password_hash,
                        $pasien['id_user']
                    );

                    // Menjalankan query pembaruan password.
                    if (!mysqli_stmt_execute($update_password)) {

                        // Jika gagal, lemparkan Exception.
                        throw new Exception("Gagal memperbarui password pasien.");
                    }
                }

                // Memperbarui data pasien
                // Menyiapkan query UPDATE untuk memperbarui informasi pada tabel pasien.
                $update_pasien = mysqli_prepare(
                    $conn,
                    "UPDATE pasien
                     SET no_telepon = ?,
                         tanggal_mulai_perawatan = ?,
                         jenis_perawatan = ?,
                         status_pasien = ?
                     WHERE id_pasien = ?"
                );

                // Menghubungkan lima data ke parameter query.
                // Empat parameter pertama berupa string dan parameter terakhir integer.
                mysqli_stmt_bind_param(
                    $update_pasien,
                    "ssssi",
                    $no_telepon,
                    $tanggal_mulai,
                    $jenis_perawatan,
                    $status_pasien,
                    $id_pasien
                );

                // Menjalankan query pembaruan data pasien.
                if (!mysqli_stmt_execute($update_pasien)) {

                    // Jika gagal, lemparkan Exception agar transaksi dibatalkan.
                    throw new Exception("Gagal memperbarui data pasien.");
                }

                // Menyimpan seluruh perubahan
                // Jika semua query berhasil, commit menyimpan seluruh perubahan ke database.
                mysqli_commit($conn);

                // Menampilkan notifikasi berhasil menggunakan JavaScript.
                // window.location.href mengarahkan admin kembali ke daftar pasien.
                echo "<script>
                    alert('Data pasien berhasil diperbarui!');
                    window.location.href = 'index.php';
                </script>";

                // Menghentikan proses setelah berhasil memperbarui data.
                exit;

            // Menangani kesalahan yang terjadi di dalam blok try.
            } catch (Exception $e) {

                // Membatalkan seluruh perubahan database yang belum di-commit.
                mysqli_rollback($conn);

                // Mengambil pesan kesalahan dari Exception.
                $pesan = $e->getMessage();
            }
        }
    }

    // Mempertahankan data input jika terjadi kesalahan
    // Mengisi kembali array pasien dengan nilai yang baru dimasukkan admin.
    // Tujuannya agar input tidak kembali kosong ketika validasi gagal.
    $pasien['nama_lengkap'] = $nama_lengkap;
    $pasien['username'] = $username;
    $pasien['email'] = $email;
    $pasien['no_telepon'] = $no_telepon;
    $pasien['tanggal_mulai_perawatan'] = $tanggal_mulai;
    $pasien['jenis_perawatan'] = $jenis_perawatan;
    $pasien['status_pasien'] = $status_pasien;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Mengatur karakter yang digunakan agar teks dapat ditampilkan dengan benar. -->
    <meta charset="UTF-8">

    <!-- Membuat halaman menyesuaikan ukuran layar perangkat. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul halaman yang tampil pada tab browser. -->
    <title>Edit Pasien - Innovation Dental Care</title>

    <!-- Menghubungkan Google Fonts untuk menggunakan jenis huruf Poppins. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Menghubungkan file CSS utama untuk mengatur tampilan website. -->
    <link rel="stylesheet" href="/innovation_dental_care/assets/css/style.css?v=2">

    <!-- CSS internal khusus untuk mengatur tampilan halaman edit pasien. -->
    <style>
        /* Mengatur lebar maksimal card form pasien. */
        .patient-form-card {
            max-width: 950px;
        }

        /* Memberikan jarak antara judul form dan bagian di bawahnya. */
        .patient-form-heading {
            margin-bottom: 25px;
        }

        /* Mengatur tampilan judul form. */
        .patient-form-heading h3 {
            color: #405b75;
            font-size: 17px;
            margin-bottom: 6px;
        }

        /* Mengatur tampilan teks penjelasan form. */
        .patient-form-heading p {
            color: #96a7b8;
            font-size: 11px;
            line-height: 1.7;
        }

        /* Membuat form menggunakan grid dengan dua kolom. */
        .patient-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px; /* Memberikan jarak antarkolom dan antarbaris. */
        }

        /* Mengatur susunan elemen pada setiap kelompok input. */
        .patient-form-group {
            display: flex;
            flex-direction: column; /* Menyusun label dan input secara vertikal. */
            gap: 9px;
        }

        /* Membuat kelompok input tertentu memenuhi seluruh lebar grid. */
        .patient-form-group.full-width {
            grid-column: 1 / -1;
        }

        /* Mengatur tampilan label input. */
        .patient-form-group label {
            color: #52677c;
            font-size: 12px;
            font-weight: 600;
        }

        /* Mengatur tampilan seluruh input dan dropdown. */
        .patient-form-group input,
        .patient-form-group select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dce8f0;
            border-radius: 11px;
            outline: none;
            background: #fbfdff;
            color: #45586c;
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            transition: 0.25s; /* Membuat perubahan tampilan lebih halus. */
        }

        /* Mengatur tampilan input ketika sedang aktif atau dipilih. */
        .patient-form-group input:focus,
        .patient-form-group select:focus {
            border-color: #86c7e9;
            background: white;
            box-shadow: 0 0 0 4px rgba(134, 199, 233, 0.15);
        }

        /* Mengatur kotak informasi tambahan pada form pasien. */
        .patient-form-info {
            background: linear-gradient(110deg, #edf8ff, #f0fbf8);
            border: 1px solid #e0f0f5;
            padding: 15px 17px;
            border-radius: 12px;
            margin-top: 25px;
            color: #62859b;
            font-size: 11px;
            line-height: 1.8;
        }

        /* Mengatur tampilan pesan kesalahan pada form. */
        .patient-form-error {
            background: #fff0f1;
            color: #c65e6b;
            border: 1px solid #f8d8dc;
            padding: 13px 16px;
            border-radius: 11px;
            font-size: 12px;
            margin-bottom: 22px;
        }

        /* Mengatur posisi tombol batal dan simpan perubahan. */
        .patient-form-actions {
            display: flex;
            justify-content: flex-end; /* Menempatkan tombol di sebelah kanan. */
            gap: 12px;
            margin-top: 25px;
        }

        /* Mengatur tampilan dasar tombol pada form. */
        .patient-btn {
            display: inline-block;
            padding: 11px 22px;
            border-radius: 11px;
            text-decoration: none;
            border: none;
            font-family: 'Poppins', sans-serif;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.25s;
        }

        /* Mengatur tampilan tombol simpan perubahan. */
        .patient-btn-save {
            background: linear-gradient(120deg, #80bce2, #83d2b2);
            color: white;
            box-shadow: 0 5px 12px rgba(100, 170, 180, 0.15);
        }

        /* Memberikan efek ketika tombol simpan diarahkan kursor. */
        .patient-btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(100, 170, 180, 0.25);
        }

        /* Mengatur tampilan tombol batal. */
        .patient-btn-cancel {
            background: #fff0f2;
            color: #c77c8c;
            border: 1px solid #f8dce2;
        }

        /* Memberikan efek ketika tombol batal diarahkan kursor. */
        .patient-btn-cancel:hover {
            background: #ffe4e9;
            transform: translateY(-2px);
        }

        /* Mengatur tampilan teks petunjuk kecil di bawah input. */
        .patient-form-hint {
            color: #96a7b8;
            font-size: 10px;
            line-height: 1.5;
        }

        /* Media query untuk mengatur tampilan pada layar maksimal 768 piksel. */
        @media (max-width: 768px) {

            /* Mengubah form menjadi satu kolom pada layar kecil. */
            .patient-form-grid {
                grid-template-columns: 1fr;
            }

            /* Mengembalikan kelompok full-width agar mengikuti satu kolom. */
            .patient-form-group.full-width {
                grid-column: auto;
            }

            /* Menyusun tombol secara vertikal pada layar kecil.
               column-reverse membuat tombol dengan urutan terbalik. */
            .patient-form-actions {
                flex-direction: column-reverse;
            }

            /* Membuat tombol memenuhi lebar container pada layar kecil. */
            .patient-btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<!-- Menggunakan class admin-page untuk menerapkan tampilan halaman admin. -->
<body class="admin-page">

<!-- Container utama yang membungkus sidebar dan konten halaman. -->
<div class="admin-layout">

    <!-- Sidebar navigasi admin. -->
    <aside class="admin-sidebar">

        <!-- Logo dan nama klinik yang mengarah ke dashboard. -->
        <a href="../dashboard.php" class="admin-brand">
            <img src="../../assets/images/Logo-IDC.png" alt="Logo Klinik">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <!-- Label kelompok menu navigasi. -->
        <div class="sidebar-label">MENU UTAMA</div>

        <!-- Daftar menu navigasi admin. -->
        <nav class="admin-menu">

            <!-- Menu menuju dashboard admin. -->
            <a href="../dashboard.php"><span>▦</span> Dashboard</a>

            <!-- Menu menuju data pasien dan diberi class active karena halaman ini sedang dibuka. -->
            <a href="index.php" class="active"><span>♙</span> Data Pasien</a>

            <!-- Menu menuju data dokter. -->
            <a href="../dokter/index.php"><span>✚</span> Data Dokter</a>

            <!-- Menu menuju jadwal kontrol. -->
            <a href="../jadwal/index.php"><span>▣</span> Jadwal Kontrol</a>

            <!-- Menu menuju pengajuan perubahan jadwal. -->
            <a href="../pengajuan/index.php"><span>↻</span> Pengajuan Perubahan</a>
        </nav>

        <!-- Bagian bawah sidebar yang berisi tombol logout. -->
        <div class="sidebar-bottom">

            <!-- Mengarahkan admin ke halaman logout setelah mendapat konfirmasi. -->
            <a href="../../auth/logout.php" onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- Konten utama halaman edit pasien. -->
    <main class="admin-main">

        <!-- Header halaman yang menampilkan judul dan profil admin. -->
        <header class="admin-topbar">
            <div>
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>
                <h2>Edit Data Pasien</h2>
            </div>

            <!-- Menampilkan informasi admin yang sedang login. -->
            <div class="admin-profile">
                <div class="profile-icon">A</div>
                <div>
                    <!-- Mengambil nama admin dari session.
                         Jika tidak tersedia, tampilkan teks Admin.
                         htmlspecialchars() mengamankan output HTML. -->
                    <strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin'); ?></strong>
                    <small>Administrator</small>
                </div>
            </div>
        </header>

        <!-- Bagian sambutan halaman pengelolaan data pasien. -->
        <section class="admin-welcome patient-welcome">
            <div>
                <span>PENGELOLAAN DATA PASIEN</span>
                <h1>Edit Data Pasien</h1>
                <p>Perbarui informasi akun dan perawatan pasien.</p>
            </div>

            <!-- Dekorasi berupa emoji gigi. -->
            <div class="welcome-decoration">🦷</div>
        </section>

        <!-- Card utama yang berisi formulir edit pasien. -->
        <section class="admin-content-card patient-form-card">

            <!-- Judul dan deskripsi formulir. -->
            <div class="patient-form-heading">
                <h3>Formulir Edit Pasien</h3>
                <p>Pastikan informasi pasien yang diperbarui sudah benar.</p>
            </div>

            <!-- Menampilkan pesan jika proses validasi atau pembaruan mengalami kesalahan. -->
            <?php if ($pesan !== '') : ?>
                <div class="patient-form-error">
                    <?= htmlspecialchars($pesan); ?>
                </div>
            <?php endif; ?>

            <!-- Form untuk mengirim perubahan data menggunakan metode POST. -->
            <form method="POST">

                <!-- Grid yang mengatur posisi input menjadi dua kolom. -->
                <div class="patient-form-grid">

                    <!-- Input nama lengkap pasien yang memenuhi seluruh lebar grid. -->
                    <div class="patient-form-group full-width">
                        <label>Nama Lengkap</label>

                        <!-- Menampilkan nama pasien sebelumnya.
                             value diambil dari array pasien dan diamankan menggunakan htmlspecialchars(). -->
                        <input
                            type="text"
                            name="nama_lengkap"
                            value="<?= htmlspecialchars($pasien['nama_lengkap']); ?>"
                            required>
                    </div>

                    <!-- Input username akun pasien. -->
                    <div class="patient-form-group">
                        <label>Username</label>
                        <input
                            type="text"
                            name="username"
                            value="<?= htmlspecialchars($pasien['username']); ?>"
                            required>
                    </div>

                    <!-- Input email akun pasien. -->
                    <div class="patient-form-group">
                        <label>Email</label>
                        <input
                            type="email"
                            name="email"
                            value="<?= htmlspecialchars($pasien['email']); ?>"
                            required>
                    </div>

                    <!-- Password Baru -->
                    <!-- Input untuk mengubah password pasien.
                         Tidak wajib diisi jika admin tidak ingin mengganti password. -->
                    <div class="patient-form-group">
                        <label>Password Baru</label>
                        <input
                            type="password"
                            name="password_baru"
                            placeholder="Masukkan password baru"
                            minlength="8"
                            autocomplete="new-password">

                        <!-- Petunjuk bahwa password boleh dikosongkan jika tidak ingin diganti. -->
                        <small class="patient-form-hint">
                            Kosongkan jika tidak ingin mengganti password.
                            Minimal 8 karakter.
                        </small>
                    </div>

                    <!-- Konfirmasi Password -->
                    <!-- Input untuk memastikan password baru diketik ulang dengan benar. -->
                    <div class="patient-form-group">
                        <label>Konfirmasi Password Baru</label>
                        <input
                            type="password"
                            name="konfirmasi_password"
                            placeholder="Ulangi password baru"
                            minlength="8"
                            autocomplete="new-password">
                    </div>

                    <!-- Input nomor telepon pasien. -->
                    <div class="patient-form-group">
                        <label>Nomor Telepon</label>
                        <input
                            type="text"
                            name="no_telepon"
                            id="no_telepon"
                            value="<?= htmlspecialchars($pasien['no_telepon']); ?>"
                            placeholder="Masukkan 12-13 angka"
                            inputmode="numeric"
                            minlength="12"
                            maxlength="13"
                            pattern="[0-9]{12,13}"
                            title="Nomor HP harus terdiri dari 12 sampai 13 angka."

                            <!-- oninput menjalankan JavaScript setiap kali input berubah.
                                 Karakter selain angka dihapus dan panjang dibatasi 13 digit. -->
                            oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 13)"
                            required>

                        <!-- Petunjuk format nomor telepon yang diperbolehkan. -->
                        <small class="patient-form-hint">
                            Nomor HP hanya boleh angka, sebanyak 12–13 digit.
                        </small>
                    </div>

                    <!-- Input tanggal mulai perawatan pasien. -->
                    <div class="patient-form-group">
                        <label>Tanggal Mulai Perawatan</label>
                        <input
                            type="date"
                            name="tanggal_mulai_perawatan"
                            value="<?= htmlspecialchars($pasien['tanggal_mulai_perawatan'] ?? ''); ?>">
                    </div>

                    <!-- Dropdown untuk memilih jenis perawatan pasien. -->
                    <div class="patient-form-group">
                        <label>Jenis Perawatan</label>
                        <select name="jenis_perawatan" id="jenis_perawatan" required>

                            <!-- Melakukan perulangan untuk menampilkan seluruh pilihan perawatan dari array PHP. -->
                            <?php foreach ($pilihan_perawatan as $pilihan) : ?>

                                <!-- Menampilkan setiap pilihan perawatan.
                                     selected digunakan jika pilihan sama dengan jenis perawatan pasien. -->
                                <option
                                    value="<?= htmlspecialchars($pilihan); ?>"
                                    <?= $jenis_perawatan_pilihan === $pilihan ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($pilihan); ?>
                                </option>
                            <?php endforeach; ?>

                            <!-- Pilihan tambahan jika jenis perawatan tidak tersedia pada daftar. -->
                            <option
                                value="Lainnya"
                                <?= $jenis_perawatan_pilihan === 'Lainnya' ? 'selected' : ''; ?>>
                                Lainnya
                            </option>

                        </select>
                    </div>

                    <!-- Kolom input tambahan yang hanya ditampilkan jika memilih Lainnya. -->
                    <div
                        class="patient-form-group"
                        id="kolom_perawatan_lainnya"

                        <!-- Style menentukan apakah kolom langsung ditampilkan atau disembunyikan.
                             Jika pilihan Lainnya, style kosong sehingga elemen tampil.
                             Jika bukan, display:none menyembunyikan elemen. -->
                        style="<?= $jenis_perawatan_pilihan === 'Lainnya' ? '' : 'display:none;'; ?>">

                        <label>Masukkan Jenis Perawatan</label>

                        <!-- Input untuk memasukkan jenis perawatan yang tidak tersedia di dropdown. -->
                        <input
                            type="text"
                            name="jenis_perawatan_lainnya"
                            id="jenis_perawatan_lainnya"
                            value="<?= htmlspecialchars($jenis_perawatan_lainnya); ?>"
                            placeholder="Contoh: Cabut Gigi"

                            <!-- required hanya diterapkan jika pilihan perawatan adalah Lainnya. -->
                            <?= $jenis_perawatan_pilihan === 'Lainnya' ? 'required' : ''; ?>>
                    </div>

                    <!-- Dropdown untuk mengubah status pasien. -->
                    <div class="patient-form-group">
                        <label>Status Pasien</label>
                        <select name="status_pasien" required>

                            <!-- Pilihan status aktif.
                                 selected digunakan jika status pasien saat ini aktif. -->
                            <option
                                value="aktif"
                                <?= $pasien['status_pasien'] == 'aktif' ? 'selected' : ''; ?>>
                                Aktif
                            </option>

                            <!-- Pilihan status tidak aktif.
                                 selected digunakan jika status pasien saat ini tidak aktif. -->
                            <option
                                value="tidak_aktif"
                                <?= $pasien['status_pasien'] == 'tidak_aktif' ? 'selected' : ''; ?>>
                                Tidak Aktif
                            </option>

                        </select>
                    </div>

                </div>

                <!-- Kotak informasi mengenai perubahan data pasien dan password. -->
                <div class="patient-form-info">
                    <strong>Informasi:</strong>
                    Perubahan data akan langsung diperbarui pada akun pasien
                    yang bersangkutan. Password hanya akan berubah jika admin
                    mengisi password baru dan konfirmasinya.
                </div>

                <!-- Bagian tombol aksi form. -->
                <div class="patient-form-actions">

                    <!-- Tombol batal untuk kembali ke halaman daftar pasien. -->
                    <a href="index.php" class="patient-btn patient-btn-cancel">
                        Batal
                    </a>

                    <!-- Tombol submit untuk mengirim perubahan data pasien. -->
                    <button type="submit" class="patient-btn patient-btn-save">
                        Simpan Perubahan
                    </button>
                </div>

            </form>

        </section>

        <!-- Footer yang menampilkan tahun saat ini dan nama klinik. -->
        <footer class="admin-footer">
            © <?= date('Y'); ?> Innovation Dental Care Pontianak
        </footer>

    </main>

</div>

<!-- JavaScript untuk mengatur tampilan kolom jenis perawatan lainnya. -->
<script>
// Menampilkan kolom jenis perawatan lainnya

// Mengambil elemen dropdown jenis perawatan berdasarkan ID HTML.
const pilihanPerawatan = document.getElementById('jenis_perawatan');

// Mengambil elemen container kolom input jenis perawatan lainnya.
const kolomLainnya = document.getElementById('kolom_perawatan_lainnya');

// Mengambil elemen input untuk mengisi jenis perawatan lainnya.
const inputLainnya = document.getElementById('jenis_perawatan_lainnya');

// Membuat fungsi untuk mengatur apakah kolom lainnya ditampilkan atau disembunyikan.
function tampilkanKolomLainnya() {

    // Memeriksa apakah nilai dropdown yang dipilih adalah Lainnya.
    // Hasilnya berupa true atau false.
    const pilihLainnya = pilihanPerawatan.value === 'Lainnya';

    // Jika memilih Lainnya, tampilkan kolom.
    // Jika tidak, sembunyikan kolom.
    kolomLainnya.style.display = pilihLainnya ? 'flex' : 'none';

    // Jika memilih Lainnya, input wajib diisi.
    // Jika tidak, input tidak wajib diisi.
    inputLainnya.required = pilihLainnya;

    // Jika admin tidak memilih Lainnya, kosongkan isi input tersebut.
    if (!pilihLainnya) {
        inputLainnya.value = '';
    }
}

// Menjalankan fungsi setiap kali pilihan jenis perawatan berubah.
pilihanPerawatan.addEventListener('change', tampilkanKolomLainnya);

// Menjalankan fungsi ketika halaman pertama kali dibuka.
// Tujuannya agar tampilan kolom sesuai dengan jenis perawatan pasien yang sudah tersimpan.
tampilkanKolomLainnya();
</script>

</body>
</html>