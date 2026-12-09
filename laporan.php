<?php
require_once "config/koneksi.php";

// Ambil nilai filter dari form (GET)
$filterGenre   = trim($_GET['genre'] ?? '');
$filterStatus  = trim($_GET['status'] ?? '');
$tanggalMulai  = trim($_GET['tanggalMulai'] ?? '');
$tanggalAkhir  = trim($_GET['tanggalAkhir'] ?? '');

// 1. Ambil daftar genre dari tabel `genre` (id => nama_genre)
$mapGenre = [];
$qGenre = mysqli_query($conn, "SELECT * FROM genre");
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
        if ($idGenre !== null && $namaGenre !== '') {
            $mapGenre[(string) $idGenre] = $namaGenre;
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

        if ($idGenreKoleksi !== null && isset($mapGenre[(string) $idGenreKoleksi])) {
            $genre = $mapGenre[(string) $idGenreKoleksi];
        } else {
            $genre = trim(
                $k['genre'] ??
                $k['nama_genre'] ??
                $k['jenis'] ??
                $k['kategori'] ??
                '-'
            );
        }

        if ($judul !== '') {
            $koleksiList[strtolower($judul)] = [
                'judul' => $judul,
                'genre' => $genre !== '' ? $genre : '-'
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

// 4. Gabungkan data laporan:
//    - Semua riwayat peminjaman (Dipinjam / Dikembalikan)
//    - Koleksi yang tidak sedang dipinjam (Tersedia)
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
    <title>Laporan Komik & Novel</title>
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

        /* Efek hover sidebar */
        .sidebar-link {
            transition: 0.2s;
        }

        .sidebar-link:hover {
            background-color: #dbeafe;
            color: #007bff !important;
        }

        /* Menandai halaman yang sedang dibuka */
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
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg border-bottom py-0">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold text-white">Kelola Komik&Novel</span>

            <form class="d-flex mx-auto w-50" id="formSearch">
                <div class="position-relative w-100">
                    <button type="submit" class="btn position-absolute top-50 start-0 translate-middle-y p-0 ms-2">
                        <i class="bi bi-search"></i>
                    </button>
                    <input class="form-control ps-5" type="search" id="inputSearch" placeholder="Cari Dashboard, Koleksi, Peminjam, Peminjaman, Laporan">
                </div>
            </form>

            <div class="p-2">
                <i class="bi bi-person-fill fs-2 text-white"></i>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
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

    <!-- Content -->
    <div class="isi-halaman">

        <h1 class="fs-3 fw-normal mb-4">Laporan Koleksi dan Peminjam</h1>

        <!-- FILTER LAPORAN -->
        <div class="border border-dark mb-4">
            <div class="form-header fw-bold px-3 py-2 border-bottom border-dark">
                Filter Laporan
            </div>

            <div class="p-3">
                <form method="GET" action="" id="formFilter">
                    <div class="row g-3 mb-3">

                        <div class="col-md-6">
                            <label for="filterGenre" class="form-label">Genre</label>
                            <select name="genre" id="filterGenre" class="form-select">
                                <option value="">Semua Genre</option>
                                <option value="Komik" <?php echo $filterGenre === 'Komik' ? 'selected' : ''; ?>>Komik</option>
                                <option value="Novel" <?php echo $filterGenre === 'Novel' ? 'selected' : ''; ?>>Novel</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="filterStatus" class="form-label">Status</label>
                            <select name="status" id="filterStatus" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="Tersedia" <?php echo $filterStatus === 'Tersedia' ? 'selected' : ''; ?>>Tersedia</option>
                                <option value="Dipinjam" <?php echo $filterStatus === 'Dipinjam' ? 'selected' : ''; ?>>Dipinjam</option>
                                <option value="Dikembalikan" <?php echo $filterStatus === 'Dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="tanggalMulai" class="form-label">Dari Tanggal</label>
                            <input type="date" name="tanggalMulai" id="tanggalMulai" class="form-control"
                                value="<?php echo htmlspecialchars($tanggalMulai); ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="tanggalAkhir" class="form-label">Sampai Tanggal</label>
                            <input type="date" name="tanggalAkhir" id="tanggalAkhir" class="form-control"
                                value="<?php echo htmlspecialchars($tanggalAkhir); ?>">
                        </div>

                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-primary px-4 me-2">
                            Tampilkan Laporan
                        </button>

                        <a href="laporan.php" class="btn btn-light border border-secondary px-4">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- HASIL LAPORAN -->
        <div class="border border-dark">
            <div class="form-header fw-bold px-3 py-2 border-bottom border-dark">
                Hasil Laporan
            </div>

            <div class="table-responsive p-2">
                <table class="table table-bordered text-center align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Judul</th>
                            <th>Genre</th>
                            <th>Status</th>
                            <th>Tanggal Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Tanggal Kembali</th>
                        </tr>
                    </thead>

                    <tbody id="hasilLaporan">
                        <?php
                        $no = 1;
                        if (count($hasilLaporan) > 0) {
                            foreach ($hasilLaporan as $row) {
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($row['judul'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($row['genre'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($row['status'] ?: '-'); ?></td>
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

            <div class="p-3 fw-semibold">
                Jumlah Data: <span id="jumlahData"><?php echo count($hasilLaporan); ?></span>
            </div>
        </div>

    </div>

    <script src="aset/js/bootstrap.bundle.min.js"></script>
    <script src="aset/js/search.js"></script>
</body>
</html>
