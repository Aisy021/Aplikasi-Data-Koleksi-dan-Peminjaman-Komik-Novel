
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_once "config/koneksi.php";

// Menghitung total koleksi
$queryTotal = mysqli_query($conn, "SELECT COUNT(*) AS total FROM koleksi");
$dataTotal = mysqli_fetch_assoc($queryTotal);
$totalKoleksi = $dataTotal['total'];

// Menghitung koleksi tersedia
$queryTersedia = mysqli_query($conn, "SELECT COUNT(*) AS total FROM koleksi WHERE status = 'Tersedia'");
$dataTersedia = mysqli_fetch_assoc($queryTersedia);
$totalTersedia = $dataTersedia['total'];

// Menghitung koleksi dipinjam
$queryDipinjam = mysqli_query($conn, "SELECT COUNT(*) AS total FROM koleksi WHERE status = 'Dipinjam'");
$dataDipinjam = mysqli_fetch_assoc($queryDipinjam);
$totalDipinjam = $dataDipinjam['total'];
?>

<!DOCTYPE html>
<html lang="en">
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
            overflow: hidden;
            background-color: #f4f8ff;
        }
        .navbar {
            background: #003c7c;
            height: 65px;
            min-height: 58px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
        }
        .page-layout {
            display: flex;
            margin-top: 65px;
            height: calc(100vh - 65px);
            overflow: hidden;
            background-color: #f4f8ff;
        }
        aside {
            width: 220px;
            min-width: 220px;
            height: 100%;
            flex-shrink: 0;
            background-color: #f8fbff;
            overflow: hidden;
            border-radius: 0 20px 20px 0;
        }
        .sidebar-link {
            transition: 0.2s;
            color: #003c7c !important;
            font-weight: 500;
        }
        .sidebar-link:hover {
            background-color: #dbeafe;
            color: #003c7c !important;
        }
        .sidebar-link.active {
            background-color: #cfe2ff;
            color: #003c7c !important;
            font-weight: bold;
            border-left: 4px solid #007bff;
        }
        main {
            flex-grow: 1;
            min-width: 0;
            height: 100%;
            overflow-y: auto;
            overflow-x: hidden;
            background-color: #f4f8ff;
        }
        /* Kartu Statistik */
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid #dce8fa !important;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(35, 100, 180, 0.10);
            transition: 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 7px 16px rgba(35, 100, 180, 0.16);
        }
        .stat-card p {
            color: #526782;
        }
        .stat-card h2 {
            color: #087bfa;
        }
        .content-title {
            color: #173b73;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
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
    <!-- Sidebar dan Content -->
    <div class="page-layout">
        <!-- Sidebar -->
        <aside class="border-end d-flex flex-column flex-shrink-0">
            <nav class="nav flex-column">
                <a href="dashboard.php" class="nav-link sidebar-link active d-flex align-items-center gap-2 py-2 px-3">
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
                <a href="laporan.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-bar-chart-fill"></i>
                    <span>LAPORAN</span>
                </a>
            </nav>
            <a href="login.php" class="nav-link sidebar-link mt-auto border-top d-flex align-items-center justify-content-center gap-2 py-3">
                <i class="bi bi-box-arrow-right"></i>
                <span>LOGOUT</span>
            </a>
        </aside>
        <!-- Content -->
        <main class="p-4">
            <h1 class="fs-3 fw-bold content-title ps-3 pt-3 mb-5">
                DASHBOARD
            </h1>
            <div class="row justify-content-center g-4">
                <div class="col-md-4 col-lg-3">
                    <div class="stat-card p-3 text-center h-100">
                        <i class="bi bi-collection-fill fs-3 text-primary"></i>
                        <p class="mb-1 mt-2 small">Total Koleksi</p>
                        <h2 id="totalKoleksi" class="fs-3 fw-bold mb-0">
                            <?= $totalKoleksi; ?>
                        </h2>
                    </div>
                </div>
                <div class="col-md-4 col-lg-3">
                    <div class="stat-card p-3 text-center h-100">
                        <i class="bi bi-bookmark-check-fill fs-3 text-success"></i>
                        <p class="mb-1 mt-2 small">Tersedia</p>
                        <h2 id="totalTersedia" class="fs-3 fw-bold mb-0">
                            <?= $totalTersedia; ?>
                        </h2>
                    </div>
                </div>
                <div class="col-md-4 col-lg-3">
                    <div class="stat-card p-3 text-center h-100">
                        <i class="bi bi-book-half fs-3 text-primary"></i>
                        <p class="mb-1 mt-2 small">Dipinjam</p>
                        <h2 id="totalDipinjam" class="fs-3 fw-bold mb-0">
                            <?= $totalDipinjam; ?>
                        </h2>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="aset/js/bootstrap.bundle.min.js"></script>
    <script src="aset/js/search.js"></script>
</body>
</html>
