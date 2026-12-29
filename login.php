<?php
session_start();
require_once "config/koneksi.php";

$pesan = "";

if (isset($_POST['login'])) {

    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = mysqli_prepare($conn,
        "SELECT * FROM users WHERE username = ?"
    );

    mysqli_stmt_bind_param($query, "s", $username);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);

    if ($user = mysqli_fetch_assoc($hasil)) {

        if ($password === $user['password']) {

            $_SESSION['login'] = true;
            $_SESSION['username'] = $user['username'];

            header("Location: dashboard.php");
            exit;

        } else {
            $pesan = "Username atau password salah!";
        }

    } else {
        $pesan = "Username atau password salah!";
    }

    mysqli_stmt_close($query);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Daata Koleksi</title>
    <link rel="stylesheet" href="aset/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            background-color: #f4f8ff;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            margin: 0;
        }
        .login-box {
            width: 100%;
            max-width: 400px;
            padding: 45px 36px;
            background-color: #ffffff;
            border: 1px solid #d5e2f3;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(23, 59, 115, 0.08);
            text-align: center;
        }
        .logo {
            font-size: 56px;
            color: #173b73;
            margin-bottom: 12px;
            line-height: 1;
        }
        .brand-title {
            color: #173b73;
        }
        .form-control {
            height: 48px;
            font-size: 15px;
            border-color: #d5e2f3;
            border-radius: 0 10px 10px 0;
        }
        .form-control:focus {
            border-color: #80b5ff;
            box-shadow: 0 0 0 0.15rem rgba(0, 123, 255, 0.15);
        }
        .input-group-text {
            background-color: #f8faff;
            border-color: #d5e2f3;
            color: #17458a;
            font-size: 18px;
            border-radius: 10px 0 0 10px;
            padding-inline: 14px;
        }
        .btn-login {
            height: 48px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 10px;
        }
        .footer-brand {
            margin-top: 22px;
            font-size: 13px;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <!-- Logo -->
        <div class="logo">
            <i class="bi bi-book-half"></i>
        </div>
        <!-- Judul -->
        <h3 class="fw-bold brand-title mb-1">Kelola Koleksi</h3>
        <p class="text-secondary fs-6 mb-0">Komik&amp;Novel</p>
        <!-- Form Login -->
        <form id="formLogin" method="POST" class="mt-4">
            <!-- Username -->
            <div class="input-group mb-3">
                <span class="input-group-text">
                    <i class="bi bi-person-fill"></i>
                </span>
                <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan Username" required>
            </div>
            <!-- Password -->
            <div class="input-group mb-3">
                <span class="input-group-text">
                    <i class="bi bi-lock-fill"></i>
                </span>
                <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan Password" required>
            </div>
            <!-- Pesan -->
            <?php if ($pesan !== "") { ?>
                <div class="text-danger small mb-3">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php } ?>
            <!-- Tombol Login -->
            <button type="submit" name="login" class="btn btn-primary btn-login w-100">
                Login
            </button>
            <!-- Teks di bawah tombol Login -->
            <div class="footer-brand">
                Kelola Komik&amp;Novel
            </div>
        </form>
    </div>
    <script src="aset/js/bootstrap.bundle.min.js"></script>
</body>
</html>
