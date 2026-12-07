<?php
require "koneksi.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("ID buku tidak valid.");
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT books.*, categories.nama_kategori
     FROM books
     LEFT JOIN categories
     ON books.category_id = categories.id
     WHERE books.id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$buku = mysqli_fetch_assoc($hasil);

if (!$buku) {
    die("Buku tidak ditemukan.");
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT branches.nama_cabang,
            branches.alamat,
            book_stocks.jumlah_stok
     FROM book_stocks
     JOIN branches
     ON book_stocks.branch_id = branches.id
     WHERE book_stocks.book_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$stok = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Buku</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="index.php" class="logo">LihatBuku</a>
    <nav>
        <a href="index.php">Beranda</a>
        <a href="katalog.php">Katalog</a>
    </nav>
</header>

<main class="container">
    <a href="katalog.php" class="btn">Kembali</a>
    <br>
    <h1><?= e($buku["judul"]) ?></h1>
    <?php if (!empty($buku["cover"])): ?>
        <img src="<?= e($buku["cover"]) ?>"alt="Cover buku" style="width:200px; max-height:280px; object-fit:contain;"><?php endif; ?>
        <br>
        <p><b>Penulis:</b> <?= e($buku["penulis"]) ?></p>
        <p><b>Kategori:</b> <?= e($buku["nama_kategori"]) ?></p>
        <p><b>Tahun:</b> <?= e($buku["tahun_terbit"]) ?></p>
        <p><b>Harga:</b>Rp <?= number_format($buku["harga"], 0, ",", ".") ?></p>
        <br>
        <h3>Sinopsis</h3>
        <p><?= nl2br(e($buku["sinopsis"])) ?></p>
        <br>
        <h2>Ketersediaan Buku</h2>
        
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Nama Cabang</th>
                    <th>Alamat</th>
                    <th>Jumlah Stok</th>
                    <th>Status</th>
                </tr>
                
                <?php while ($data = mysqli_fetch_assoc($stok)): ?>
                    <tr>
                        <td><?= e($data["nama_cabang"]) ?></td>
                        <td><?= e($data["alamat"]) ?></td>
                        <td><?= (int)$data["jumlah_stok"] ?></td>
                        <td><?= $data["jumlah_stok"] > 0? "Tersedia": "Tidak Tersedia" ?></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </main>

        <footer>
        &copy; 2026 LihatBuku
    </footer>

</body>
</html>