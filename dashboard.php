<?php
require "koneksi.php";

wajib_admin();

$query = mysqli_query($koneksi, "
    SELECT books.*, categories.nama_kategori
    FROM books
    LEFT JOIN categories
    ON books.category_id = categories.id
    ORDER BY books.id DESC
");

$totalBuku = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM books")
)["total"];

$totalKategori = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM categories")
)["total"];

$totalCabang = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM branches")
)["total"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="dashboard.php" class="logo">LihatBuku Admin</a>
    <nav>
        <a href="index.php">Beranda</a>
        <a href="stok.php">Kelola Stok</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
    <h1>Dashboard Admin</h1>
    <p>Selamat datang, <b><?= e($_SESSION["username"]) ?></b></p>
    <br>
    <div class="book-grid">
        <div class="book-card">
            <h2><?= $totalBuku ?></h2>
            <p>Total Buku</p>
        </div>
        <div class="book-card">
            <h2><?= $totalKategori ?></h2>
            <p>Total Kategori</p>
        </div>
        <div class="book-card">
            <h2><?= $totalCabang ?></h2>
            <p>Total Cabang</p>
        </div>
    </div>
    <br>
    <h2>Data Buku</h2>
    <a href="tambah.php" class="btn">+ Tambah Buku</a>
    <br><br>
    <div class="table-wrap">
        <table>
            <tr>
                <th>No</th>
                <th>Judul Buku</th>
                <th>Kategori</th>
                <th>Penulis</th>
                <th>Harga</th>
                <th>Aksi</th>
            </tr>
            <?php $no = 1; ?>
            <?php while ($buku = mysqli_fetch_assoc($query)): ?>
                <tr>
                <td><?= $no++ ?></td>
                <td><?= e($buku["judul"]) ?></td>
                <td><?= e($buku["nama_kategori"]) ?></td>
                <td><?= e($buku["penulis"]) ?></td>
                <td>Rp <?= number_format($buku["harga"], 0, ",", ".") ?></td>
                <td>
                    <a href="edit.php?id=<?= (int)$buku["id"] ?>">
                        Edit
                    </a>
                    <form method="POST"
                          action="hapus.php"
                          style="display:inline;"
                          onsubmit="return konfirmasiHapus()">
                          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                          <input type="hidden" name="id" value="<?= (int)$buku["id"] ?>">
                          <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>

            <?php endwhile; ?>
        </table>
    </div>
</main>

<footer>
    &copy; 2026 LihatBuku
</footer>

<script src="script.js"></script>

</body>
</html>