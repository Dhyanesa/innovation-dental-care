<?php
// Memulai session supaya data login admin bisa digunakan di halaman ini.
session_start();

// Mengecek apakah pengguna sudah login dan memiliki hak akses sebagai admin.
// Kalau bukan admin atau belum login, langsung arahkan ke halaman login.
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit; // Menghentikan proses supaya halaman tidak bisa diakses sembarangan.
}

// Menghubungkan file ini dengan konfigurasi database.
require_once __DIR__ . "/../../config/database.php";

// Variabel untuk menyimpan pesan error atau pemberitahuan kepada admin.
$pesan = "";

// Daftar jenis perawatan yang bisa dipilih langsung oleh admin.
$pilihan_perawatan = [
    'Behel',
    'Kontrol Gigi',
    'Scaling',
    'Tambal Gigi'
];

// Mengambil jenis perawatan yang dipilih dari form.
// Jika belum ada data POST, nilainya dibuat menjadi string kosong.
$jenis_perawatan_pilihan = $_POST['jenis_perawatan'] ?? '';

// Mengambil jenis perawatan tambahan yang diketik sendiri oleh admin.
// trim() digunakan untuk menghapus spasi di awal dan akhir teks.
$jenis_perawatan_lainnya = trim($_POST['jenis_perawatan_lainnya'] ?? '');

// Mengecek apakah halaman menerima data dari form menggunakan metode POST.
// Bagian ini hanya dijalankan setelah admin menekan tombol Simpan Pasien.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Mengambil data yang dikirim dari form.
    // trim() menghapus spasi berlebih di awal dan akhir input.
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Password diambil langsung karena nantinya akan di-hash sebelum disimpan.
    $password = $_POST['password'] ?? '';

    // Mengambil nomor telepon pasien.
    $no_telepon = trim($_POST['no_telepon'] ?? '');

    // Mengambil tanggal mulai perawatan.
    // Jika tanggal tidak diisi, nilainya dibuat NULL.
    $tanggal_mulai = !empty($_POST['tanggal_mulai_perawatan'])
        ? $_POST['tanggal_mulai_perawatan']
        : null;

    // Mengecek apakah admin memilih pilihan "Lainnya".
    // Jika iya, jenis perawatan diambil dari kolom yang diketik sendiri.
    // Jika tidak, gunakan jenis perawatan yang dipilih dari daftar.
    if ($jenis_perawatan_pilihan === 'Lainnya') {
        $jenis_perawatan = $jenis_perawatan_lainnya;
    } else {
        $jenis_perawatan = $jenis_perawatan_pilihan;
    }

    // Memeriksa apakah ada data wajib yang masih kosong.
    // Tanggal mulai perawatan tidak wajib diisi.
    if (
        $nama_lengkap === '' ||
        $username === '' ||
        $email === '' ||
        $password === '' ||
        $no_telepon === ''
    ) {
        $pesan = "Semua data wajib diisi kecuali tanggal mulai perawatan.";

    // Memastikan nomor HP hanya berisi angka dan memiliki panjang 12 sampai 13 digit.
    // preg_match() digunakan untuk mencocokkan input dengan pola tertentu.
    } elseif (!preg_match('/^[0-9]{12,13}$/', $no_telepon)) {
        $pesan = "Nomor HP harus terdiri dari 12 sampai 13 angka saja.";

    // Memeriksa apakah format email sudah benar.
    // FILTER_VALIDATE_EMAIL digunakan untuk memvalidasi format alamat email.
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";

    // Memastikan password memiliki minimal 8 karakter.
    // strlen() digunakan untuk menghitung panjang karakter.
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";

    // Memastikan jenis perawatan yang dipilih memang tersedia di dalam daftar.
    // array_merge() menggabungkan daftar perawatan dengan pilihan "Lainnya".
    // in_array() mengecek apakah pilihan admin ada di dalam daftar tersebut.
    // true berarti pengecekan juga memperhatikan tipe datanya.
    } elseif (
        !in_array($jenis_perawatan_pilihan, array_merge($pilihan_perawatan, ['Lainnya']), true)
    ) {
        $pesan = "Silakan pilih jenis perawatan.";

    // Jika memilih "Lainnya", admin wajib mengisi jenis perawatan tambahan.
    } elseif ($jenis_perawatan === '') {
        $pesan = "Silakan isi jenis perawatan lainnya.";

    // Jika semua validasi di atas lolos, lanjutkan ke proses penyimpanan data.
    } else {

        // Membuat prepared statement untuk mengecek apakah username atau email sudah digunakan.
        // Tanda tanya (?) menjadi tempat untuk memasukkan nilai username dan email.
        // Cara ini membantu mencegah SQL Injection.
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE username = ? OR email = ?"
        );

        // Mengisi tanda tanya pada query dengan username dan email.
        // "ss" berarti kedua parameter bertipe string.
        mysqli_stmt_bind_param($cek, "ss", $username, $email);

        // Menjalankan query pengecekan username dan email.
        mysqli_stmt_execute($cek);

        // Mengambil hasil dari query yang sudah dijalankan.
        $hasil_cek = mysqli_stmt_get_result($cek);

        // Jika ditemukan data, berarti username atau email sudah digunakan.
        if (mysqli_num_rows($hasil_cek) > 0) {
            $pesan = "Username atau email sudah digunakan.";

        } else {

            // Memulai transaksi database.
            // Tujuannya agar penyimpanan akun dan data pasien dianggap satu proses.
            mysqli_begin_transaction($conn);

            try {
                // Mengubah password menjadi bentuk hash sebelum disimpan ke database.
                // PASSWORD_DEFAULT menggunakan algoritma hash bawaan PHP yang direkomendasikan.
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // Menyiapkan query untuk menyimpan akun pasien ke tabel users.
                // Role otomatis diisi 'pasien' karena akun ini dibuat untuk pasien.
                $insert_user = mysqli_prepare(
                    $conn,
                    "INSERT INTO users
                    (nama_lengkap, username, email, password, role)
                    VALUES (?, ?, ?, ?, 'pasien')"
                );

                // Menghubungkan data yang akan dimasukkan ke dalam query.
                // "ssss" berarti ada empat parameter yang semuanya bertipe string.
                mysqli_stmt_bind_param(
                    $insert_user,
                    "ssss",
                    $nama_lengkap,
                    $username,
                    $email,
                    $password_hash
                );

                // Menjalankan proses penyimpanan akun ke tabel users.
                // Jika gagal, buat Exception agar proses masuk ke bagian catch.
                if (!mysqli_stmt_execute($insert_user)) {
                    throw new Exception("Gagal membuat akun pasien.");
                }

                // Mengambil ID akun yang baru saja dibuat secara otomatis oleh database.
                // ID ini nantinya digunakan untuk menghubungkan akun dengan data pasien.
                $id_user = mysqli_insert_id($conn);

                // Menyiapkan query untuk menyimpan informasi pasien ke tabel pasien.
                $insert_pasien = mysqli_prepare(
                    $conn,
                    "INSERT INTO pasien
                    (id_user, no_telepon, tanggal_mulai_perawatan, jenis_perawatan)
                    VALUES (?, ?, ?, ?)"
                );

                // Menghubungkan data pasien ke tanda tanya dalam query.
                // "isss" berarti ID bertipe integer dan tiga data lainnya bertipe string.
                mysqli_stmt_bind_param(
                    $insert_pasien,
                    "isss",
                    $id_user,
                    $no_telepon,
                    $tanggal_mulai,
                    $jenis_perawatan
                );

                // Menjalankan proses penyimpanan data pasien.
                // Jika gagal, lempar error agar transaksi bisa dibatalkan.
                if (!mysqli_stmt_execute($insert_pasien)) {
                    throw new Exception("Gagal menyimpan data pasien.");
                }

                // Jika penyimpanan akun dan data pasien berhasil,
                // simpan seluruh perubahan ke database.
                mysqli_commit($conn);

                // Menampilkan pesan berhasil dan mengarahkan admin kembali ke daftar pasien.
                echo "<script>
                    alert('Data pasien berhasil ditambahkan!');
                    window.location.href = 'index.php';
                </script>";
                exit; // Menghentikan proses setelah berhasil disimpan.

            } catch (Exception $e) {

                // Jika terjadi error saat proses penyimpanan,
                // batalkan seluruh perubahan yang belum di-commit.
                mysqli_rollback($conn);

                // Mengambil pesan error untuk ditampilkan kepada admin.
                $pesan = $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Mengatur karakter supaya teks dan simbol bisa ditampilkan dengan benar. -->
    <meta charset="UTF-8">

    <!-- Membuat tampilan halaman menyesuaikan ukuran layar perangkat. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul halaman yang muncul pada tab browser. -->
    <title>Tambah Pasien - Innovation Dental Care</title>

    <!-- Menghubungkan halaman dengan Google Fonts untuk menggunakan font Poppins. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Menghubungkan halaman dengan file CSS utama website. -->
    <link rel="stylesheet" href="/innovation_dental_care/assets/css/style.css?v=2">

    <!-- CSS tambahan khusus untuk mengatur tampilan form tambah pasien. -->
    <style>
        /* Membatasi lebar maksimal kotak form pasien. */
        .patient-form-card {
            max-width: 950px;
        }

        /* Mengatur jarak bagian judul form dengan bagian di bawahnya. */
        .patient-form-heading {
            margin-bottom: 25px;
        }

        /* Mengatur tampilan judul formulir. */
        .patient-form-heading h3 {
            color: #405b75;
            font-size: 17px;
            margin-bottom: 6px;
        }

        /* Mengatur tampilan teks penjelasan di bawah judul. */
        .patient-form-heading p {
            color: #96a7b8;
            font-size: 11px;
            line-height: 1.7;
        }

        /* Membuat susunan form menjadi dua kolom menggunakan CSS Grid. */
        .patient-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        /* Mengatur susunan label dan input menjadi vertikal. */
        .patient-form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        /* Membuat elemen form tertentu memenuhi seluruh lebar kolom. */
        .patient-form-group.full-width {
            grid-column: 1 / -1;
        }

        /* Mengatur tampilan tulisan label pada setiap input. */
        .patient-form-group label {
            color: #52677c;
            font-size: 12px;
            font-weight: 600;
        }

        /* Mengatur tampilan kotak input dan pilihan dropdown. */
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
            transition: 0.25s;
        }

        /* Mengubah tampilan input ketika sedang dipilih atau diklik. */
        .patient-form-group input:focus,
        .patient-form-group select:focus {
            border-color: #86c7e9;
            background: white;
            box-shadow: 0 0 0 4px rgba(134, 199, 233, 0.15);
        }

        /* Mengatur kotak informasi tambahan di bawah form. */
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

        /* Mengatur tampilan kotak pesan error. */
        .patient-form-error {
            background: #fff0f1;
            color: #c65e6b;
            border: 1px solid #f8d8dc;
            padding: 13px 16px;
            border-radius: 11px;
            font-size: 12px;
            margin-bottom: 22px;
        }

        /* Mengatur posisi tombol Batal dan Simpan. */
        .patient-form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 25px;
        }

        /* Memberikan tampilan dasar yang sama untuk tombol form. */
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

        /* Mengatur tampilan tombol Simpan Pasien. */
        .patient-btn-save {
            background: linear-gradient(120deg, #80bce2, #83d2b2);
            color: white;
            box-shadow: 0 5px 12px rgba(100, 170, 180, 0.15);
        }

        /* Memberikan efek ketika kursor diarahkan ke tombol Simpan. */
        .patient-btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(100, 170, 180, 0.25);
        }

        /* Mengatur tampilan tombol Batal. */
        .patient-btn-cancel {
            background: #fff0f2;
            color: #c77c8c;
            border: 1px solid #f8dce2;
        }

        /* Memberikan efek ketika kursor diarahkan ke tombol Batal. */
        .patient-btn-cancel:hover {
            background: #ffe4e9;
            transform: translateY(-2px);
        }

        /* Mengatur tulisan petunjuk kecil di bawah input. */
        .patient-form-hint {
            color: #96a7b8;
            font-size: 10px;
            line-height: 1.5;
        }

        /* Mengatur tampilan form ketika dibuka di layar berukuran maksimal 768px. */
        @media (max-width: 768px) {

            /* Mengubah form menjadi satu kolom agar lebih nyaman di layar kecil. */
            .patient-form-grid {
                grid-template-columns: 1fr;
            }

            /* Mengembalikan elemen full-width agar mengikuti satu kolom. */
            .patient-form-group.full-width {
                grid-column: auto;
            }

            /* Menyusun tombol secara vertikal pada layar kecil. */
            .patient-form-actions {
                flex-direction: column-reverse;
            }

            /* Membuat tombol memenuhi lebar layar. */
            .patient-btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<!-- Memberikan class admin-page agar halaman memakai tampilan khusus admin. -->
<body class="admin-page">

<!-- Pembungkus utama yang mengatur sidebar dan konten halaman admin. -->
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

        <!-- Daftar menu navigasi untuk admin. -->
        <nav class="admin-menu">

            <!-- Menu untuk membuka dashboard admin. -->
            <a href="../dashboard.php"><span>▦</span> Dashboard</a>

            <!-- Menu data pasien ditandai aktif karena sedang berada di bagian pasien. -->
            <a href="index.php" class="active"><span>♙</span> Data Pasien</a>

            <!-- Menu untuk membuka data dokter. -->
            <a href="../dokter/index.php"><span>✚</span> Data Dokter</a>

            <!-- Menu untuk membuka jadwal kontrol. -->
            <a href="../jadwal/index.php"><span>▣</span> Jadwal Kontrol</a>

            <!-- Menu untuk membuka pengajuan perubahan jadwal. -->
            <a href="../pengajuan/index.php"><span>↻</span> Pengajuan Perubahan</a>
        </nav>

        <!-- Bagian bawah sidebar yang berisi tombol logout. -->
        <div class="sidebar-bottom">

            <!-- Mengarahkan admin ke proses logout setelah meminta konfirmasi. -->
            <a href="../../auth/logout.php" onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT: Bagian utama yang menampilkan isi halaman admin. -->
    <main class="admin-main">

        <!-- TOPBAR: Bagian atas yang menampilkan judul dan profil admin. -->
        <header class="admin-topbar">
            <div>
                <!-- Keterangan bahwa pengguna sedang berada di panel administrator. -->
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>

                <!-- Judul halaman. -->
                <h2>Tambah Pasien</h2>
            </div>

            <!-- Menampilkan informasi akun admin yang sedang login. -->
            <div class="admin-profile">

                <!-- Huruf A digunakan sebagai ikon profil admin. -->
                <div class="profile-icon">A</div>

                <div>
                    <!-- Mengambil nama admin dari session dan mengamankannya dengan htmlspecialchars(). -->
                    <strong><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>

                    <!-- Menampilkan peran pengguna. -->
                    <small>Administrator</small>
                </div>
            </div>
        </header>

        <!-- Bagian sambutan yang menjelaskan fungsi halaman tambah pasien. -->
        <section class="admin-welcome patient-welcome">
            <div>
                <span>PENGELOLAAN DATA PASIEN</span>
                <h1>Tambah Pasien</h1>
                <p>Tambahkan akun dan informasi pasien baru.</p>
            </div>

            <!-- Hiasan berupa ikon gigi. -->
            <div class="welcome-decoration">🦷</div>
        </section>

        <!-- Kartu utama yang berisi formulir tambah pasien. -->
        <section class="admin-content-card patient-form-card">

            <div class="patient-form-heading">
                <!-- Judul dan keterangan formulir. -->
                <h3>Formulir Tambah Pasien</h3>
                <p>Lengkapi informasi pasien untuk membuat akun baru.</p>
            </div>

            <!-- Mengecek apakah ada pesan error yang perlu ditampilkan.
                 Jika $pesan tidak kosong, tampilkan pesan tersebut. -->
            <?php if ($pesan !== '') : ?>
                <div class="patient-form-error">

                    <!-- Menampilkan pesan error dengan htmlspecialchars() agar aman. -->
                    <?= htmlspecialchars($pesan); ?>

                </div>
            <?php endif; ?>

            <!-- Form menggunakan metode POST untuk mengirim data ke halaman ini sendiri. -->
            <form method="POST">

                <!-- Bagian yang mengatur susunan input menjadi beberapa kolom. -->
                <div class="patient-form-grid">

                    <!-- Input nama lengkap pasien. -->
                    <div class="patient-form-group full-width">
                        <label>Nama Lengkap</label>

                        <!-- value digunakan untuk mengisi kembali data sebelumnya jika validasi gagal.
                             required berarti kolom ini wajib diisi. -->
                        <input type="text" name="nama_lengkap"
                            value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? ''); ?>"
                            placeholder="Masukkan nama lengkap pasien" required>
                    </div>

                    <!-- Input username untuk akun login pasien. -->
                    <div class="patient-form-group">
                        <label>Username</label>
                        <input type="text" name="username"
                            value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>"
                            placeholder="Masukkan username" required>
                    </div>

                    <!-- Input email pasien. -->
                    <div class="patient-form-group">
                        <label>Email</label>
                        <input type="email" name="email"
                            value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>"
                            placeholder="Masukkan email pasien" required>
                    </div>

                    <!-- Input password untuk akun pasien.
                         type="password" membuat karakter password tidak terlihat saat diketik. -->
                    <div class="patient-form-group">
                        <label>Password</label>
                        <input type="password" name="password"
                            placeholder="Minimal 8 karakter" required>
                    </div>

                    <!-- Input nomor telepon pasien. -->
                    <div class="patient-form-group">
                        <label>Nomor Telepon</label>
                        <input
                            type="text"
                            name="no_telepon"
                            id="no_telepon"
                            value="<?= htmlspecialchars($_POST['no_telepon'] ?? ''); ?>"
                            placeholder="Masukkan 12-13 angka"
                            inputmode="numeric"
                            minlength="12"
                            maxlength="13"
                            pattern="[0-9]{12,13}"
                            title="Nomor HP harus terdiri dari 12 sampai 13 angka."
                            oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 13)"
                            required>

                        <!-- Petunjuk format nomor telepon yang harus dimasukkan. -->
                        <small class="patient-form-hint">Nomor HP hanya boleh angka, sebanyak 12–13 digit.</small>
                    </div>

                    <!-- Input tanggal pasien mulai menjalani perawatan.
                         Kolom ini boleh dikosongkan. -->
                    <div class="patient-form-group">
                        <label>Tanggal Mulai Perawatan</label>
                        <input type="date" name="tanggal_mulai_perawatan"
                            value="<?= htmlspecialchars($_POST['tanggal_mulai_perawatan'] ?? ''); ?>">
                    </div>

                    <!-- Dropdown untuk memilih jenis perawatan pasien. -->
                    <div class="patient-form-group">
                        <label>Jenis Perawatan</label>
                        <select name="jenis_perawatan" id="jenis_perawatan" required>

                            <!-- Pilihan awal yang meminta admin menentukan jenis perawatan. -->
                            <option value="">-- Pilih Jenis Perawatan --</option>

                            <!-- Melakukan perulangan untuk menampilkan semua pilihan perawatan dari array PHP. -->
                            <?php foreach ($pilihan_perawatan as $pilihan) : ?>

                                <!-- Menampilkan pilihan perawatan.
                                     Jika sebelumnya sudah dipilih, atribut selected akan membuatnya tetap terpilih. -->
                                <option value="<?= htmlspecialchars($pilihan); ?>"
                                    <?= $jenis_perawatan_pilihan === $pilihan ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($pilihan); ?>
                                </option>
                            <?php endforeach; ?>

                            <!-- Pilihan khusus jika jenis perawatan tidak ada di daftar. -->
                            <option value="Lainnya"
                                <?= $jenis_perawatan_pilihan === 'Lainnya' ? 'selected' : ''; ?>>
                                Lainnya
                            </option>
                        </select>
                    </div>

                    <!-- Kolom tambahan yang hanya ditampilkan jika admin memilih "Lainnya".
                         Style display ditentukan berdasarkan pilihan sebelumnya. -->
                    <div class="patient-form-group" id="kolom_perawatan_lainnya"
                        style="<?= $jenis_perawatan_pilihan === 'Lainnya' ? '' : 'display:none;'; ?>">

                        <label>Masukkan Jenis Perawatan</label>

                        <!-- Input untuk mengetik jenis perawatan sendiri.
                             required aktif jika pilihan yang dipilih adalah "Lainnya". -->
                        <input type="text"
                            name="jenis_perawatan_lainnya"
                            id="jenis_perawatan_lainnya"
                            value="<?= htmlspecialchars($jenis_perawatan_lainnya); ?>"
                            placeholder="Contoh: Cabut Gigi"
                            <?= $jenis_perawatan_pilihan === 'Lainnya' ? 'required' : ''; ?>>
                    </div>

                </div>

                <!-- Informasi bahwa akun pasien dibuat oleh admin dan digunakan untuk login. -->
                <div class="patient-form-info">
                    <strong>Informasi:</strong> Akun pasien akan dibuat oleh admin. Pasien dapat menggunakan email dan password yang telah diberikan untuk login.
                </div>

                <!-- Bagian tombol untuk membatalkan atau menyimpan data pasien. -->
                <div class="patient-form-actions">

                    <!-- Tombol Batal akan kembali ke daftar pasien tanpa menyimpan data. -->
                    <a href="index.php" class="patient-btn patient-btn-cancel">Batal</a>

                    <!-- Tombol submit untuk mengirim data form ke proses PHP di atas. -->
                    <button type="submit" class="patient-btn patient-btn-save">Simpan Pasien</button>
                </div>

            </form>

        </section>

        <!-- Footer yang menampilkan tahun sekarang dan nama klinik. -->
        <footer class="admin-footer">
            © <?= date('Y'); ?> Innovation Dental Care Pontianak
        </footer>

    </main>

</div>

<!-- Bagian JavaScript untuk mengatur tampilan kolom jenis perawatan "Lainnya". -->
<script>

// Mengambil elemen dropdown jenis perawatan berdasarkan ID-nya.
const pilihanPerawatan = document.getElementById('jenis_perawatan');

// Mengambil elemen pembungkus kolom tambahan "Lainnya".
const kolomLainnya = document.getElementById('kolom_perawatan_lainnya');

// Mengambil elemen input untuk mengetik jenis perawatan tambahan.
const inputLainnya = document.getElementById('jenis_perawatan_lainnya');

// Membuat fungsi untuk mengatur apakah kolom "Lainnya" perlu ditampilkan.
function tampilkanKolomLainnya() {

    // Mengecek apakah pilihan pada dropdown adalah "Lainnya".
    // Hasilnya berupa true atau false.
    const pilihLainnya = pilihanPerawatan.value === 'Lainnya';

    // Jika pilihannya "Lainnya", tampilkan kolom dengan display flex.
    // Jika bukan, sembunyikan kolom tersebut.
    kolomLainnya.style.display = pilihLainnya ? 'flex' : 'none';

    // Membuat input tambahan wajib diisi hanya ketika memilih "Lainnya".
    inputLainnya.required = pilihLainnya;

    // Jika pilihan bukan "Lainnya", kosongkan isi input tambahan.
    if (!pilihLainnya) {
        inputLainnya.value = '';
    }
}

// Menjalankan fungsi setiap kali admin mengubah pilihan pada dropdown.
pilihanPerawatan.addEventListener('change', tampilkanKolomLainnya);

// Menjalankan fungsi saat halaman pertama kali dibuka.
// Tujuannya agar tampilan kolom sesuai dengan pilihan yang sudah ada.
tampilkanKolomLainnya();

</script>

</body>
</html>