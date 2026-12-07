-- Ekspor struktur dan data awal LihatBuku
-- Dapat diimpor melalui phpMyAdmin. Database juga dapat dibuat otomatis oleh koneksi.php.
CREATE DATABASE IF NOT EXISTS lihatbuku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lihatbuku;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','pengunjung') NOT NULL DEFAULT 'pengunjung',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama_kategori VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS books (
 id INT AUTO_INCREMENT PRIMARY KEY,
 category_id INT NULL,
 judul VARCHAR(200) NOT NULL,
 penulis VARCHAR(150) NOT NULL,
 harga DECIMAL(12,2) NOT NULL DEFAULT 0,
 tahun_terbit YEAR NULL,
 sinopsis TEXT,
 cover VARCHAR(500),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_books_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS branches (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama_cabang VARCHAR(150) NOT NULL UNIQUE,
 alamat TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS book_stocks (
 id INT AUTO_INCREMENT PRIMARY KEY,
 book_id INT NOT NULL,
 branch_id INT NOT NULL,
 jumlah_stok INT NOT NULL DEFAULT 0,
 UNIQUE KEY unik_buku_cabang (book_id, branch_id),
 CONSTRAINT fk_stock_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
 CONSTRAINT fk_stock_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (nama_kategori) VALUES
('Novel'),('Pendidikan'),('Teknologi'),('Sejarah'),('Komik');

INSERT IGNORE INTO branches (nama_cabang,alamat) VALUES
('Gramedia Tangerang','Tangerang, Banten'),
('Gramedia Jakarta','Jakarta'),
('Gramedia Bandung','Bandung');

-- Akun admin awal: admin@lihatbuku.com / admin123
-- Password disimpan sebagai hash bcrypt. Jika akun dibuat otomatis oleh koneksi.php,
-- baris admin ini tidak perlu dijalankan lagi.
