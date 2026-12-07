<?php
require "koneksi.php";

$query = mysqli_query($koneksi, "
    SELECT books.*, categories.nama_kategori
    FROM books
    LEFT JOIN categories
    ON books.category_id = categories.id
    ORDER BY books.id DESC
    LIMIT 6
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LihatBuku</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <a href="index.php" class="logo">LihatBuku</a>

    <nav>
        <a href="index.php">Beranda</a>
        <a href="katalog.php">Katalog</a>

        <?php if (isset($_SESSION["user_id"])): ?>

            <?php if ($_SESSION["role"] == "admin"): ?>
                <a href="dashboard.php">Dashboard</a>
            <?php endif; ?>

            <a href="logout.php">Logout</a>

        <?php else: ?>

            <a href="login.php">Admin Login</a>

        <?php endif; ?>
    </nav>
</header>

<main class="container">

    <section class="hero">
        <h1>Selamat Datang di LihatBuku</h1>

        <p>
            Temukan buku favorit dan lihat ketersediaannya
            di berbagai cabang toko buku.
        </p>

        <br>

        <a href="katalog.php" class="btn">
            Lihat Katalog
        </a>
    </section>

    <h2>Buku Terbaru</h2>

    <div class="book-grid">

        <?php while ($buku = mysqli_fetch_assoc($query)): ?>

        <div class="book-card">

            <img
                src="<?= e($buku['cover']) ?>"
                alt="<?= e($buku['judul']) ?>"
            >

            <h3><?= e($buku['judul']) ?></h3>

            <p>Penulis: <?= e($buku['penulis']) ?></p>

            <p>Kategori:
                <?= e($buku['nama_kategori']) ?>
            </p>

            <p>
                Harga: Rp
                <?= number_format($buku['harga'], 0, ',', '.') ?>
            </p>

            <br>

            <a
                href="detail.php?id=<?= (int)$buku['id'] ?>"
                class="btn"
            >
                Detail Buku
            </a>

        </div>

        <?php endwhile; ?>

    </div>

</main>

<footer>
    &copy; 2026 LihatBuku
</footer>

</body>
</html>