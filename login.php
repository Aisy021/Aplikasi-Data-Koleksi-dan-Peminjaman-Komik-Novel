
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
    <title>Login - Kelola Koleksi</title>

    <link rel="stylesheet" href="aset/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: white;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-box {
            width: 400px;
            padding: 55px 40px;
            border: 1px solid #888;
            text-align: center;
        }

        .logo {
            font-size: 60px;
            margin-bottom: 15px;
        }

        .form-control {
            height: 48px;
            font-size: 16px;
        }

        .input-group-text {
            background-color: white;
            font-size: 18px;
        }

        .btn-login {
            height: 50px;
            font-size: 18px;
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
        <h3 class="fw-bold">Kelola Koleksi</h3>
        <p class="text-secondary fs-5">Komik&Novel</p>

        <!-- Form Login -->
        <form id="formLogin" method="POST" class="mt-5">

            <!-- Username -->
            <div class="input-group mb-4">
                <span class="input-group-text">
                    <i class="bi bi-person-fill"></i>
                </span>

                <input type="text"
                    name="username"
                    id="username"
                    class="form-control"
                    placeholder="Masukkan Username"
                    required>
            </div>

            <!-- Password -->
            <div class="input-group mb-4">
                <span class="input-group-text">
                    <i class="bi bi-lock-fill"></i>
                </span>

                <input type="password"
                    name="password"
                    id="password"
                    class="form-control"
                    placeholder="Masukkan Password"
                    required>
            </div>

            <!-- Pesan -->
            <div class="text-danger mb-3">
                <?php echo htmlspecialchars($pesan); ?>
            </div>

            <!-- Tombol Login -->
            <button type="submit" name="login" class="btn btn-primary btn-login w-100">
                Login
            </button>

        </form>

    </div>

    <script src="aset/js/bootstrap.bundle.min.js"></script>

</body>
</html>
