
<?php
session_start();

// Cek hak akses admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Koneksi database
require_once __DIR__ . "/../../config/database.php";

// Ambil data pasien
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

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data pasien: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pasien - Innovation Dental Care</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/style.css">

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

<body class="admin-page">

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="admin-sidebar">

        <a href="../dashboard.php" class="admin-brand">
            <img src="../../assets/images/Logo-IDC.png" alt="Logo Klinik">
            <span>INNOVATION<br>DENTAL CARE</span>
        </a>

        <div class="sidebar-label">MENU UTAMA</div>

        <nav class="admin-menu">

            <a href="../dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <a href="index.php" class="active">
                <span>♙</span> Data Pasien
            </a>

            <a href="../dokter/index.php">
                <span>✚</span> Data Dokter
            </a>

            <a href="../jadwal/index.php">
                <span>▣</span> Jadwal Kontrol
            </a>

            <a href="../pengajuan/index.php">
                <span>↻</span> Pengajuan Perubahan
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="../../auth/logout.php"
               onclick="return confirm('Apakah kamu yakin ingin logout?');">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <!-- TOPBAR -->
        <header class="admin-topbar">

            <div>
                <span class="admin-greeting">ADMINISTRATOR PANEL</span>
                <h2>Data Pasien</h2>
            </div>

            <div class="admin-profile">
                <div class="profile-icon">A</div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin'); ?>
                    </strong>
                    <small>Administrator</small>
                </div>
            </div>

        </header>

        <!-- KONTEN DATA PASIEN -->
        <section class="admin-content-card">

            <div class="content-heading">

                <div>
                    <h3>Daftar Pasien</h3>
                    <p>Kelola data pasien Innovation Dental Care.</p>
                </div>

                <a href="tambah.php" class="patient-add-button">
                    + Tambah Pasien
                </a>

            </div>

            <!-- TABEL PASIEN -->
            <div class="admin-table-wrapper">

                <table class="admin-table patient-table">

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

                    <tbody>

                        <?php if (mysqli_num_rows($result) > 0) { ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                                <?php
                                $status = strtolower(
                                    str_replace(' ', '_', $row['status_pasien'])
                                );

                                $status_tampil = ucfirst(
                                    str_replace('_', ' ', $row['status_pasien'])
                                );
                                ?>

                                <tr>

                                    <td><?= $no++; ?></td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($row['nama_lengkap']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['username']); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['email']); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['no_telepon']); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['jenis_perawatan']); ?>
                                    </td>

                                    <td>

                                        <span class="patient-status status-pasien-<?= htmlspecialchars($status); ?>">
                                            <?= htmlspecialchars($status_tampil); ?>
                                        </span>

                                        <?php if ($status === 'tidak_aktif') { ?>
                                            <small class="patient-inactive-message">
                                                Pasien sudah tidak aktif.
                                            </small>
                                        <?php } ?>

                                    </td>

                                    <td class="patient-actions">

                                        <a
                                            href="edit.php?id=<?= (int) $row['id_pasien']; ?>"
                                            class="patient-edit-button">
                                            Edit
                                        </a>

                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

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

        <!-- FOOTER -->
        <footer class="admin-footer">
            © <?= date('Y'); ?> Innovation Dental Care Pontianak
        </footer>

    </main>

</div>

</body>
</html>
