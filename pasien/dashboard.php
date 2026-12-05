
<?php
session_start();

// Memastikan hanya pasien yang sudah login dapat mengakses halaman ini.
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'pasien') {
    header("Location: ../auth/login.php");
    exit;
}

// Menghubungkan halaman dengan database.
require_once __DIR__ . "/../config/database.php";
date_default_timezone_set('Asia/Jakarta');

$id_user = (int) $_SESSION['id_user'];
$nama_pasien = $_SESSION['nama_lengkap'] ?? 'Pasien';
$pesan = '';
$jenis_pesan = '';

// Mengambil ID pasien berdasarkan akun yang sedang login.
$stmt_pasien = mysqli_prepare($conn, "
    SELECT id_pasien
    FROM pasien
    WHERE id_user = ?
");
mysqli_stmt_bind_param($stmt_pasien, "i", $id_user);
mysqli_stmt_execute($stmt_pasien);
$result_pasien = mysqli_stmt_get_result($stmt_pasien);
$data_pasien = mysqli_fetch_assoc($result_pasien);
mysqli_stmt_close($stmt_pasien);

if (!$data_pasien) {
    die("Data pasien tidak ditemukan.");
}

$id_pasien = (int) $data_pasien['id_pasien'];

// Menampilkan pesan setelah proses berhasil.
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'konfirmasi') {
        $pesan = "Kehadiran berhasil dikonfirmasi.";
        $jenis_pesan = "success";
    } elseif ($_GET['status'] === 'pengajuan') {
        $pesan = "Pengajuan perubahan jadwal berhasil dikirim dan sedang menunggu keputusan admin.";
        $jenis_pesan = "success";
    }
}

// Memproses konfirmasi kehadiran atau pengajuan perubahan jadwal.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id_jadwal = isset($_POST['id_jadwal']) ? (int) $_POST['id_jadwal'] : 0;

    if ($id_jadwal <= 0) {
        $pesan = "Jadwal kontrol tidak valid.";
        $jenis_pesan = "error";

    } elseif ($aksi === 'konfirmasi') {

        // Hanya jadwal milik pasien yang masih menunggu yang dapat dikonfirmasi.
        $stmt_update = mysqli_prepare($conn, "
            UPDATE jadwal_kontrol
            SET status_konfirmasi = 'hadir'
            WHERE id_jadwal = ?
              AND id_pasien = ?
              AND status_konfirmasi = 'menunggu'
              AND status_kontrol = 'terjadwal'
        ");

        mysqli_stmt_bind_param($stmt_update, "ii", $id_jadwal, $id_pasien);
        mysqli_stmt_execute($stmt_update);

        if (mysqli_stmt_affected_rows($stmt_update) > 0) {
            mysqli_stmt_close($stmt_update);
            header("Location: dashboard.php?status=konfirmasi");
            exit;
        }

        mysqli_stmt_close($stmt_update);
        $pesan = "Konfirmasi gagal. Jadwal mungkin sudah dikonfirmasi atau tidak tersedia.";
        $jenis_pesan = "error";

    } elseif ($aksi === 'pengajuan') {

        // Mengambil data yang diisi pasien pada formulir pengajuan.
        $tanggal_baru = trim($_POST['tanggal_baru'] ?? '');
        $jam_mulai_baru = trim($_POST['jam_mulai_baru'] ?? '');
        $jam_selesai_baru = trim($_POST['jam_selesai_baru'] ?? '');
        $alasan = trim($_POST['alasan'] ?? '');

        // Memastikan jadwal yang diajukan benar-benar milik pasien dan masih aktif.
        $stmt_cek = mysqli_prepare($conn, "
            SELECT id_jadwal
            FROM jadwal_kontrol
            WHERE id_jadwal = ?
              AND id_pasien = ?
              AND status_kontrol = 'terjadwal'
              AND status_konfirmasi <> 'mengajukan_perubahan'
        ");

        mysqli_stmt_bind_param($stmt_cek, "ii", $id_jadwal, $id_pasien);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);
        $jadwal_valid = mysqli_fetch_assoc($result_cek);
        mysqli_stmt_close($stmt_cek);

        if (!$jadwal_valid) {
            $pesan = "Jadwal tidak ditemukan atau sudah memiliki pengajuan perubahan yang menunggu.";
            $jenis_pesan = "error";

        } elseif (
            $tanggal_baru === '' ||
            $jam_mulai_baru === '' ||
            $jam_selesai_baru === '' ||
            $alasan === ''
        ) {
            $pesan = "Semua kolom pengajuan perubahan wajib diisi.";
            $jenis_pesan = "error";

        } elseif (
            strtotime($tanggal_baru) === false ||
            strtotime($tanggal_baru) < strtotime(date('Y-m-d'))
        ) {
            $pesan = "Tanggal pengajuan tidak boleh sebelum hari ini.";
            $jenis_pesan = "error";

        } elseif (date('N', strtotime($tanggal_baru)) == 7) {
            $pesan = "Klinik tutup pada hari Minggu.";
            $jenis_pesan = "error";

        } elseif (
            $jam_mulai_baru < '18:00' ||
            $jam_selesai_baru > '21:00' ||
            $jam_mulai_baru < '18:00' ||
            $jam_selesai_baru > '21:00'
        ) {
            $pesan = "Jam pengajuan harus berada dalam jam operasional klinik, yaitu 18.00-21.00.";
            $jenis_pesan = "error";

        } elseif (
            $jam_mulai_baru >= $jam_selesai_baru ||
            $jam_mulai_baru > '21:00' ||
            $jam_selesai_baru < '18:00'
        ) {
            $pesan = "Rentang jam pengajuan tidak valid. Jam harus berada antara 18.00-21.00.";
            $jenis_pesan = "error";

        } elseif (strlen($alasan) > 10000) {
            $pesan = "Alasan pengajuan terlalu panjang.";
            $jenis_pesan = "error";

        } else {

            // Memeriksa agar tidak ada dua pengajuan menunggu untuk jadwal yang sama.
            $stmt_cek_pengajuan = mysqli_prepare($conn, "
                SELECT id_pengajuan
                FROM pengajuan_perubahan
                WHERE id_jadwal = ?
                  AND status_pengajuan = 'menunggu'
            ");

            mysqli_stmt_bind_param($stmt_cek_pengajuan, "i", $id_jadwal);
            mysqli_stmt_execute($stmt_cek_pengajuan);
            $result_pengajuan = mysqli_stmt_get_result($stmt_cek_pengajuan);
            $sudah_ada_pengajuan = mysqli_num_rows($result_pengajuan) > 0;
            mysqli_stmt_close($stmt_cek_pengajuan);

            if ($sudah_ada_pengajuan) {
                $pesan = "Pengajuan perubahan jadwal untuk jadwal ini masih menunggu keputusan admin.";
                $jenis_pesan = "error";

            } else {

                // Menyimpan pengajuan dan memperbarui status jadwal dalam satu transaksi.
                mysqli_begin_transaction($conn);

                try {
                    $stmt_insert = mysqli_prepare($conn, "
                        INSERT INTO pengajuan_perubahan
                        (
                            id_jadwal,
                            tanggal_usulan,
                            jam_mulai_usulan,
                            jam_selesai_usulan,
                            alasan,
                            status_pengajuan
                        )
                        VALUES (?, ?, ?, ?, ?, 'menunggu')
                    ");

                    mysqli_stmt_bind_param(
                        $stmt_insert,
                        "issss",
                        $id_jadwal,
                        $tanggal_baru,
                        $jam_mulai_baru,
                        $jam_selesai_baru,
                        $alasan
                    );

                    if (!mysqli_stmt_execute($stmt_insert)) {
                        throw new Exception("Gagal menyimpan pengajuan perubahan jadwal.");
                    }

                    mysqli_stmt_close($stmt_insert);

                    // Mengubah status konfirmasi jadwal menjadi mengajukan perubahan.
                    $stmt_update = mysqli_prepare($conn, "
                        UPDATE jadwal_kontrol
                        SET status_konfirmasi = 'mengajukan_perubahan'
                        WHERE id_jadwal = ?
                          AND id_pasien = ?
                          AND status_kontrol = 'terjadwal'
                    ");

                    mysqli_stmt_bind_param($stmt_update, "ii", $id_jadwal, $id_pasien);

                    if (
                        !mysqli_stmt_execute($stmt_update) ||
                        mysqli_stmt_affected_rows($stmt_update) === 0
                    ) {
                        throw new Exception("Gagal memperbarui status jadwal.");
                    }

                    mysqli_stmt_close($stmt_update);

                    mysqli_commit($conn);
                    header("Location: dashboard.php?status=pengajuan");
                    exit;

                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $pesan = $e->getMessage();
                    $jenis_pesan = "error";
                }
            }
        }

    } else {
        $pesan = "Permintaan tidak dikenali.";
        $jenis_pesan = "error";
    }
}

// Mengambil seluruh jadwal pasien dan nama dokter.
$stmt_jadwal = mysqli_prepare($conn, "
    SELECT
        jadwal_kontrol.*,
        dokter.nama_dokter
    FROM jadwal_kontrol
    JOIN dokter ON jadwal_kontrol.id_dokter = dokter.id_dokter
    WHERE jadwal_kontrol.id_pasien = ?
    ORDER BY
        CASE WHEN jadwal_kontrol.status_kontrol = 'terjadwal' THEN 0 ELSE 1 END,
        jadwal_kontrol.tanggal_kontrol ASC
");

mysqli_stmt_bind_param($stmt_jadwal, "i", $id_pasien);
mysqli_stmt_execute($stmt_jadwal);
$result_jadwal = mysqli_stmt_get_result($stmt_jadwal);

$daftar_jadwal = [];

while ($baris_jadwal = mysqli_fetch_assoc($result_jadwal)) {
    $daftar_jadwal[] = $baris_jadwal;
}

mysqli_stmt_close($stmt_jadwal);

// Menghitung ringkasan jadwal pasien.
$total_jadwal_aktif = 0;
$total_menunggu = 0;

foreach ($daftar_jadwal as $item) {
    if ($item['status_kontrol'] === 'terjadwal') {
        $total_jadwal_aktif++;
    }

    if (
        $item['status_kontrol'] === 'terjadwal' &&
        $item['status_konfirmasi'] === 'menunggu'
    ) {
        $total_menunggu++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pasien - Innovation Dental Care</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f8fc;
            color: #40536a;
            line-height: 1.6;
        }

        .page-container {
            width: min(1180px, calc(100% - 48px));
            margin: 0 auto;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(255, 255, 255, .94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #edf1f5;
        }

        .topbar-inner {
            min-height: 78px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            color: #40536a;
            text-decoration: none;
            font-size: 12px;
            font-weight: 800;
            line-height: 1.4;
            letter-spacing: .4px;
        }

        .brand img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

        .profile-area {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .avatar {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: linear-gradient(135deg, #b9dcff, #c9f0df);
            color: #527b95;
            font-weight: 700;
        }

        .profile-area strong,
        .profile-area small {
            display: block;
        }

        .profile-area strong {
            font-size: 12px;
        }

        .profile-area small {
            color: #9aabba;
            font-size: 10px;
        }

        .logout-link {
            color: #d77f91;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            margin-left: 12px;
        }

        .logout-link:hover {
            color: #bd5e75;
        }

        main {
            padding: 30px 0 45px;
        }

        .welcome {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            padding: 34px 38px;
            margin-bottom: 25px;
            border-radius: 22px;
            background: linear-gradient(115deg, #dcecff, #dcf5e9, #fce5ef);
        }

        .welcome-label {
            color: #6d91a5;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
        }

        .welcome h1 {
            color: #405b75;
            font-size: clamp(22px, 3vw, 29px);
            margin: 8px 0;
        }

        .welcome p {
            max-width: 650px;
            color: #71899b;
            font-size: 12px;
        }

        .welcome-icon {
            font-size: 64px;
            flex-shrink: 0;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 12px;
            margin-bottom: 22px;
            font-size: 12px;
        }

        .alert.success {
            background: #e9f8ef;
            color: #438d64;
            border: 1px solid #d0efdc;
        }

        .alert.error {
            background: #fff0f1;
            color: #c75f70;
            border: 1px solid #f8dadd;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: #fff;
            border: 1px solid #edf1f5;
            border-radius: 16px;
        }

        .summary-icon {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: #e6f2ff;
            font-size: 21px;
        }

        .summary-card:nth-child(2) .summary-icon {
            background: #e5f7ec;
        }

        .summary-card:nth-child(3) .summary-icon {
            background: #fff4d9;
        }

        .summary-card strong {
            display: block;
            color: #40536a;
            font-size: 20px;
        }

        .summary-card small {
            color: #91a2b2;
            font-size: 10px;
        }

        .section-card {
            padding: 25px;
            margin-bottom: 23px;
            background: #fff;
            border: 1px solid #edf1f5;
            border-radius: 18px;
            box-shadow: 0 5px 20px rgba(65, 91, 117, .025);
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 15px;
            margin-bottom: 18px;
        }

        .section-heading h2 {
            color: #40536a;
            font-size: 16px;
        }

        .section-heading p {
            color: #9aabba;
            font-size: 11px;
            margin-top: 4px;
        }

        .schedule-list {
            display: grid;
            gap: 16px;
        }

        .schedule-card {
            padding: 19px;
            border: 1px solid #edf1f5;
            border-radius: 15px;
        }

        .schedule-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 15px;
        }

        .schedule-date {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .calendar-icon {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 13px;
            background: #e6f2ff;
            font-size: 20px;
        }

        .schedule-date strong {
            display: block;
            font-size: 14px;
            color: #40536a;
        }

        .schedule-date small {
            display: block;
            color: #91a2b2;
            font-size: 10px;
        }

        .status-group {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 6px;
        }

        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-menunggu {
            color: #b58b35;
            background: #fff4d9;
        }

        .status-hadir,
        .status-terjadwal {
            color: #4e9b70;
            background: #e5f7ec;
        }

        .status-mengajukan_perubahan {
            color: #6d91b4;
            background: #e6f2ff;
        }

        .status-dibatalkan {
            color: #c76f80;
            background: #ffedf0;
        }

        .status-selesai {
            color: #8474b8;
            background: #eee9ff;
        }

        .schedule-details {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            padding: 14px 0;
            border-top: 1px solid #f0f3f6;
            border-bottom: 1px solid #f0f3f6;
        }

        .detail-label {
            display: block;
            color: #a0adbb;
            font-size: 9px;
            margin-bottom: 3px;
        }

        .detail-value {
            color: #61768a;
            font-size: 11px;
            font-weight: 600;
        }

        .schedule-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 9px;
            margin-top: 14px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 10px;
            padding: 10px 15px;
            font-family: inherit;
            font-size: 10px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-confirm,
        .btn-submit {
            color: #fff;
            background: linear-gradient(120deg, #80bce2, #83c9ae);
        }

        .btn-confirm:hover,
        .btn-submit:hover {
            box-shadow: 0 4px 12px rgba(100, 160, 190, .2);
        }

        .pending-text,
        .no-action {
            color: #9b91c7;
            font-size: 10px;
        }

        /* Tombol untuk membuka dan menutup formulir pengajuan. */
        details.change-panel {
            margin-top: 14px;
            border-top: 1px solid #f0f3f6;
            padding-top: 14px;
        }

        .change-panel summary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: fit-content;
            padding: 11px 17px;
            border-radius: 10px;
            background: linear-gradient(120deg, #80bce2, #83c9ae);
            color: #ffffff;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            list-style: none;
            transition: .2s;
        }

        .change-panel summary::-webkit-details-marker {
            display: none;
        }

        .change-panel summary::before {
            content: "+";
            font-size: 17px;
            font-weight: 700;
            line-height: 1;
        }

        .change-panel[open] summary::before {
            content: "−";
        }

        .change-panel summary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(100, 160, 190, .2);
        }

        .change-form {
            margin-top: 15px;
            padding: 17px;
            border-radius: 13px;
            background: #f8fbfe;
        }

        .change-form h3 {
            color: #40536a;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .change-form > p {
            color: #91a2b2;
            font-size: 10px;
            margin-bottom: 13px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            color: #61768a;
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 11px;
            border: 1px solid #e0e9f1;
            border-radius: 9px;
            outline: none;
            background: #fff;
            color: #40536a;
            font-family: inherit;
            font-size: 11px;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #8dc9dd;
            box-shadow: 0 0 0 3px rgba(141, 201, 221, .13);
        }

        .form-group textarea {
            min-height: 85px;
            resize: vertical;
        }

        .form-hint {
            display: block;
            margin-top: 5px;
            color: #9aabba;
            font-size: 9px;
        }

        /* Mengatur posisi tombol kirim dan batal. */
        .form-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 8px;
        }

        .form-actions .btn {
            min-width: 110px;
            padding: 11px 16px;
        }

        /* Tampilan khusus tombol batal. */
        .btn-cancel {
            background: #fce8ec;
            color: #c87889;
            border: 1px solid #f5d5dc;
        }

        .btn-cancel:hover {
            background: #f8dce2;
        }

        .empty-state {
            padding: 30px 15px;
            text-align: center;
            border: 1px dashed #dce5ed;
            border-radius: 13px;
            color: #91a2b2;
        }

        .empty-state span {
            display: block;
            font-size: 30px;
            margin-bottom: 8px;
        }

        .empty-state strong {
            display: block;
            color: #61768a;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .empty-state p {
            font-size: 10px;
        }

        footer {
            padding: 15px 0 25px;
            color: #a5b2bf;
            text-align: center;
            font-size: 10px;
        }

        @media (max-width: 700px) {
            .page-container {
                width: min(100% - 28px, 560px);
            }

            .topbar-inner {
                min-height: 68px;
            }

            .brand {
                font-size: 10px;
            }

            .brand img {
                width: 39px;
                height: 39px;
            }

            .profile-area {
                gap: 7px;
            }

            .profile-area strong {
                max-width: 105px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .avatar {
                width: 36px;
                height: 36px;
            }

            .logout-link {
                font-size: 10px;
                margin-left: 3px;
            }

            main {
                padding-top: 18px;
            }

            .welcome {
                padding: 23px 20px;
                border-radius: 17px;
            }

            .welcome-icon {
                font-size: 42px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .summary-card {
                padding: 14px;
            }

            .section-card {
                padding: 17px;
            }

            .schedule-top {
                flex-direction: column;
            }

            .status-group {
                justify-content: flex-start;
            }

            .schedule-details {
                grid-template-columns: 1fr 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .form-actions .btn {
                flex: 1;
            }

            .change-panel summary {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="page-container topbar-inner">

        <a href="dashboard.php" class="brand">
            <img src="../assets/images/Logo-IDC.png" alt="Logo Innovation Dental Care">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <div class="profile-area">

            <div class="avatar">
                <?= htmlspecialchars(strtoupper(substr($nama_pasien, 0, 1))); ?>
            </div>

            <div>
                <strong><?= htmlspecialchars($nama_pasien); ?></strong>
                <small>Pasien</small>
            </div>

            <a href="../auth/logout.php"
               class="logout-link"
               onclick="return confirm('Apakah kamu yakin ingin logout?');">
                Logout
            </a>

        </div>

    </div>
</header>

<main class="page-container">

    <!-- Bagian sambutan pasien. -->
    <section class="welcome">

        <div>
            <span class="welcome-label">PATIENT PORTAL</span>

            <h1>Halo, <?= htmlspecialchars($nama_pasien); ?>! 👋</h1>

            <p>
                Selamat datang di portal pasien Innovation Dental Care.
                Pantau jadwal kontrol, konfirmasi kehadiran, atau ajukan perubahan jadwal
                melalui satu halaman ini.
            </p>
        </div>

        <div class="welcome-icon">🦷</div>

    </section>

    <!-- Menampilkan pesan berhasil atau gagal. -->
    <?php if ($pesan !== '') : ?>

        <div class="alert <?= htmlspecialchars($jenis_pesan); ?>">
            <?= htmlspecialchars($pesan); ?>
        </div>

    <?php endif; ?>

    <!-- Ringkasan jadwal pasien. -->
    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-icon">📅</div>

            <div>
                <strong><?= count($daftar_jadwal); ?></strong>
                <small>Total jadwal kontrol</small>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">🗓️</div>

            <div>
                <strong><?= $total_jadwal_aktif; ?></strong>
                <small>Jadwal masih aktif</small>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">🔔</div>

            <div>
                <strong><?= $total_menunggu; ?></strong>
                <small>Menunggu konfirmasi</small>
            </div>
        </div>

    </section>

    <!-- Daftar seluruh jadwal kontrol pasien. -->
    <section class="section-card" id="jadwal">

        <div class="section-heading">
            <div>
                <h2>Jadwal Kontrol Saya</h2>
                <p>Informasi jadwal, dokter, dan status kontrolmu.</p>
            </div>
        </div>

        <?php if (count($daftar_jadwal) > 0) : ?>

            <div class="schedule-list">

                <?php foreach ($daftar_jadwal as $jadwal) : ?>

                    <?php
                    $status_konfirmasi = $jadwal['status_konfirmasi'];
                    $status_kontrol = $jadwal['status_kontrol'];
                    ?>

                    <article class="schedule-card">

                        <div class="schedule-top">

                            <div class="schedule-date">

                                <div class="calendar-icon">📅</div>

                                <div>
                                    <strong>
                                        <?= date('d-m-Y', strtotime($jadwal['tanggal_kontrol'])); ?>
                                    </strong>

                                    <small>
                                        <?= date('l', strtotime($jadwal['tanggal_kontrol'])); ?>
                                    </small>
                                </div>

                            </div>

                            <div class="status-group">

                                <span class="status status-<?= htmlspecialchars($status_konfirmasi); ?>">
                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status_konfirmasi))); ?>
                                </span>

                                <span class="status status-<?= htmlspecialchars($status_kontrol); ?>">
                                    <?= htmlspecialchars(ucfirst($status_kontrol)); ?>
                                </span>

                            </div>

                        </div>

                        <!-- Informasi detail jadwal. -->
                        <div class="schedule-details">

                            <div>
                                <span class="detail-label">Waktu</span>

                                <span class="detail-value">
                                    <?= date('H:i', strtotime($jadwal['jam_mulai'])); ?> -
                                    <?= date('H:i', strtotime($jadwal['jam_selesai'])); ?> WIB
                                </span>
                            </div>

                            <div>
                                <span class="detail-label">Dokter</span>

                                <span class="detail-value">
                                    <?= htmlspecialchars($jadwal['nama_dokter']); ?>
                                </span>
                            </div>

                            <div>
                                <span class="detail-label">Status kehadiran</span>

                                <span class="detail-value">
                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status_konfirmasi))); ?>
                                </span>
                            </div>

                        </div>

                        <?php if ($status_kontrol === 'terjadwal') : ?>

                            <!-- Tombol konfirmasi kehadiran. -->
                            <div class="schedule-actions">

                                <?php if ($status_konfirmasi === 'menunggu') : ?>

                                    <form method="POST"
                                          onsubmit="return confirm('Apakah kamu yakin dapat hadir pada jadwal kontrol ini?');">

                                        <input type="hidden" name="aksi" value="konfirmasi">

                                        <input type="hidden"
                                               name="id_jadwal"
                                               value="<?= (int) $jadwal['id_jadwal']; ?>">

                                        <button type="submit" class="btn btn-confirm">
                                            ✓ Konfirmasi Hadir
                                        </button>

                                    </form>

                                <?php elseif ($status_konfirmasi === 'hadir') : ?>

                                    <span class="pending-text">
                                        Kehadiran sudah dikonfirmasi.
                                    </span>

                                <?php elseif ($status_konfirmasi === 'mengajukan_perubahan') : ?>

                                    <span class="pending-text">
                                        Pengajuan perubahan sedang menunggu keputusan admin.
                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- Formulir pengajuan perubahan jadwal. -->
                            <?php if ($status_konfirmasi !== 'mengajukan_perubahan') : ?>

                                <details class="change-panel">

                                    <summary>Ajukan Perubahan Jadwal</summary>

                                    <form method="POST" class="change-form">

                                        <input type="hidden" name="aksi" value="pengajuan">

                                        <input type="hidden"
                                               name="id_jadwal"
                                               value="<?= (int) $jadwal['id_jadwal']; ?>">

                                        <h3>Formulir Pengajuan Perubahan</h3>

                                        <p>
                                            Jadwal saat ini:
                                            <?= date('d-m-Y', strtotime($jadwal['tanggal_kontrol'])); ?>,
                                            <?= date('H:i', strtotime($jadwal['jam_mulai'])); ?> -
                                            <?= date('H:i', strtotime($jadwal['jam_selesai'])); ?> WIB.
                                        </p>

                                        <div class="form-grid">

                                            <div class="form-group">

                                                <label for="tanggal_baru_<?= (int) $jadwal['id_jadwal']; ?>">
                                                    Tanggal pengajuan baru
                                                </label>

                                                <input
                                                    type="date"
                                                    id="tanggal_baru_<?= (int) $jadwal['id_jadwal']; ?>"
                                                    name="tanggal_baru"
                                                    min="<?= date('Y-m-d'); ?>"
                                                    required
                                                >

                                                <small class="form-hint">
                                                    Klinik beroperasi Senin sampai Sabtu.
                                                </small>

                                            </div>

                                            <div class="form-group">

                                                <label for="jam_mulai_<?= (int) $jadwal['id_jadwal']; ?>">
                                                    Jam mulai
                                                </label>

                                                <input
                                                    type="time"
                                                    id="jam_mulai_<?= (int) $jadwal['id_jadwal']; ?>"
                                                    name="jam_mulai_baru"
                                                    min="18:00"
                                                    max="21:00"
                                                    required
                                                >

                                            </div>

                                            <div class="form-group">

                                                <label for="jam_selesai_<?= (int) $jadwal['id_jadwal']; ?>">
                                                    Jam selesai
                                                </label>

                                                <input
                                                    type="time"
                                                    id="jam_selesai_<?= (int) $jadwal['id_jadwal']; ?>"
                                                    name="jam_selesai_baru"
                                                    min="18:00"
                                                    max="21:00"
                                                    required
                                                >

                                            </div>

                                            <div class="form-group full">

                                                <label for="alasan_<?= (int) $jadwal['id_jadwal']; ?>">
                                                    Alasan perubahan jadwal
                                                </label>

                                                <textarea
                                                    id="alasan_<?= (int) $jadwal['id_jadwal']; ?>"
                                                    name="alasan"
                                                    placeholder="Tuliskan alasan mengapa kamu ingin mengubah jadwal kontrol..."
                                                    maxlength="10000"
                                                    required
                                                ></textarea>

                                            </div>

                                        </div>

                                        <!-- Tombol kirim dan batal. -->
                                        <div class="form-actions">

                                            <button type="submit" class="btn btn-submit">
                                                Kirim Pengajuan
                                            </button>

                                            <button
                                                type="button"
                                                class="btn btn-cancel"
                                                onclick="this.closest('details').open = false;"
                                            >
                                                Batal
                                            </button>

                                        </div>

                                    </form>

                                </details>

                            <?php endif; ?>

                        <?php else : ?>

                            <div class="schedule-actions">
                                <span class="no-action">
                                    Jadwal ini sudah tidak memerlukan tindakan.
                                </span>
                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else : ?>

            <div class="empty-state">

                <span>🗓️</span>

                <strong>Belum Ada Jadwal Kontrol</strong>

                <p>
                    Jadwal kontrolmu belum tersedia.
                    Silakan hubungi klinik untuk informasi lebih lanjut.
                </p>

            </div>

        <?php endif; ?>

    </section>

    <footer>
        © <?= date('Y'); ?> Innovation Dental Care Pontianak
    </footer>

</main>

</body>
</html>
