<?php
require "koneksi.php";

$error = "";
$berhasil = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    cek_csrf();
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username == "" || strlen($username) > 100) {
        $error = "Username tidak valid.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email tidak valid.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } else {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($hasil) > 0) {
            $error = "Email sudah terdaftar.";
        } else {
            $hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );
            $role = "pengunjung";
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO users
                (username, email, password, role)
                VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $username,
                $email,
                $hash,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {
                $berhasil = "Registrasi berhasil. Silakan login.";
            } else {
                $error = "Registrasi gagal.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - LihatBuku</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="index.php" class="logo">LihatBuku</a>
</header>

<main class="form-box">
    <h2>Registrasi Pengguna</h2>
    <?php if ($error): ?>
        <p style="color:red;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>
    <?php if ($berhasil): ?>
        <p style="color:green;">
            <?= e($berhasil) ?>
        </p>
    <?php endif; ?>
    <form method="POST" onsubmit="return validasiForm(this)">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <label>Username</label>
        <input type="text" name="username" maxlength="100" required>
        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password"minlength="8" required>
        <button type="submit">Daftar</button>
    </form>
    <br>
    <p>Sudah memiliki akun?
        <a href="login.php">Login di sini</a>
    </p>
</main>

<footer>
    &copy; 2026 LihatBuku
</footer>

<script src="script.js"></script>
</body>
</html>