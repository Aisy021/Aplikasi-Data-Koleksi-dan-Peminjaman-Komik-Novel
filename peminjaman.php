<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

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

// SIMPAN PEMINJAMAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_peminjaman'])) {

    $nama = trim($_POST['namaTeman'] ?? '');
    $judul = trim($_POST['judulBuku'] ?? '');
    $tanggalPinjam = $_POST['tanggalPinjam'] ?? '';
    $batasKembali = $_POST['batasKembali'] ?? '';

    if (empty($tanggalPinjam) || empty($batasKembali)) {
        $_SESSION['pesan'] = "Tanggal pinjam dan batas pengembalian wajib diisi.";
        $_SESSION['jenisPesan'] = "danger";

    } elseif ($batasKembali < $tanggalPinjam) {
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
                $stmt,
                "sssss",
                $nama,
                $judul,
                $tanggalPinjam,
                $batasKembali,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['pesan'] = "Data peminjaman berhasil disimpan!";
                $_SESSION['jenisPesan'] = "success";
            } else {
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

// SIMPAN PENGEMBALIAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengembalian'])) {

    $id = (int) ($_POST['pilihPeminjam'] ?? 0);
    $tanggalKembali = $_POST['tanggalKembali'] ?? '';

    // CEK DATA PEMINJAMAN
    $queryCek = mysqli_prepare(
        $conn,
        "SELECT tanggal_pinjam, status
         FROM peminjaman
         WHERE id_peminjaman = ?"
    );

    if ($queryCek) {

        mysqli_stmt_bind_param($queryCek, "i", $id);
        mysqli_stmt_execute($queryCek);

        mysqli_stmt_bind_result(
            $queryCek,
            $tanggalPinjamDB,
            $statusDB
        );

        $dataDitemukan = mysqli_stmt_fetch($queryCek);

        mysqli_stmt_close($queryCek);

        // CEK APAKAH DATA DITEMUKAN
        if (!$dataDitemukan || $statusDB != 'Dipinjam') {

            $_SESSION['pesan'] = "Data peminjaman tidak ditemukan atau sudah dikembalikan.";
            $_SESSION['jenisPesan'] = "warning";

        // CEK TANGGAL KOSONG
        } elseif (empty($tanggalKembali)) {

            $_SESSION['pesan'] = "Tanggal pengembalian wajib diisi.";
            $_SESSION['jenisPesan'] = "danger";

        // CEK TANGGAL PENGEMBALIAN
        } elseif ($tanggalKembali < $tanggalPinjamDB) {

            $_SESSION['pesan'] = "Tanggal pengembalian tidak boleh sebelum tanggal pinjam.";
            $_SESSION['jenisPesan'] = "danger";

        } else {

            // SIMPAN PENGEMBALIAN
            $query = "UPDATE peminjaman
                      SET tanggal_kembali = ?, status = 'Dikembalikan'
                      WHERE id_peminjaman = ?
                      AND status = 'Dipinjam'";

            $stmt = mysqli_prepare($conn, $query);

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "si",
                    $tanggalKembali,
                    $id
                );

                if (mysqli_stmt_execute($stmt)) {

                    if (mysqli_stmt_affected_rows($stmt) > 0) {

                        $_SESSION['pesan'] = "Pengembalian berhasil disimpan!";
                        $_SESSION['jenisPesan'] = "success";

                    } else {

                        $_SESSION['pesan'] = "Pengembalian gagal disimpan.";
                        $_SESSION['jenisPesan'] = "warning";

                    }

                } else {

                    $_SESSION['pesan'] = "Gagal memperbarui pengembalian: " . mysqli_stmt_error($stmt);
                    $_SESSION['jenisPesan'] = "danger";

                }

                mysqli_stmt_close($stmt);

            } else {

                $_SESSION['pesan'] = "Gagal menyiapkan query: " . mysqli_error($conn);
                $_SESSION['jenisPesan'] = "danger";

            }
        }

    } else {

        $_SESSION['pesan'] = "Gagal memeriksa data peminjaman.";
        $_SESSION['jenisPesan'] = "danger";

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
    <title>Aplikasi Data Koleksi</title>
    <link rel="stylesheet" href="aset/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            background-color: #f4f8ff;
            overflow-x: hidden;
        }
        /* NAVBAR */
        .navbar {
            background: #003c7c;
            height: 65px;
            min-height: 65px;
            max-height: 65px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
        }
        .navbar .container-fluid {
            height: 65px;
            display: flex;
            align-items: center;
        }
        /* PAGE LAYOUT */
        .page-layout {
            display: flex;
            margin-top: 65px;
            min-height: calc(100vh - 65px);
        }
        /* SIDEBAR */
        aside {
            width: 220px;
            min-width: 220px;
            height: calc(100vh - 65px);
            position: fixed;
            top: 65px;
            left: 0;
            background-color: #f8faff;
            overflow-y: auto;
            z-index: 1020;
            border-radius: 0 20px 20px 0;
        }
        .sidebar-link {
            transition: 0.2s;
            color: #003c7c !important;
            font-weight: 500;
        }
        .sidebar-link:hover {
            background-color: #cfe2ff;
            color: #003c7c !important;
        }
        .sidebar-link.active {
            background-color: #cfe2ff;
            color: #003c7c !important;
            font-weight: bold;
            border-left: 4px solid #007bff;
        }
        /* CONTENT */
        .content-area {
            margin-left: 220px;
            padding: 24px;
            width: calc(100% - 220px);
            min-width: 0;
            min-height: calc(100vh - 58px);
        }
        /* FORM */
        .form-koleksi {
            width: 100%;
            background-color: white;
            border: 1px solid #d5e2f3;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        .form-header {
            background-color: #dceaff;
            color: #173b73;
            padding: 12px 16px;
            border-bottom: 1px solid #cbdcf2;
        }
        .form-koleksi .form-control,
        .form-koleksi .form-select {
            border-color: #d5e2f3;
        }
        .form-koleksi .form-control:focus,
        .form-koleksi .form-select:focus {
            border-color: #80b5ff;
            box-shadow: 0 0 0 0.15rem rgba(0, 123, 255, 0.15);
        }
        /* TABLE */
        .table-responsive {
            width: 100%;
            border: 1px solid #d5e2f3;
            border-radius: 10px;
            overflow-x: auto;
            background-color: white;
        }
        .table {
            width: 100%;
            min-width: 850px;
            table-layout: fixed;
            margin-bottom: 0;
            border-color: #dce5f0;
        }
        .table thead th {
            background-color: #dceaff;
            color: #173b73;
            padding: 13px 8px;
            font-weight: 600;
            vertical-align: middle;
            border-bottom: 1px solid #cbdcf2;
        }
        .table tbody td {
            padding: 12px 8px;
            vertical-align: middle;
        }
        .table tbody tr:hover {
            background-color: #edf4ff;
        }
        /* STATUS PEMINJAMAN */
        .status-dipinjam {
            background-color: #ffc107;
            color: #212529;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        .status-dikembalikan {
            background-color: #198754;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        /* TOMBOL KEMBALIKAN */
        .btn-kembalikan {
            background-color: #20a995;
            border-color: #20a995;
            color: white;
        }
        .btn-kembalikan:hover {
            background-color: #168b7a;
            border-color: #168b7a;
            color: white;
        }
        /* RESPONSIVE */
        @media (max-width: 768px) {
            aside {
                width: 170px;
                min-width: 170px;
            }
            .content-area {
                margin-left: 170px;
                width: calc(100% - 170px);
                padding: 15px;
            }
            .navbar .formSearch {
                width: 40%;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg border-bottom py-0">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold text-white">
                <i class="bi bi-book-half fs-4"></i>
                Kelola Komik&Novel
            </span>
            <form class="d-flex mx-auto w-50" id="formSearch">
                <div class="position-relative w-100">
                    <button type="submit" class="btn position-absolute top-50 start-0 translate-middle-y p-0 ms-2">
                        <i class="bi bi-search"></i>
                    </button>
                    <input class="form-control ps-5" type="search" id="inputSearch" placeholder="Cari Dashboard, Genre, Koleksi, Peminjam, Peminjaman, Laporan">
                </div>
            </form>
        </div>
    </nav>
    <!-- PAGE LAYOUT -->
    <div class="page-layout">
        <!-- SIDEBAR -->
        <aside class="border-end d-flex flex-column">
            <nav class="nav flex-column">
                <a href="dashboard.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-house-door-fill"></i>
                    <span>DASHBOARD</span>
                </a>
                <a href="genre.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-tags-fill"></i>
                    <span>GENRE</span>
                </a>
                <a href="koleksi.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-bookmark-check"></i>
                    <span>KOLEKSI</span>
                </a>
                <a href="peminjam.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-people-fill"></i>
                    <span>PEMINJAM</span>
                </a>
                <a href="peminjaman.php" class="nav-link sidebar-link active d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-arrow-left-right"></i>
                    <span>PEMINJAMAN</span>
                </a>
                <a href="laporan.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-bar-chart-fill"></i>
                    <span>LAPORAN</span>
                </a>
            </nav>
            <a href="login.php" class="nav-link sidebar-link mt-auto border-top d-flex align-items-center justify-content-center gap-2 py-3"
                onclick="sessionStorage.removeItem('sudahLogin')">
                <i class="bi bi-box-arrow-right"></i>
                <span>LOGOUT</span>
            </a>
        </aside>
        <!-- CONTENT -->
        <div class="content-area">
            <!-- PESAN -->
            <?php if ($pesan !== "") { ?>

                <div class="alert alert-<?php echo htmlspecialchars($jenisPesan); ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($pesan); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">
                    </button>
                </div>
            <?php } ?>
            <!-- FORM PEMINJAMAN -->
            <div class="form-koleksi" id="formPeminjamanBox">
                <div class="form-header fw-bold">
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
                                <input type="date" name="tanggalPinjam" id="tanggalPinjam" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="batasKembali" class="form-label">
                                    Batas Pengembalian
                                </label>
                                <input type="date" name="batasKembali" id="batasKembali" class="form-control" required>
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" name="simpan_peminjaman" class="btn btn-primary btn-sm px-4">
                                Simpan Peminjaman
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- FORM PENGEMBALIAN -->
            <div class="form-koleksi" id="formPengembalianBox">
                <div class="form-header fw-bold">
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
                                <select name="pilihPeminjam" id="pilihPeminjam" class="form-select" required>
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
                                <input type="date" name="tanggalKembali" id="tanggalKembali" class="form-control" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" name="simpan_pengembalian" class="btn btn-primary btn-sm w-100">
                                    Simpan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!-- DAFTAR PEMINJAM -->
            <div class="form-koleksi">
                <div class="form-header fw-bold">
                    Daftar Peminjam
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead>
                            <tr>
                                <th style="width: 6%;">No</th>
                                <th style="width: 20%;">Judul</th>
                                <th style="width: 16%;">Peminjam</th>
                                <th style="width: 15%;">Tanggal Pinjam</th>
                                <th style="width: 15%;">Batas Kembali</th>
                                <th style="width: 14%;">Status</th>
                                <th style="width: 14%;">Aksi</th>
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
                                        <?php if (($row['status'] ?? '') == 'Dipinjam') { ?>
                                            <span class="status-dipinjam">
                                                Dipinjam
                                            </span>
                                        <?php } elseif (($row['status'] ?? '') == 'Dikembalikan') { ?>
                                            <span class="status-dikembalikan">
                                                Dikembalikan
                                            </span>
                                        <?php } else { ?>
                                            <?php echo htmlspecialchars($row['status'] ?? '-'); ?>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if (($row['status'] ?? '') == 'Dipinjam') { ?>
                                            <button type="button" class="btn btn-kembalikan btn-sm"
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
    </div>
    <!-- JAVASCRIPT -->
    <script src="aset/js/bootstrap.bundle.min.js"></script>
    <script src="aset/js/search.js"></script>
    <script src="aset/js/peminjaman.js"></script>
</body>
</html>
