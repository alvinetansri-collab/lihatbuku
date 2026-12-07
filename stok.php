<?php
require "koneksi.php";

wajib_admin();

$error = "";
$berhasil = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    cek_csrf();
    $aksi = $_POST["aksi"] ?? "";
    if ($aksi == "simpan") {
        $book_id = (int)($_POST["book_id"] ?? 0);
        $branch_id = (int)($_POST["branch_id"] ?? 0);
        $jumlah = $_POST["jumlah_stok"] ?? "";
        if (
            $book_id < 1 ||
            $branch_id < 1 ||
            !ctype_digit((string)$jumlah) ||
            (int)$jumlah < 0
        ) {
            $error = "Data stok tidak valid.";
        } else {
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT
                    (SELECT COUNT(*) FROM books WHERE id = ?) AS buku,
                    (SELECT COUNT(*) FROM branches WHERE id = ?) AS cabang"
            );
            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $book_id,
                $branch_id
            );
            mysqli_stmt_execute($stmt);
            $cek = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );
            if ($cek["buku"] == 0 || $cek["cabang"] == 0) {
                $error = "Buku atau cabang tidak ditemukan.";
            } else {
                $jumlah = (int)$jumlah;
                $stmt = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO book_stocks
                    (book_id, branch_id, jumlah_stok)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    jumlah_stok = VALUES(jumlah_stok)"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    "iii",
                    $book_id,
                    $branch_id,
                    $jumlah
                );
                if (mysqli_stmt_execute($stmt)) {
                    $berhasil = "Stok berhasil disimpan.";
                } else {
                    $error = "Gagal menyimpan stok.";
                }
            }
        }
    } elseif ($aksi == "hapus") {
        $id = (int)($_POST["id"] ?? 0);
        if ($id < 1) {
            $error = "ID stok tidak valid.";
        } else {
            $stmt = mysqli_prepare(
                $koneksi,
                "DELETE FROM book_stocks WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $berhasil = "Data stok berhasil dihapus.";
        }
    }
}

$buku = mysqli_query(
    $koneksi,
    "SELECT id, judul FROM books ORDER BY judul"
);

$cabang = mysqli_query(
    $koneksi,
    "SELECT id, nama_cabang FROM branches ORDER BY nama_cabang"
);

$dataStok = mysqli_query(
    $koneksi,
    "SELECT book_stocks.*,
            books.judul,
            branches.nama_cabang
     FROM book_stocks
     JOIN books ON book_stocks.book_id = books.id
     JOIN branches ON book_stocks.branch_id = branches.id
     ORDER BY books.judul"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Stok</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="dashboard.php" class="logo">LihatBuku Admin</a>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="index.php">Beranda</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
    <h1>Pengelolaan Stok Buku</h1>
    <?php if ($error): ?>
        <p style="color:red;"><?= e($error) ?></p>
    <?php endif; ?>
    <?php if ($berhasil): ?>
        <p style="color:green;"><?= e($berhasil) ?></p>
    <?php endif; ?>
    <div class="form-box">
        <h2>Tambah atau Update Stok</h2>
        <form method="POST" onsubmit="return validasiForm(this)">
            <input type="hidden" name="csrf_token"
                   value="<?= csrf_token() ?>">
            <input type="hidden" name="aksi" value="simpan">
            <label>Pilih Buku</label>
            <select name="book_id" required>
                <option value="">Pilih Buku</option>
                <?php while ($b = mysqli_fetch_assoc($buku)): ?>
                <option value="<?= (int)$b["id"] ?>">
                    <?= e($b["judul"]) ?>
                </option>
                <?php endwhile; ?>
            </select>
            <label>Pilih Cabang</label>
            <select name="branch_id" required>
                <option value="">Pilih Cabang</option>
                <?php while ($c = mysqli_fetch_assoc($cabang)): ?>
                <option value="<?= (int)$c["id"] ?>">
                    <?= e($c["nama_cabang"]) ?>
                </option>
                <?php endwhile; ?>
            </select>
            <label>Jumlah Stok</label>
            <input type="number"
                   name="jumlah_stok"
                   min="0"
                   required>
            <button type="submit">Simpan Stok</button>
        </form>
    </div>
    <br>
    <h2>Daftar Stok Buku</h2>
    <div class="table-wrap">
        <table>
            <tr>
                <th>No</th>
                <th>Nama Buku</th>
                <th>Cabang</th>
                <th>Jumlah Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            <?php $no = 1; ?>
            <?php while ($data = mysqli_fetch_assoc($dataStok)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= e($data["judul"]) ?></td>
                <td><?= e($data["nama_cabang"]) ?></td>
                <td><?= (int)$data["jumlah_stok"] ?></td>
                <td>
                    <?= $data["jumlah_stok"] > 0
                        ? "Tersedia"
                        : "Habis" ?>
                </td>
                <td>
                    <form method="POST"
                          onsubmit="return konfirmasiHapus()">
                        <input type="hidden" name="csrf_token"
                               value="<?= csrf_token() ?>">
                        <input type="hidden" name="aksi"
                               value="hapus">
                        <input type="hidden" name="id"
                               value="<?= (int)$data["id"] ?>">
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