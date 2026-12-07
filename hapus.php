<?php
require "koneksi.php";

wajib_admin();

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: dashboard.php");
    exit;
}

cek_csrf();

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("ID buku tidak valid.");
}

$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM books WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
header("Location: dashboard.php");
exit;
?>
