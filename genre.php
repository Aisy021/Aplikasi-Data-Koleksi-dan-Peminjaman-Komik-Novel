<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_once "config/koneksi.php";

$pesan = "";
// HAPUS GENRE
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    // Cek apakah genre masih digunakan koleksi
    $cek = mysqli_query($conn, "SELECT COUNT(*) AS total FROM koleksi WHERE id_genre = '$id'");
    $jumlah = mysqli_fetch_assoc($cek);

    if ($jumlah['total'] > 0) {
        header("Location: genre.php?pesan=dipakai");
        exit;
    }
    mysqli_query($conn, "DELETE FROM genre WHERE id_genre = '$id'");
    header("Location: genre.php?pesan=hapus");
    exit;
}
// DATA EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $id = $_GET['edit'];

    $queryEdit = mysqli_query($conn, "SELECT * FROM genre WHERE id_genre = '$id'");
    $editData = mysqli_fetch_assoc($queryEdit);
}
// UPDATE GENRE
if (isset($_POST['update'])) {
    $id = $_POST['id_genre'];
    $nama_genre = trim($_POST['nama_genre']);

    $cekGenre = mysqli_query($conn, "SELECT * FROM genre
        WHERE LOWER(nama_genre) = LOWER('$nama_genre')
        AND id_genre != '$id'");

    if (mysqli_num_rows($cekGenre) > 0) {
        header("Location: genre.php?edit=$id&pesan=duplikat");
        exit;
    } else {
        $queryUpdate = mysqli_query($conn, "UPDATE genre SET
            nama_genre = '$nama_genre'
            WHERE id_genre = '$id'");

        if ($queryUpdate) {
            header("Location: genre.php?pesan=edit");
            exit;
        }
    }
}
// TAMBAH GENRE
if (isset($_POST['tambah'])) {
    $nama_genre = trim($_POST['nama_genre']);

    // Cek apakah genre sudah terdaftar
    $cekGenre = mysqli_query($conn, "SELECT * FROM genre
        WHERE LOWER(nama_genre) = LOWER('$nama_genre')");

    if (mysqli_num_rows($cekGenre) > 0) {
        header("Location: genre.php?pesan=duplikat");
        exit;
    } else {
        $queryTambah = mysqli_query($conn, "INSERT INTO genre (nama_genre)
            VALUES ('$nama_genre')");

        if ($queryTambah) {
            header("Location: genre.php?pesan=tambah");
            exit;
        }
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
            overflow-x: hidden;
            background-color: #f4f8ff;
        }
        /* Navbar */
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
        /* Susunan Halaman */
        .page-layout {
            display: flex;
            margin-top: 65px;
            min-height: calc(100vh - 65px);
            background-color: #f4f8ff;
        }
        /* Sidebar Tetap Diam */
        aside {
            width: 220px;
            min-width: 220px;
            position: fixed;
            top: 65px;
            left: 0;
            bottom: 0;
            flex-shrink: 0;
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
        /* Isi Halaman Mengikuti Konten dan Bisa Di-scroll */
        .content-area {
            margin-left: 220px;
            width: calc(100% - 220px);
            min-width: 0;
            min-height: calc(100vh - 58px);
            overflow-x: hidden;
            background-color: #f4f8ff;
        }
        /* FORM GENRE */
        .form-box {
            background-color: white;
            border: 1px solid #d5e2f3;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        .form-header {
            background-color: #dceaff;
            color: #173b73;
            font-weight: bold;
            padding: 13px 18px;
            border-bottom: 1px solid #cbdcf2;
        }
        .form-body {
            padding: 22px 18px;
        }
        .form-body .form-control {
            border: 1px solid #d6e0ed;
            border-radius: 6px;
            padding: 8px 12px;
        }
        .form-body .form-control:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
        }
        /* TABEL GENRE */
        .table-container {
            border: 1px solid #d5e2f3;
            border-radius: 10px;
            overflow: hidden;
            background-color: white;
        }
        .table-genre {
            margin-bottom: 0;
            border-color: #dce5f0;
        }
        .table-genre thead th {
            background-color: #dceaff;
            color: #173b73;
            padding: 13px;
            font-weight: 600;
            border-bottom: 1px solid #cbdcf2;
        }
        .table-genre tbody td {
            padding: 12px;
            vertical-align: middle;
        }
        .table-genre tbody tr:nth-child(even) {
            background-color: #f7faff;
        }
        .table-genre tbody tr:hover {
            background-color: #edf4ff;
        }
        /* Tombol Edit */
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
    <!-- SUSUNAN HALAMAN -->
    <div class="page-layout">
        <!-- SIDEBAR -->
        <aside class="border-end d-flex flex-column flex-shrink-0">
            <nav class="nav flex-column">
                <a href="dashboard.php" class="nav-link sidebar-link d-flex align-items-center gap-2 py-2 px-3">
                    <i class="bi bi-house-door-fill"></i>
                    <span>DASHBOARD</span>
                </a>
                <a href="genre.php" class="nav-link sidebar-link active d-flex align-items-center gap-2 py-2 px-3">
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
        <!-- CONTENT -->
        <div class="content-area p-4">
            <!-- PESAN -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'dipakai') { ?>
                <div class="alert alert-warning">
                    Genre tidak dapat dihapus karena masih digunakan pada data koleksi.
                </div>
            <?php } ?>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'hapus') { ?>
                <div class="alert alert-success">
                    Genre berhasil dihapus.
                </div>
            <?php } ?>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'edit') { ?>
                <div class="alert alert-success">
                    Genre berhasil diperbarui.
                </div>
            <?php } ?>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'tambah') { ?>
                <div class="alert alert-success">
                    Genre berhasil ditambahkan.
                </div>
            <?php } ?>
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'duplikat') { ?>
                <div class="alert alert-warning">
                    Genre sudah terdaftar, silakan masukkan nama genre lain.
                </div>
            <?php } ?>

            <!-- FORM GENRE -->
            <div class="form-box">
                <div class="form-header">
                    Form Genre
                </div>
                <div class="form-body">
                    <form method="POST" action="">
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-2 col-form-label fw-semibold">
                                Nama Genre
                            </label>
                            <label class="col-md-1 col-form-label text-center">
                                :
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="nama_genre" class="form-control form-control-sm" placeholder="Masukkan Nama Genre"
                                    value="<?= $editData ? htmlspecialchars($editData['nama_genre']) : ''; ?>" required>
                            </div>
                        </div>

                        <?php if ($editData) { ?>
                            <input type="hidden" name="id_genre" value="<?= $editData['id_genre']; ?>">
                            <button type="submit" name="update" class="btn btn-primary btn-sm px-4">
                                Simpan Perubahan
                            </button>
                        <?php } else { ?>
                            <button type="submit" name="tambah" class="btn btn-primary btn-sm px-4">
                                Tambah Genre
                            </button>
                        <?php } ?>
                        <a href="genre.php" class="btn btn-light border border-secondary btn-sm px-4">
                            Batal
                        </a>
                    </form>
                </div>
            </div>
            <!-- TABEL GENRE -->
            <div class="table-responsive mt-2 table-container">
                <table class="table table-bordered text-center table-genre">
                    <thead>
                        <tr>
                            <th style="width: 10%;">No</th>
                            <th>Nama Genre</th>
                            <th style="width: 20%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $queryGenre = mysqli_query($conn, "SELECT * FROM genre");

                        while ($data = mysqli_fetch_assoc($queryGenre)) {
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <?= htmlspecialchars($data['nama_genre']); ?>
                                </td>
                                <td>
                                    <a href="genre.php?edit=<?= $data['id_genre']; ?>" class="btn btn-edit btn-sm">
                                        Edit
                                    </a>
                                    <a href="genre.php?hapus=<?= $data['id_genre']; ?>" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menghapus genre ini?')">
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
    <script src="aset/js/bootstrap.bundle.min.js"></script>
    <script src="aset/js/search.js"></script>
</body>
</html>
