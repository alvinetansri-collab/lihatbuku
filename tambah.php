<?php
require "koneksi.php";

wajib_admin();
$error = "";

$kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM categories ORDER BY nama_kategori"
);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    cek_csrf();
    $judul = trim($_POST["judul"] ?? "");
    $penulis = trim($_POST["penulis"] ?? "");
    $category = (int)($_POST["category_id"] ?? 0);
    $harga = $_POST["harga"] ?? "";
    $tahun = $_POST["tahun"] ?? "";
    $sinopsis = trim($_POST["sinopsis"] ?? "");
    if (
        $judul == "" ||
        $penulis == "" ||
        strlen($judul) > 200 ||
        strlen($penulis) > 150 ||
        !is_numeric($harga) ||
        $harga < 0 ||
        !ctype_digit((string)$tahun) ||
        (int)$tahun < 1000 ||
        (int)$tahun > (int)date("Y")
    ) {
        $error = "Data buku tidak valid.";
    } else {
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id FROM categories WHERE id = ?"
        );
        mysqli_stmt_bind_param($cek, "i", $category);
        mysqli_stmt_execute($cek);
        if (mysqli_num_rows(mysqli_stmt_get_result($cek)) == 0) {
            $error = "Kategori tidak ditemukan.";
        } elseif (
            !isset($_FILES["cover"]) ||
            $_FILES["cover"]["error"] !== UPLOAD_ERR_OK
        ) {
            $error = "Silakan pilih gambar cover buku.";
        } else {
            $info = getimagesize($_FILES["cover"]["tmp_name"]);
            $tipe = mime_content_type($_FILES["cover"]["tmp_name"]);
            $format = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];
            if ($info === false || !isset($format[$tipe])) {
                $error = "Format gambar harus JPG, PNG, atau WEBP.";
            } elseif ($_FILES["cover"]["size"] > 2 * 1024 * 1024) {
                $error = "Ukuran gambar maksimal 2 MB.";
            } else {
                $folder = "uploads/";
                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }
                $namaFile = bin2hex(random_bytes(16)) . "." . $format[$tipe];
                if (move_uploaded_file(
                    $_FILES["cover"]["tmp_name"],
                    $folder . $namaFile
                )) {
                    $stmt = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO books
                        (judul, penulis, category_id, harga,
                        tahun_terbit, sinopsis, cover)
                        VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssidiss",
                        $judul,
                        $penulis,
                        $category,
                        $harga,
                        $tahun,
                        $sinopsis,
                        $namaFile
                    );
                    if (mysqli_stmt_execute($stmt)) {
                        header("Location: dashboard.php");
                        exit;
                    }
                    unlink($folder . $namaFile);
                    $error = "Gagal menambahkan buku.";
                } else {
                    $error = "Gagal mengupload gambar.";
                }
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
    <title>Tambah Buku</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<main class="form-box">
    <h2>Tambah Buku Baru</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST"
          enctype="multipart/form-data"
          onsubmit="return validasiForm(this)">
        <input type="hidden" name="csrf_token"
               value="<?= csrf_token() ?>">
        <label>Judul Buku</label>
        <input type="text" name="judul" maxlength="200" required>
        <label>Penulis</label>
        <input type="text" name="penulis" maxlength="150" required>
        <label>Kategori</label>
        <select name="category_id" required>
            <option value="">Pilih Kategori</option>
            <?php while ($kat = mysqli_fetch_assoc($kategori)): ?>
                <option value="<?= (int)$kat["id"] ?>">
                    <?= e($kat["nama_kategori"]) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <label>Harga</label>
        <input type="number" name="harga"
               min="0" step="0.01" required>
        <label>Tahun Terbit</label>
        <input type="number" name="tahun"
               min="1000" max="<?= date('Y') ?>" required>
        <label>Sinopsis</label>
        <textarea name="sinopsis" rows="5"></textarea>
        <label>Upload Cover Buku</label>
        <input type="file" name="cover"
               accept="image/jpeg,image/png,image/webp"
               required>
        <button type="submit">Simpan Buku</button>
    </form>
    <br>
    <a href="dashboard.php">Kembali ke Dashboard</a>
</main>
<script src="script.js"></script>
</body>
</html>