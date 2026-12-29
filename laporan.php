<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_once "config/koneksi.php";

// Ambil nilai filter dari form (GET)
$filterGenre   = trim($_GET['genre'] ?? '');
$filterStatus  = trim($_GET['status'] ?? '');
$tanggalMulai  = trim($_GET['tanggalMulai'] ?? '');
$tanggalAkhir  = trim($_GET['tanggalAkhir'] ?? '');

// 1. Ambil daftar genre dari tabel genre
$mapGenre = [];
$daftarGenre = [];
$qGenre = mysqli_query($conn, "SELECT * FROM genre ORDER BY 1 ASC");

if ($qGenre) {
    while ($g = mysqli_fetch_assoc($qGenre)) {
        $idGenre = $g['id_genre'] ?? $g['id'] ?? null;
        $namaGenre = trim(
            $g['nama_genre'] ??
            $g['genre'] ??
            $g['nama'] ??
            $g['jenis'] ??
            ''
        );
        if ($namaGenre !== '') {
            if (!in_array(strtolower($namaGenre), array_map('strtolower', $daftarGenre), true)) {
                $daftarGenre[] = $namaGenre;
            }
            if ($idGenre !== null) {
                $mapGenre[(string) $idGenre] = $namaGenre;
            }
            $mapGenre[strtolower($namaGenre)] = $namaGenre;
        }
    }
}
// 2. Ambil data koleksi dan hubungkan ke nama genre
$koleksiList = [];
$qKoleksi = mysqli_query($conn, "SELECT * FROM koleksi ORDER BY 1 ASC");

if ($qKoleksi) {
    while ($k = mysqli_fetch_assoc($qKoleksi)) {
        $judul = trim($k['judul_buku'] ?? $k['judul'] ?? $k['nama_koleksi'] ?? '');
        $idGenreKoleksi = $k['id_genre'] ?? $k['genre_id'] ?? null;
        $rawGenre = trim(
            $k['genre'] ??
            $k['nama_genre'] ??
            $k['jenis'] ??
            $k['kategori'] ??
            ''
        );
        if ($idGenreKoleksi !== null && isset($mapGenre[(string) $idGenreKoleksi])) {
            $genre = $mapGenre[(string) $idGenreKoleksi];
        } elseif ($rawGenre !== '' && isset($mapGenre[strtolower($rawGenre)])) {
            $genre = $mapGenre[strtolower($rawGenre)];
        } else {
            $genre = $rawGenre !== '' ? $rawGenre : '-';
        }
        if ($judul !== '') {
            $koleksiList[strtolower($judul)] = [
                'judul' => $judul,
                'genre' => $genre
            ];
        }
    }
}
// 3. Ambil seluruh data peminjaman
$peminjamanList = [];
$judulPernahDipinjamAktif = [];

$qPinjam = mysqli_query($conn, "SELECT * FROM peminjaman ORDER BY id_peminjaman DESC");

if ($qPinjam) {
    while ($p = mysqli_fetch_assoc($qPinjam)) {
        $judul = trim($p['judul_buku'] ?? $p['judul'] ?? '');
        $keyJudul = strtolower($judul);
        $genre = $koleksiList[$keyJudul]['genre'] ?? '-';
        $status = $p['status'] ?? '-';

        if ($status === 'Dipinjam') {
            $judulPernahDipinjamAktif[$keyJudul] = true;
        }
        $peminjamanList[] = [
            'judul'           => $judul,
            'genre'           => $genre,
            'status'          => $status,
            'tanggal_pinjam'  => $p['tanggal_pinjam'] ?? '-',
            'batas_kembali'   => $p['batas_kembali'] ?? '-',
            'tanggal_kembali' => $p['tanggal_kembali'] ?? '-'
        ];
    }
}
// 4. Gabungkan data laporan
$semuaLaporan = $peminjamanList;

foreach ($koleksiList as $keyJudul => $itemKoleksi) {
    if (!isset($judulPernahDipinjamAktif[$keyJudul])) {
        $semuaLaporan[] = [
            'judul'           => $itemKoleksi['judul'],
            'genre'           => $itemKoleksi['genre'],
            'status'          => 'Tersedia',
            'tanggal_pinjam'  => '-',
            'batas_kembali'   => '-',
            'tanggal_kembali' => '-'
        ];
    }
}

// 5. Terapkan filter
$hasilLaporan = array_filter($semuaLaporan, function ($row) use ($filterGenre, $filterStatus, $tanggalMulai, $tanggalAkhir) {
    if ($filterGenre !== '' && strcasecmp($row['genre'], $filterGenre) !== 0) {
        return false;
    }

    if ($filterStatus !== '' && strcasecmp($row['status'], $filterStatus) !== 0) {
        return false;
    }

    if ($tanggalMulai !== '') {
        if ($row['tanggal_pinjam'] === '-' || $row['tanggal_pinjam'] < $tanggalMulai) {
            return false;
        }
    }

    if ($tanggalAkhir !== '') {
        if ($row['tanggal_pinjam'] === '-' || $row['tanggal_pinjam'] > $tanggalAkhir) {
            return false;
        }
    }

    return true;
});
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
- {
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
            min-height: calc(100vh - 65px);
        }
        /* CARD / FORM */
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
        /* STATUS BADGE (DISAMAKAN DENGAN PEMINJAMAN) */
        .status-dipinjam {
            background-color: #ffc107;
            color: #212529;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        .status-dikembalikan,
        .status-tersedia {
            background-color: #198754;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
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
                <a href="peminjaman.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-arrow-left-right"></i>
                    <span>PEMINJAMAN</span>
                </a>
                <a href="laporan.php" class="nav-link sidebar-link active d-flex align-items-center gap-2 py-2 px-3">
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
            <!-- FILTER LAPORAN -->
            <div class="form-koleksi" id="filterLaporanBox">
                <div class="form-header fw-bold">
                    Filter Laporan
                </div>
                <div class="p-3">
                    <form method="GET" action="" id="formFilter">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="filterGenre" class="form-label">
                                    Genre
                                </label>
                                <select name="genre" id="filterGenre" class="form-select">
                                    <option value="">Semua Genre</option>
                                    <?php foreach ($daftarGenre as $namaGenreOption) { ?>
                                        <option value="<?php echo htmlspecialchars($namaGenreOption); ?>"
                                            <?php echo strcasecmp($filterGenre, $namaGenreOption) === 0 ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($namaGenreOption); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="filterStatus" class="form-label">
                                    Status
                                </label>
                                <select name="status" id="filterStatus" class="form-select">
                                    <option value="">Semua Status</option>
                                    <option value="Tersedia" <?php echo $filterStatus === 'Tersedia' ? 'selected' : ''; ?>>Tersedia</option>
                                    <option value="Dipinjam" <?php echo $filterStatus === 'Dipinjam' ? 'selected' : ''; ?>>Dipinjam</option>
                                    <option value="Dikembalikan" <?php echo $filterStatus === 'Dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="tanggalMulai" class="form-label">
                                    Dari Tanggal
                                </label>
                                <input type="date" name="tanggalMulai" id="tanggalMulai" class="form-control" 
                                    value="<?php echo htmlspecialchars($tanggalMulai); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="tanggalAkhir" class="form-label">
                                    Sampai Tanggal
                                </label>
                                <input type="date" name="tanggalAkhir" id="tanggalAkhir" class="form-control"
                                    value="<?php echo htmlspecialchars($tanggalAkhir); ?>">
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary btn-sm px-4 me-2">
                                Tampilkan Laporan
                            </button>
                            <a href="laporan.php" class="btn btn-light border btn-sm px-4">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            <!-- HASIL LAPORAN -->
            <div class="form-koleksi" id="hasilLaporanBox">
                <div class="form-header fw-bold">
                    Hasil Laporan
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead>
                            <tr>
                                <th style="width: 7%;">No.</th>
                                <th style="width: 21%;">Judul</th>
                                <th style="width: 14%;">Genre</th>
                                <th style="width: 15%;">Status</th>
                                <th style="width: 14%;">Tanggal Pinjam</th>
                                <th style="width: 14%;">Batas Kembali</th>
                                <th style="width: 15%;">Tanggal Kembali</th>
                            </tr>
                        </thead>
                        <tbody id="hasilLaporan">
                            <?php
                            $no = 1;

                            if (count($hasilLaporan) > 0) {
                                foreach ($hasilLaporan as $row) {
                                    $status = $row['status'] ?: '-';

                                    if ($status === 'Dipinjam') {
                                        $classStatus = 'status-dipinjam';
                                    } elseif ($status === 'Tersedia') {
                                        $classStatus = 'status-tersedia';
                                    } elseif ($status === 'Dikembalikan') {
                                        $classStatus = 'status-dikembalikan';
                                    } else {
                                        $classStatus = '';
                                    }
                            ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($row['judul'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['genre'] ?: '-'); ?></td>
                                    <td>
                                        <?php if ($classStatus !== '') { ?>
                                            <span class="<?php echo $classStatus; ?>">
                                                <?php echo htmlspecialchars($status); ?>
                                            </span>
                                        <?php } else { ?>
                                            <?php echo htmlspecialchars($status); ?>
                                        <?php } ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['tanggal_pinjam'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['batas_kembali'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['tanggal_kembali'] ?: '-'); ?></td>
                                </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="7" class="text-muted">Data laporan tidak ditemukan.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="px-3 py-2 border-top fw-semibold" style="border-color: #dce5f0 !important;">
                    Jumlah Data:
                    <span id="jumlahData"><?php echo count($hasilLaporan); ?></span>
                </div>
            </div>
        </div>
    </div>
    <script src="aset/js/bootstrap.bundle.min.js"></script>
    <script src="aset/js/search.js"></script>
</body>
</html>
