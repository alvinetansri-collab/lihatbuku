<?php
require "koneksi.php";

$cari = trim($_GET["cari"] ?? "");
$kategori = $_GET["kategori"] ?? "";

$sql = "
    SELECT books.*, categories.nama_kategori
    FROM books
    LEFT JOIN categories
    ON books.category_id = categories.id
    WHERE books.judul LIKE ?
";

$keyword = "%" . $cari . "%";

if ($kategori !== "" && ctype_digit($kategori)) {
    $stmt = mysqli_prepare(
        $koneksi,
        $sql . " AND books.category_id = ?"
    );
    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $keyword,
        $kategori
    );
} else {
    $stmt = mysqli_prepare(
        $koneksi,
        $sql
    );
    mysqli_stmt_bind_param(
        $stmt,
        "s",
        $keyword
    );
}

mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$kategoriQuery = mysqli_query(
    $koneksi,
    "SELECT * FROM categories ORDER BY nama_kategori"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Buku</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <a href="index.php" class="logo">LihatBuku</a>
    <nav>
        <a href="index.php">Beranda</a>
        <a href="katalog.php">Katalog</a>
        <a href="login.php">Admin Login</a>
    </nav>
</header>

<main class="container">
    <h1>Katalog Buku</h1>
    <form method="GET" class="search-form">
        <input
            type="text"
            name="cari"
            id="cariLangsung"
            placeholder="Cari judul buku..."
            value="<?= e($cari) ?>"
            oninput="cariBukuLangsung()">
        <select name="kategori">
            <option value="">Semua Kategori</option>
            <?php while ($kat = mysqli_fetch_assoc($kategoriQuery)): ?>
                <option
                    value="<?= (int)$kat['id'] ?>"
                    <?= $kategori == $kat['id'] ? 'selected' : '' ?>>
                    <?= e($kat['nama_kategori']) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit">Cari</button>
    </form>
    <div class="book-grid">
        <?php while ($buku = mysqli_fetch_assoc($hasil)): ?>
            <div class="book-card">
                <img
                    src="uploads/<?= e($buku['cover']) ?>"
                    alt="Cover <?= e($buku['judul']) ?>"
                    class="cover-buku">
                <h3><?= e($buku['judul']) ?></h3>
                <p>Penulis: <?= e($buku['penulis']) ?></p>
                <p><?= e($buku['nama_kategori']) ?></p>
                <p>
                    Rp <?= number_format($buku['harga'], 0, ',', '.') ?>
                </p>
                <br>
                <a
                    href="detail.php?id=<?= (int)$buku['id'] ?>"
                    class="btn">
                    Detail
                </a>
            </div>
        <?php endwhile; ?>
    </div>

    <?php if (mysqli_num_rows($hasil) == 0): ?>
        <p>Buku tidak ditemukan.</p>
    <?php endif; ?>

</main>
<footer>
    &copy; 2026 LihatBuku
</footer>
<script src="script.js"></script>
</body>
</html>