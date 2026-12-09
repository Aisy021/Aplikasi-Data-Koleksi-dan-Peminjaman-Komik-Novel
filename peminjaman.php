<?php
session_start();
require_once "config/koneksi.php";

$pesan = $_SESSION['pesan'] ?? "";
$jenisPesan = $_SESSION['jenisPesan'] ?? "";
unset($_SESSION['pesan'], $_SESSION['jenisPesan']);

// AMBIL DAFTAR PEMINJAM DARI DATABASE
$daftarTeman = [];
$queryPeminjam = mysqli_query($conn, "SELECT * FROM peminjam ORDER BY 1 ASC");
if ($queryPeminjam) {
    while ($p = mysqli_fetch_assoc($queryPeminjam)) {
        $namaPeminjam = $p['nama_peminjam'] ?? $p['nama'] ?? '';
        if ($namaPeminjam !== '') {
            $daftarTeman[] = $namaPeminjam;
        }
    }
}
if (empty($daftarTeman)) {
    $daftarTeman = ["Teman 1", "Teman 2", "Teman 3"];
}

// AMBIL DAFTAR KOLEKSI DARI DATABASE
$daftarKoleksi = [];
$queryKoleksi = mysqli_query($conn, "SELECT * FROM koleksi ORDER BY 1 ASC");
if ($queryKoleksi) {
    while ($k = mysqli_fetch_assoc($queryKoleksi)) {
        $judulKoleksi = $k['judul_buku'] ?? $k['judul'] ?? '';
        if ($judulKoleksi !== '') {
            $daftarKoleksi[] = $judulKoleksi;
        }
    }
}
if (empty($daftarKoleksi)) {
    $daftarKoleksi = ["Komik Contoh", "Novel Contoh"];
}

// SIMPAN PEMINJAMAN (PRG pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_peminjaman'])) {

    $nama = trim($_POST['namaTeman'] ?? '');
    $judul = trim($_POST['judulBuku'] ?? '');
    $tanggalPinjam = $_POST['tanggalPinjam'] ?? '';
    $batasKembali = $_POST['batasKembali'] ?? '';

    if ($batasKembali < $tanggalPinjam) {
        $_SESSION['pesan'] = "Batas pengembalian tidak boleh sebelum tanggal pinjam.";
        $_SESSION['jenisPesan'] = "danger";
    } else {
        $status = "Dipinjam";

        $query = "INSERT INTO peminjaman
        (nama_peminjam, judul_buku, tanggal_pinjam, batas_kembali, status)
        VALUES (?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $query);

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt, "sssss",
                $nama, $judul, $tanggalPinjam, $batasKembali, $status
            );

            if (!mysqli_stmt_execute($stmt)) {
                $_SESSION['pesan'] = "Gagal menyimpan: " . mysqli_stmt_error($stmt);
                $_SESSION['jenisPesan'] = "danger";
            }

            mysqli_stmt_close($stmt);
        } else {
            $_SESSION['pesan'] = "Gagal menyiapkan query: " . mysqli_error($conn);
            $_SESSION['jenisPesan'] = "danger";
        }
    }

    header("Location: peminjaman.php");
    exit;
}

// SIMPAN PENGEMBALIAN (PRG pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengembalian'])) {

    $id = (int) ($_POST['pilihPeminjam'] ?? 0);
    $tanggalKembali = $_POST['tanggalKembali'] ?? '';

    $query = "UPDATE peminjaman
              SET tanggal_kembali = ?, status = 'Dikembalikan'
              WHERE id_peminjaman = ? AND status = 'Dipinjam'";

    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "si", $tanggalKembali, $id);
        if (!mysqli_stmt_execute($stmt)) {
            $_SESSION['pesan'] = "Gagal memperbarui pengembalian: " . mysqli_stmt_error($stmt);
            $_SESSION['jenisPesan'] = "danger";
        }
        mysqli_stmt_close($stmt);
    }

    header("Location: peminjaman.php");
    exit;
}

// DATA PEMINJAM AKTIF
$dataAktif = mysqli_query(
    $conn,
    "SELECT * FROM peminjaman
     WHERE status = 'Dipinjam'
     ORDER BY id_peminjaman DESC"
);

// SELURUH DATA PEMINJAMAN
$dataPeminjaman = mysqli_query(
    $conn,
    "SELECT * FROM peminjaman
     ORDER BY id_peminjaman DESC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman Komik & Novel</title>

    <link rel="stylesheet" href="aset/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            margin: 0;
            background: white;
        }

        .navbar {
            background: #007bff;
            height: 64px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }

        .sidebar {
            position: fixed;
            top: 64px;
            left: 0;
            bottom: 0;
            width: 220px;
            overflow-y: auto;
            background: #f8f9fa;
            border-right: 1px solid #212529;
            display: flex;
            flex-direction: column;
            z-index: 999;
        }

        .sidebar-link {
            transition: 0.2s;
        }

        .sidebar-link:hover {
            background-color: #dbeafe;
            color: #007bff !important;
        }

        .sidebar-link.active {
            background-color: #cfe2ff;
            color: #007bff !important;
        }

        .logout {
            margin-top: auto;
            border-top: 1px solid #212529;
            justify-content: center;
        }

        .isi-halaman {
            margin-left: 220px;
            padding: 32px;
            padding-top: 28px;
            min-height: calc(100vh - 45px);
            margin-top: 45px;
        }

        .form-header {
            background: #f3f3f3;
        }

        .table-responsive {
            width: 100%;
        }

        .table {
            min-width: 850px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 160px;
            }

            .isi-halaman {
                margin-left: 160px;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg border-bottom py-0">
        <div class="container-fluid">

            <span class="navbar-brand fw-bold text-white">
                Kelola Komik&Novel
            </span>

            <form class="d-flex mx-auto w-50" id="formSearch">
                <div class="position-relative w-100">

                    <button type="submit" class="btn position-absolute top-50 start-0 translate-middle-y p-0 ms-2">
                        <i class="bi bi-search"></i>
                    </button>

                    <input class="form-control ps-5"
                        type="search"
                        id="inputSearch"
                        placeholder="Cari Dashboard, Koleksi, Peminjam, Peminjaman, Laporan">
                </div>
            </form>

            <div class="p-2">
                <i class="bi bi-person-fill fs-2 text-white"></i>
            </div>

        </div>
    </nav>

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <nav class="nav flex-column">

            <a href="dashboard.php" class="nav-link sidebar-link text-dark border-bottom border-dark d-flex align-items-center gap-2 py-1 px-2">
                <i class="bi bi-house-door-fill"></i>
                <span>DASHBOARD</span>
            </a>

            <a href="koleksi.php" class="nav-link sidebar-link text-dark border-bottom border-dark d-flex align-items-center gap-2 py-1 px-2">
                <i class="bi bi-bookmark-check"></i>
                <span>KOLEKSI</span>
            </a>

            <a href="peminjam.php" class="nav-link sidebar-link text-dark border-bottom border-dark d-flex align-items-center gap-2 py-1 px-2">
                <i class="bi bi-people-fill"></i>
                <span>PEMINJAM</span>
            </a>

            <a href="peminjaman.php" class="nav-link sidebar-link text-dark border-bottom border-dark d-flex align-items-center gap-2 py-1 px-2">
                <i class="bi bi-arrow-left-right"></i>
                <span>PEMINJAMAN</span>
            </a>

            <a href="laporan.php" class="nav-link sidebar-link text-dark border-bottom border-dark d-flex align-items-center gap-2 py-1 px-2">
                <i class="bi bi-bar-chart-fill"></i>
                <span>LAPORAN</span>
            </a>

        </nav>

        <a href="login.php" class="nav-link sidebar-link logout text-dark d-flex align-items-center justify-content-center gap-2 py-1"
            onclick="sessionStorage.removeItem('sudahLogin')">
            <i class="bi bi-box-arrow-right"></i>
            <span>LOGOUT</span>
        </a>

    </aside>

    <!-- CONTENT -->
    <div class="isi-halaman">

        <h1 class="fs-3 fw-normal mb-4">
            Peminjam dan Pengembalian
        </h1>

        <!-- PESAN -->
        <?php if ($pesan !== "") { ?>
            <div class="alert alert-<?php echo htmlspecialchars($jenisPesan); ?>">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <!-- FORM PEMINJAMAN -->
        <div class="border border-dark mb-4" id="formPeminjamanBox">

            <div class="form-header fw-bold px-3 py-2 border-bottom border-dark">
                Form Peminjaman
            </div>

            <div class="p-3">

                <form method="POST" action="peminjaman.php" id="formPeminjaman">
                    <input type="hidden" name="simpan_peminjaman" value="1">

                    <div class="row g-3 mb-3">

                        <div class="col-md-6">
                            <label for="namaTeman" class="form-label">
                                Nama Teman
                            </label>

                            <select name="namaTeman" id="namaTeman" class="form-select" required>
                                <option value="">Pilih Nama Teman</option>

                                <?php foreach ($daftarTeman as $teman) { ?>
                                    <option value="<?php echo htmlspecialchars($teman); ?>">
                                        <?php echo htmlspecialchars($teman); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="judulBuku" class="form-label">
                                Judul Komik/Novel
                            </label>

                            <select name="judulBuku" id="judulBuku" class="form-select" required>
                                <option value="">Pilih Koleksi</option>

                                <?php foreach ($daftarKoleksi as $buku) { ?>
                                    <option value="<?php echo htmlspecialchars($buku); ?>">
                                        <?php echo htmlspecialchars($buku); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="tanggalPinjam" class="form-label">
                                Tanggal Pinjam
                            </label>

                            <input type="date" name="tanggalPinjam"
                                id="tanggalPinjam" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label for="batasKembali" class="form-label">
                                Batas Pengembalian
                            </label>

                            <input type="date" name="batasKembali"
                                id="batasKembali" class="form-control" required>
                        </div>

                    </div>

                    <div class="text-center">
                        <button type="submit" name="simpan_peminjaman"
                            class="btn btn-primary px-4">
                            Simpan Peminjaman
                        </button>
                    </div>

                </form>

            </div>
        </div>

        <!-- FORM PENGEMBALIAN -->
        <div class="border border-dark mb-4" id="formPengembalianBox">

            <div class="form-header fw-bold px-3 py-2 border-bottom border-dark">
                Form Pengembalian
            </div>

            <div class="p-3">

                <form method="POST" action="peminjaman.php" id="formPengembalian">
                    <input type="hidden" name="simpan_pengembalian" value="1">

                    <div class="row g-3 align-items-end">

                        <div class="col-md-6">
                            <label for="pilihPeminjam" class="form-label">
                                Peminjam
                            </label>

                            <select name="pilihPeminjam" id="pilihPeminjam"
                                class="form-select" required>

                                <option value="">Pilih Peminjam</option>

                                <?php while ($aktif = mysqli_fetch_assoc($dataAktif)) { ?>
                                    <option value="<?php echo (int) $aktif['id_peminjaman']; ?>">
                                        <?php echo htmlspecialchars(
                                            ($aktif['nama_peminjam'] ?? '') . " - " .
                                            ($aktif['judul_buku'] ?? '')
                                        ); ?>
                                    </option>
                                <?php } ?>

                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="tanggalKembali" class="form-label">
                                Tanggal Pengembalian
                            </label>

                            <input type="date" name="tanggalKembali"
                                id="tanggalKembali" class="form-control" required>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" name="simpan_pengembalian"
                                class="btn btn-primary w-100">
                                Simpan
                            </button>
                        </div>

                    </div>

                </form>

            </div>
        </div>

        <!-- DAFTAR PEMINJAM -->
        <div class="border border-dark">

            <div class="form-header fw-bold px-3 py-2 border-bottom border-dark">
                Daftar Peminjam
            </div>

            <div class="table-responsive p-2">

                <table class="table table-bordered text-center align-middle mb-0">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul</th>
                            <th>Peminjam</th>
                            <th>Tanggal Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php
                        $no = 1;

                        while ($row = mysqli_fetch_assoc($dataPeminjaman)) {
                        ?>

                            <tr>
                                <td><?php echo $no++; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($row['judul_buku'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['nama_peminjam'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['tanggal_pinjam'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['batas_kembali'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['status'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?php if (($row['status'] ?? '') == 'Dipinjam') { ?>
                                        <button type="button"
                                            class="btn btn-secondary btn-sm btn-kembalikan"
                                            onclick="pilihUntukKembali(<?php echo (int) $row['id_peminjaman']; ?>)">
                                            Kembalikan
                                        </button>
                                    <?php } else { ?>
                                        <span>-</span>
                                    <?php } ?>
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>
        </div>

    </div>

    <script src="aset/js/bootstrap.bundle.min.js"></script>
    <script src="aset/js/search.js"></script>
    <script>
        function pilihUntukKembali(idPeminjaman) {
            const selectPeminjam = document.getElementById('pilihPeminjam');
            const inputTanggal = document.getElementById('tanggalKembali');
            const boxPengembalian = document.getElementById('formPengembalianBox');

            if (selectPeminjam) {
                selectPeminjam.value = String(idPeminjaman);
            }

            if (inputTanggal && !inputTanggal.value) {
                const today = new Date().toISOString().split('T')[0];
                inputTanggal.value = today;
            }

            if (boxPengembalian) {
                boxPengembalian.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            if (inputTanggal) {
                setTimeout(() => inputTanggal.focus(), 150);
            }
        }

        function aktifkanEnterSubmit(formId) {
            const form = document.getElementById(formId);
            if (!form) return;

            form.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'BUTTON') {
                    e.preventDefault();
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }
            });
        }

        aktifkanEnterSubmit('formPeminjaman');
        aktifkanEnterSubmit('formPengembalian');

        document.querySelectorAll('.btn-kembalikan').forEach(function (btn) {
            btn.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    btn.click();
                }
            });
        });
    </script>

</body>
</html>
