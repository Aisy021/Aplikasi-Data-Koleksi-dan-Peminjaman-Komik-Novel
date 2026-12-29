
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_once "config/koneksi.php";
// HAPUS PEMINJAM
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    $queryHapus = mysqli_query($conn, "DELETE FROM peminjam WHERE id_peminjam = '$id'");

    if ($queryHapus) {
        header("Location: peminjam.php?pesan=hapus");
        exit;
    }
}
// DATA EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $id = $_GET['edit'];

    $queryEdit = mysqli_query($conn, "SELECT * FROM peminjam WHERE id_peminjam = '$id'");

    $editData = mysqli_fetch_assoc($queryEdit);
}
// UPDATE PEMINJAM
if (isset($_POST['update'])) {
    $id = $_POST['id_peminjam'];
    $nama = $_POST['nama'];
    $no_hp = $_POST['no_hp'];

    $queryUpdate = mysqli_query($conn, "UPDATE peminjam SET
        nama = '$nama',
        no_hp = '$no_hp'
        WHERE id_peminjam = '$id'");

    if ($queryUpdate) {
        header("Location: peminjam.php?pesan=edit");
        exit;
    }
}
// TAMBAH PEMINJAM
if (isset($_POST['tambah'])) {
    $nama = $_POST['nama'];
    $no_hp = $_POST['no_hp'];

    $queryTambah = mysqli_query($conn, "INSERT INTO peminjam (nama, no_hp)
        VALUES ('$nama', '$no_hp')");

    if ($queryTambah) {
        header("Location: peminjam.php?pesan=tambah");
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
        /* FORM PEMINJAM */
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
        .form-koleksi .form-control {
            border-color: #d5e2f3;
        }
        .form-koleksi .form-control:focus {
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
                <a href="peminjam.php" class="nav-link sidebar-link active d-flex align-items-center gap-2 py-2 px-3">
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
            <!-- NOTIFIKASI -->
            <?php if (isset($_GET['pesan'])) { ?>

                <?php if ($_GET['pesan'] == 'tambah') { ?>
                    <div class="alert alert-success">
                        Peminjam berhasil ditambahkan.
                    </div>

                <?php } elseif ($_GET['pesan'] == 'edit') { ?>
                    <div class="alert alert-success">
                        Peminjam berhasil diperbarui.
                    </div>

                <?php } elseif ($_GET['pesan'] == 'hapus') { ?>
                    <div class="alert alert-success">
                        Peminjam berhasil dihapus.
                    </div>
                <?php } ?>

            <?php } ?>
            <!-- FORM PEMINJAM -->
            <div class="form-koleksi">
                <div class="form-header fw-bold">
                    Form Peminjam
                </div>
                <div class="p-3">
                    <form method="POST" id="formPeminjam" action="">
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-2 col-form-label fw-semibold">
                                Nama
                            </label>
                            <label class="col-md-1 col-form-label text-center">
                                :
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="nama" id="nama" class="form-control form-control-sm" placeholder="Masukkan Nama"
                                    value="<?= $editData ? htmlspecialchars($editData['nama']) : ''; ?>" required>
                            </div>
                        </div>
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-2 col-form-label fw-semibold">
                                NO. HP
                            </label>
                            <label class="col-md-1 col-form-label text-center">
                                :
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="no_hp" id="noHP" class="form-control form-control-sm" placeholder="Masukkan Nomor"
                                    value="<?= $editData ? htmlspecialchars($editData['no_hp']) : ''; ?>" required>
                                <div class="invalid-feedback">
                                    Harus diisi dengan angka.
                                </div>
                            </div>
                        </div>
                        <!-- TOMBOL -->
                        <div class="mt-3">

                            <?php if ($editData) { ?>
                                <input type="hidden" name="id_peminjam" value="<?= $editData['id_peminjam']; ?>">
                                <button type="submit" name="update" class="btn btn-primary btn-sm px-4 me-2">
                                    Simpan Perubahan
                                </button>
                            <?php } else { ?>
                                <button type="submit" name="tambah" id="tombolSimpan" class="btn btn-primary btn-sm px-4 me-2">
                                    Simpan
                                </button>
                            <?php } ?>
                            <button type="reset" id="tombolBatal" class="btn btn-light border border-secondary btn-sm px-4">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- TABEL PEMINJAM -->
            <div class="table-responsive mt-2">
                <table class="table table-bordered text-center">
                    <thead>
                        <tr>
                            <th style="width: 8%;">No</th>
                            <th style="width: 42%;">Nama</th>
                            <th style="width: 30%;">NO. HP</th>
                            <th style="width: 20%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;

                        $queryPeminjam = mysqli_query($conn, "SELECT * FROM peminjam");

                        while ($data = mysqli_fetch_assoc($queryPeminjam)) {
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <?= htmlspecialchars($data['nama']); ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($data['no_hp']); ?>
                                </td>
                                <td>
                                    <a href="peminjam.php?edit=<?= $data['id_peminjam']; ?>" class="btn btn-edit btn-sm">
                                        Edit
                                    </a>
                                    <a href="peminjam.php?hapus=<?= $data['id_peminjam']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah kamu yakin ingin menghapus data peminjam ini?');">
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
    <script src="aset/js/peminjam.js"></script>
    <script src="aset/js/search.js"></script>
</body>
</html>
