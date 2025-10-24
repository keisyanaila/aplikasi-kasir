<?php
include 'config.php';
checkAuth();

// Hanya admin yang bisa menghapus barang
if(isset($_GET['delete']) && isAdmin()) {
    $id_barang = $_GET['delete'];
    $query = "DELETE FROM barang WHERE id_barang = '$id_barang'";
    mysqli_query($conn, $query);
    header("Location: barang.php");
    exit();
}

// Handle search
$search = "";
if(isset($_GET['search'])) {
    $search = $_GET['search'];
    $query = "SELECT b.*, k.nama_kategori FROM barang b 
              LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
              WHERE b.nama_barang LIKE '%$search%' OR b.id_barang LIKE '%$search%' 
              ORDER BY b.created_at DESC";
} else {
    $query = "SELECT b.*, k.nama_kategori FROM barang b 
              LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
              ORDER BY b.created_at DESC";
}

$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="logo">
                <h1>Eaa Mart</h1>
                <div class="user-info-sidebar">
                    <?php echo $_SESSION['nama_lengkap']; ?> 
                    <span class="role-badge <?php echo $_SESSION['role']; ?>">
                        <?php echo $_SESSION['role']; ?>
                    </span>
                </div>
            </div>
            <ul class="menu">
                <li class="menu-item"><a href="index.php">Dashboard</a></li>
                <li class="menu-item active"><a href="barang.php">Data Barang</a></li>
                <li class="menu-item"><a href="transaksi.php">Transaksi</a></li>
                <?php if (isAdmin()): ?>
                <li class="menu-item"><a href="manajemen_user.php">Manajemen User</a></li>
                <?php endif; ?>
                <li class="menu-item logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Data Barang</h1>
                <div class="header-logout">
                    <div class="user-welcome">
                        Halo, <strong><?php echo $_SESSION['nama_lengkap']; ?></strong>
                    </div>
                    <span class="role-badge <?php echo $_SESSION['role']; ?>">
                        <?php echo $_SESSION['role']; ?>
                    </span>
                    <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">Logout</a>
                </div>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">Tabel Barang</h2>
                    <div class="table-controls">
                        <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                            <input type="text" name="search" class="search-box" placeholder="Search data barang..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary">Cari</button>
                            <a href="barang.php" class="btn">Reset</a>
                        </form>
                        <?php if (isAdmin()): ?>
                        <button class="btn btn-success" onclick="tambahBarang()">Tambah Barang</button>
                        <?php endif; ?>
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Barang</th>
                            <th>Kategori</th>
                            <th>Nama Barang</th>
                            <th>Merek</th>
                            <th>Stok</th>
                            <th>Harga Beli</th>
                            <th>Harga Jual</th>
                            <th>Satuan</th>
                            <?php if (isAdmin()): ?>
                            <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if(mysqli_num_rows($result) > 0) {
                            while($row = mysqli_fetch_assoc($result)) {
                                echo "<tr>";
                                echo "<td>" . $no++ . "</td>";
                                echo "<td>" . htmlspecialchars($row['id_barang']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['nama_kategori']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['nama_barang']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['merek']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['stok']) . "</td>";
                                echo "<td>Rp " . number_format($row['harga_beli'], 0, ',', '.') . "</td>";
                                echo "<td>Rp " . number_format($row['harga_jual'], 0, ',', '.') . "</td>";
                                echo "<td>" . htmlspecialchars($row['satuan']) . "</td>";
                                if (isAdmin()) {
                                    echo "<td>
                                            <button class='btn btn-primary' onclick='editBarang(\"" . $row['id_barang'] . "\")'>Edit</button>
                                            <button class='btn btn-danger' onclick='hapusBarang(\"" . $row['id_barang'] . "\")'>Hapus</button>
                                          </td>";
                                }
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='" . (isAdmin() ? '10' : '9') . "' style='text-align: center;'>Tidak ada data barang</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="footer">
                <p>Eaa Mart | Login sebagai: <?php echo $_SESSION['nama_lengkap']; ?> (<?php echo $_SESSION['role']; ?>)</p>
            </div>
        </div>
    </div>

    <script>
        function hapusBarang(id) {
            if(confirm('Apakah Anda yakin ingin menghapus barang ini?')) {
                window.location.href = 'barang.php?delete=' + id;
            }
        }

        function tambahBarang() {
            alert('fiturnya lom bisa bu');
            // Di sini bisa diarahkan ke form tambah barang
        }

        function editBarang(id) {
            alert('Fitur edit barang untuk ID: ' + id + ' fiturnya blom bisa bu');
            // Di sini bisa diarahkan ke form edit barang
        }
    </script>
</body>
</html>