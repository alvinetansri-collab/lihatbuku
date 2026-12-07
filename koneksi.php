<?php
session_start();

$dbHost = getenv("DB_HOST") ?: "localhost";
$dbUser = getenv("DB_USER") ?: "root";
$dbPass = getenv("DB_PASS") !== false ? getenv("DB_PASS") : "";
$dbName = getenv("DB_NAME") ?: "lihatbuku";
$dbPort = getenv("DB_PORT") ? (int) getenv("DB_PORT") : 3306;

if (getenv("DB_HOST")) {
    $koneksi = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    if (!$koneksi) {
        die("Koneksi database gagal: " . mysqli_connect_error());
    }
    mysqli_set_charset($koneksi, "utf8mb4");
} else {
    $koneksi = mysqli_connect($dbHost, $dbUser, $dbPass, "", $dbPort);
    if (!$koneksi) {
        die("Koneksi database gagal: " . mysqli_connect_error());
    }
    mysqli_set_charset($koneksi, "utf8mb4");
    mysqli_query($koneksi, "CREATE DATABASE IF NOT EXISTS `$dbName`");
    mysqli_select_db($koneksi, $dbName);
}


mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','pengunjung') DEFAULT 'pengunjung'
) ENGINE=InnoDB");

mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB");


mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    judul VARCHAR(200) NOT NULL,
    penulis VARCHAR(150) NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    tahun_terbit YEAR,
    sinopsis TEXT,
    cover VARCHAR(500),
    FOREIGN KEY (category_id)
    REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB");


mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_cabang VARCHAR(150) NOT NULL,
    alamat TEXT NOT NULL
) ENGINE=InnoDB");

mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS book_stocks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    branch_id INT NOT NULL,
    jumlah_stok INT NOT NULL DEFAULT 0,
    UNIQUE KEY unik_buku_cabang (book_id, branch_id),
    FOREIGN KEY (book_id)
    REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id)
    REFERENCES branches(id) ON DELETE CASCADE
) ENGINE=InnoDB");

$emailAdmin = "admin@lihatbuku.com";

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id FROM users WHERE email = ?"
);

mysqli_stmt_bind_param($stmt, "s", $emailAdmin);
mysqli_stmt_execute($stmt);

$hasilAdmin = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($hasilAdmin) == 0) {
    $username = "Administrator";
    $password = password_hash("admin123", PASSWORD_DEFAULT);
    $role = "admin";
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
        $emailAdmin,
        $password,
        $role
    );
    mysqli_stmt_execute($stmt);
}

$daftarKategori = [
    "Novel",
    "Pendidikan",
    "Teknologi",
    "Sejarah",
    "Komik"
];

foreach ($daftarKategori as $nama) {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id FROM categories WHERE nama_kategori = ?"
    );
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($hasil) == 0) {
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO categories (nama_kategori)
            VALUES (?)"
        );
        mysqli_stmt_bind_param($stmt, "s", $nama);
        mysqli_stmt_execute($stmt);
    }
}

$daftarCabang = [
    ["Gramedia World BSD", "Tangeran"],
    ["Gramedia Summarecon Mall Serpong", "Tangerang"],
    ["Gramedia Supermal Karawaci", "Tangerang"]
];

foreach ($daftarCabang as $cabang) {
    $nama = $cabang[0];
    $alamat = $cabang[1];
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id FROM branches WHERE nama_cabang = ?"
    );
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($hasil) == 0) {
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO branches (nama_cabang, alamat)
            VALUES (?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "ss",
            $nama,
            $alamat
        );
        mysqli_stmt_execute($stmt);
    }
}

function e($data) {
    return htmlspecialchars(
        $data ?? "",
        ENT_QUOTES,
        "UTF-8"
    );
}

function csrf_token() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function cek_csrf() {
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals(
            $_SESSION["csrf_token"] ?? "",
            $_POST["csrf_token"]
        )
    ) {
        die("Permintaan tidak valid.");
    }
}

function wajib_login() {
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }
}

function wajib_admin() {
    if (
        !isset($_SESSION["user_id"]) ||
        !isset($_SESSION["role"]) ||
        $_SESSION["role"] !== "admin"
    ) {
        header("Location: login.php");
        exit;
    }
}

?>