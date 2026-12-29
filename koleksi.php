
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_once "config/koneksi.php";

// HAPUS KOLEKSI
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $queryHapus = mysqli_query($conn, "DELETE FROM koleksi WHERE id_koleksi = '$id'");

    if ($queryHapus) {
        header("Location: koleksi.php?pesan=hapus");
        exit;
    }
}

// DATA EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $queryEdit = mysqli_query($conn, "SELECT * FROM koleksi WHERE id_koleksi = '$id'");
    $editData = mysqli_fetch_assoc($queryEdit);
}

// UPDATE KOLEKSI
if (isset($_POST['update'])) {
    $id = $_POST['id_koleksi'];
    $judul = $_POST['judul'];
    $id_genre = $_POST['id_genre'];
    $penulis = $_POST['penulis'];
    $status = $_POST['status'];
    $volume = $_POST['volume'];
    $tahun = $_POST['tahun'];
    $kondisi = $_POST['kondisi'];

    $queryUpdate = mysqli_query($conn, "UPDATE koleksi SET
        judul = '$judul',
        id_genre = '$id_genre',
        penulis = '$penulis',
        status = '$status',
        volume = '$volume',
        tahun = '$tahun',
        kondisi = '$kondisi'
        WHERE id_koleksi = '$id'");

    if ($queryUpdate) {
        header("Location: koleksi.php?pesan=edit");
        exit;
    }
}

// TAMBAH KOLEKSI
if (isset($_POST['tambah'])) {
    $judul = $_POST['judul'];
    $id_genre = $_POST['id_genre'];
    $penulis = $_POST['penulis'];
    $status = $_POST['status'];
    $volume = $_POST['volume'];
    $tahun = $_POST['tahun'];
    $kondisi = $_POST['kondisi'];

    $query = "INSERT INTO koleksi
        (judul, id_genre, penulis, status, volume, tahun, kondisi)
        VALUES
        ('$judul', '$id_genre', '$penulis', '$status', '$volume', '$tahun', '$kondisi')";

    $queryTambah = mysqli_query($conn, $query);

    if ($queryTambah) {
        header("Location: koleksi.php?pesan=tambah");
        exit;
    }
}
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
            background-color: #f4f8ff;
            overflow-x: hidden;
        }
        /* NAVBAR */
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
            height: calc(100vh - 58px);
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
        /* FORM KOLEKSI */
        .form-koleksi {
            width: 100%;
            background-color: white;
            border: 1px solid #d5e2f3 !important;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        .form-header {
            background-color: #dceaff;
            color: #173b73;
            padding: 12px 16px !important;
            border-bottom: 1px solid #cbdcf2 !important;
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
        /* BUTTON */
        .btn-edit {
            background-color: #198754;
            color: white;
            border: none;
        }
        .btn-edit:hover {
            background-color: #157347;
            color: white;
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
                <a href="koleksi.php" class="nav-link sidebar-link active d-flex align-items-center gap-2 py-2 px-3">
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
        <!-- CONTENT -->
        <div class="content-area">
            <!-- NOTIFICATION -->
            <?php if (isset($_GET['pesan'])) { ?>

                <?php if ($_GET['pesan'] == 'tambah') { ?>
                    <div class="alert alert-success">
                        Koleksi berhasil ditambahkan.
                    </div>

                <?php } elseif ($_GET['pesan'] == 'edit') { ?>
                    <div class="alert alert-success">
                        Koleksi berhasil diperbarui.
                    </div>

                <?php } elseif ($_GET['pesan'] == 'hapus') { ?>
                    <div class="alert alert-success">
                        Koleksi berhasil dihapus.
                    </div>
                <?php } ?>

            <?php } ?>
            <!-- FORM KOLEKSI -->
            <div class="form-koleksi">
                <div class="form-header fw-bold">
                    Form Koleksi
                </div>
                <div class="p-3">
                    <form method="POST" action="">
                        <div class="row g-3 align-items-center mb-3">
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label">Judul Koleksi</label>
                                <input type="text" name="judul" id="judul" class="form-control form-control-sm" placeholder="Masukkan Judul"
                                    value="<?= $editData ? htmlspecialchars($editData['judul']) : ''; ?>" required>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label">Genre</label>
                                <select name="id_genre" id="genre" class="form-select form-select-sm" required>
                                    <option value="">Pilih Genre</option>
                                    <?php
                                    $queryGenre = mysqli_query($conn, "SELECT * FROM genre");

                                    while ($genre = mysqli_fetch_assoc($queryGenre)) {
                                        $selected = ($editData && $editData['id_genre'] == $genre['id_genre']) ? 'selected' : '';
                                    ?>
                                        <option value="<?= $genre['id_genre']; ?>" <?= $selected; ?>>
                                            <?= htmlspecialchars($genre['nama_genre']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label">Penulis</label>
                                <input type="text" name="penulis" id="penulis" class="form-control form-control-sm" placeholder="Masukkan Penulis"
                                    value="<?= $editData ? htmlspecialchars($editData['penulis']) : ''; ?>" required>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label">Tahun</label>
                                <input type="number" name="tahun" id="tahun" class="form-control form-control-sm" placeholder="Masukkan Tahun"
                                    value="<?= $editData ? htmlspecialchars($editData['tahun'] ?? '') : ''; ?>" min="1000" max="9999" required>
                            </div>
                        </div>
                        <div class="row g-3 align-items-center mb-3">
                            <div class="col-lg-4 col-md-6">
                                <label class="form-label">Volume</label>
                                <input type="number" name="volume" id="volume" class="form-control form-control-sm" placeholder="Masukkan Volume"
                                    value="<?= $editData ? htmlspecialchars($editData['volume']) : ''; ?>" min="1" required>
                            </div>
                            <div class="col-lg-4 col-md-6">
                                <label class="form-label">Kondisi</label>
                                <select name="kondisi" id="kondisi" class="form-select form-select-sm" required>
                                    <option value="">Pilih Kondisi</option>
                                    <option value="Baik" <?= ($editData && $editData['kondisi'] == 'Baik') ? 'selected' : ''; ?>>
                                        Baik
                                    </option>
                                    <option value="Cukup Baik" <?= ($editData && $editData['kondisi'] == 'Cukup Baik') ? 'selected' : ''; ?>>
                                        Cukup Baik
                                    </option>
                                    <option value="Rusak Ringan" <?= ($editData && $editData['kondisi'] == 'Rusak Ringan') ? 'selected' : ''; ?>>
                                        Rusak Ringan
                                    </option>
                                </select>
                            </div>
                            <div class="col-lg-4 col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" id="status" class="form-select form-select-sm" required>
                                    <option value="">Pilih Status</option>
                                    <option value="Tersedia" <?= ($editData && $editData['status'] == 'Tersedia') ? 'selected' : ''; ?>>
                                        Tersedia
                                    </option>
                                    <option value="Dipinjam" <?= ($editData && $editData['status'] == 'Dipinjam') ? 'selected' : ''; ?>>
                                        Dipinjam
                                    </option>
                                </select>
                            </div>
                        </div>
                        <!-- BUTTON -->
                        <div class="text-center mt-3">
                            <?php if ($editData) { ?>
                                <input type="hidden" name="id_koleksi" value="<?= $editData['id_koleksi']; ?>">
                                <button type="submit" name="update" class="btn btn-primary w-50">
                                    Simpan Perubahan
                                </button>
                            <?php } else { ?>
                                <button type="submit" name="tambah" id="tombolTambah" class="btn btn-primary w-50">
                                    Tambah Koleksi
                                </button>
                            <?php } ?>
                        </div>
                    </form>
                </div>
            </div>
            <!-- PENCARIAN KOLEKSI -->
            <div class="row g-3 align-items-center mb-2">
                <div class="col-lg-3 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" id="cariJudul" class="form-control" placeholder="Cari judul...">
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" id="cariPenulis" class="form-control" placeholder="Cari penulis...">
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <select id="filterGenre" class="form-select">
                        <option value="">Semua Genre</option>
                        <?php
                        $queryGenre = mysqli_query($conn, "SELECT * FROM genre ORDER BY nama_genre ASC");

                        while ($genre = mysqli_fetch_assoc($queryGenre)) {
                        ?>
                            <option value="<?= htmlspecialchars($genre['nama_genre']); ?>">
                                <?= htmlspecialchars($genre['nama_genre']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <select id="filterStatus" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Tersedia">Tersedia</option>
                        <option value="Dipinjam">Dipinjam</option>
                    </select>
                </div>

                <div class="d-grid col-lg-2 col-md-6">
                    <button type="button" id="tombolCari" class="btn btn-primary">
                        Cari
                    </button>
                </div>
            </div>
            <!-- TABEL KOLEKSI -->
            <div class="table-responsive mt-2">
                <table class="table table-bordered text-center">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 18%;">Judul</th>
                            <th style="width: 12%;">Genre</th>
                            <th style="width: 15%;">Penulis</th>
                            <th style="width: 8%;">Volume</th>
                            <th style="width: 8%;">Tahun</th>
                            <th style="width: 12%;">Kondisi</th>
                            <th style="width: 10%;">Status</th>
                            <th style="width: 12%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tabelKoleksi">
                        <?php
                        $no = 1;

                        $queryKoleksi = mysqli_query($conn, "
                            SELECT koleksi.*, genre.nama_genre
                            FROM koleksi
                            JOIN genre ON koleksi.id_genre = genre.id_genre
                        ");

                        while ($data = mysqli_fetch_assoc($queryKoleksi)) {
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <?= htmlspecialchars($data['judul']); ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($data['nama_genre']); ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($data['penulis']); ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($data['volume'] ?? '-'); ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($data['tahun'] ?? '-'); ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($data['kondisi'] ?? '-'); ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($data['status']); ?>
                                </td>
                                <td>
                                    <a href="koleksi.php?edit=<?= $data['id_koleksi']; ?>" class="btn btn-edit btn-sm">
                                        Edit
                                    </a>
                                    <a href="koleksi.php?hapus=<?= $data['id_koleksi']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus koleksi ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- JAVASCRIPT -->
    <script src="aset/js/bootstrap.bundle.min.js"></script>
    <script src="aset/js/search.js"></script>
    <script src="aset/js/koleksi.js"></script>
</body>
</html>
