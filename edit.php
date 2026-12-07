<?php
require "koneksi.php";

wajib_admin();
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("ID buku tidak valid.");
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM books WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$buku = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$buku) {
    die("Buku tidak ditemukan.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    cek_csrf();
    $judul = trim($_POST["judul"] ?? "");
    $penulis = trim($_POST["penulis"] ?? "");
    $category = (int)($_POST["category_id"] ?? 0);
    $harga = $_POST["harga"] ?? "";
    $tahun = $_POST["tahun"] ?? "";
    $sinopsis = trim($_POST["sinopsis"] ?? "");
    $cover = $buku["cover"];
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
        } else {
            $uploadBaru = false;
            $namaFile = "";
            if (
                isset($_FILES["cover"]) &&
                $_FILES["cover"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                if ($_FILES["cover"]["error"] !== UPLOAD_ERR_OK) {
                    $error = "Upload gambar gagal.";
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
                        $namaFile = bin2hex(random_bytes(16))
                            . "." . $format[$tipe];
                        if (move_uploaded_file(
                            $_FILES["cover"]["tmp_name"],
                            $folder . $namaFile
                        )) {
                            $cover = $namaFile;
                            $uploadBaru = true;
                        } else {
                            $error = "Gagal mengupload gambar.";
                        }
                    }
                }
            }
            if ($error == "") {
                $stmt = mysqli_prepare(
                    $koneksi,
                    "UPDATE books SET
                    judul = ?,
                    penulis = ?,
                    category_id = ?,
                    harga = ?,
                    tahun_terbit = ?,
                    sinopsis = ?,
                    cover = ?
                    WHERE id = ?"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssidissi",
                    $judul,
                    $penulis,
                    $category,
                    $harga,
                    $tahun,
                    $sinopsis,
                    $cover,
                    $id
                );
                if (mysqli_stmt_execute($stmt)) {
                    if ($uploadBaru && !empty($buku["cover"])) {
                        $fileLama = "uploads/" . basename($buku["cover"]);

                        if (is_file($fileLama)) {
                            unlink($fileLama);
                        }
                    }
                    header("Location: dashboard.php");
                    exit;
                }
                if ($uploadBaru && is_file("uploads/" . $namaFile)) {
                    unlink("uploads/" . $namaFile);
                }
                $error = "Gagal memperbarui buku.";
            }
        }
    }
}

$kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM categories ORDER BY nama_kategori"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<main class="form-box">
    <h2>Edit Data Buku</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="POST"
          enctype="multipart/form-data"
          onsubmit="return validasiForm(this)">
        <input type="hidden" name="csrf_token"
               value="<?= csrf_token() ?>">
        <label>Judul Buku</label>
        <input type="text" name="judul"
               value="<?= e($buku["judul"]) ?>"
               maxlength="200" required>
        <label>Penulis</label>
        <input type="text" name="penulis"
               value="<?= e($buku["penulis"]) ?>"
               maxlength="150" required>
        <label>Kategori</label>
        <select name="category_id" required>
            <?php while ($kat = mysqli_fetch_assoc($kategori)): ?>
                <option
                    value="<?= (int)$kat["id"] ?>"
                    <?= $buku["category_id"] == $kat["id"]
                        ? "selected" : "" ?>>
                    <?= e($kat["nama_kategori"]) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <label>Harga</label>
        <input type="number" name="harga"
               min="0" step="0.01"
               value="<?= e($buku["harga"]) ?>" required>
        <label>Tahun Terbit</label>
        <input type="number" name="tahun"
               min="1000" max="<?= date('Y') ?>"
               value="<?= e($buku["tahun_terbit"]) ?>" required>
        <label>Sinopsis</label>
        <textarea name="sinopsis" rows="5"><?= e($buku["sinopsis"]) ?></textarea>
        <label>Cover Saat Ini</label>
        <?php if (!empty($buku["cover"])): ?>
            <img src="uploads/<?= e($buku["cover"]) ?>"
                 alt="Cover buku"
                 width="120">
        <?php else: ?>
            <p>Belum ada cover.</p>
        <?php endif; ?>
        <label>Upload Cover Baru (Opsional)</label>
        <input type="file" name="cover"
               accept="image/jpeg,image/png,image/webp">
        <button type="submit">Update Buku</button>
    </form>
    <br>
    <a href="dashboard.php">Kembali</a>
</main>

<script src="script.js"></script>
</body>
</html>