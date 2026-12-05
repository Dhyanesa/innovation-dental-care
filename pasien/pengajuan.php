    </div>

    <!-- HERO -->
    <section class="welcome-banner">
        <h1>Ajukan Perubahan Jadwal 📝</h1>

        <p>
            Jika kamu berhalangan hadir pada jadwal kontrol yang telah
            ditentukan, silakan ajukan perubahan jadwal dengan mengisi
            tanggal, waktu, dan alasan pengajuan.
        </p>
    </section>

    <!-- FORM -->
    <section class="content-card">

        <div class="card-heading">
            <h3>Formulir Pengajuan Perubahan</h3>
            <p>Lengkapi informasi berikut untuk mengajukan perubahan jadwal kontrol.</p>
        </div>

        <div class="schedule-info">
            <h4>📅 Jadwal Kontrol Saat Ini</h4>

            <p>
                Tanggal:
                <strong>
                    <?= date('d-m-Y', strtotime($data_jadwal['tanggal_kontrol'])); ?>
                </strong>
            </p>

            <p>
                Waktu:
                <strong>
                    <?= date('H:i', strtotime($data_jadwal['jam_mulai'])); ?>
                    -
                    <?= date('H:i', strtotime($data_jadwal['jam_selesai'])); ?> WIB
                </strong>
            </p>
        </div>

        <?php if (!empty($pesan)) : ?>
            <div class="alert <?= $jenis_pesan; ?>">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label for="tanggal_baru">Tanggal Pengajuan Baru</label>

                <input
                    type="date"
                    id="tanggal_baru"
                    name="tanggal_baru"
                    min="<?= date('Y-m-d'); ?>"
                    value="<?= htmlspecialchars($_POST['tanggal_baru'] ?? ''); ?>"
                    required
                >

                <small class="form-hint">
                    Klinik beroperasi setiap Senin sampai Sabtu.
                </small>
            </div>

            <div class="schedule-info">
                <h4>🕒 Waktu Pelayanan Klinik</h4>
                <p>
                    Jam pelayanan: <strong>18.00-21.00 WIB</strong>.
                    Kamu tidak perlu memilih jam mulai dan selesai.
                    Silakan datang kapan saja selama jam operasional klinik.
                </p>
            </div>

            <div class="form-group">
                <label for="alasan">Alasan Perubahan Jadwal</label>

                <textarea
                    id="alasan"
                    name="alasan"
                    placeholder="Tuliskan alasan mengapa kamu ingin mengubah jadwal kontrol..."
                    required
                ><?= htmlspecialchars($_POST['alasan'] ?? ''); ?></textarea>

                <small class="form-hint">
                    Jelaskan alasan pengajuan agar admin dapat mempertimbangkannya.
                </small>
            </div>

            <div class="form-actions">

                <button type="submit" class="btn-submit">
                    Kirim Pengajuan
                </button>

                <a href="jadwal.php" class="btn-cancel">
                    Batal
                </a>

            </div>

        </form>

    </section>

</main>

</body>
</html>
