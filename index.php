<?php
include 'config.php';
checkAuth();

// Query untuk statistik dashboard
$query_barang = "SELECT COUNT(*) as total FROM barang";
$result_barang = mysqli_query($conn, $query_barang);
$total_barang = mysqli_fetch_assoc($result_barang)['total'];

$query_kategori = "SELECT COUNT(*) as total FROM kategori";
$result_kategori = mysqli_query($conn, $query_kategori);
$total_kategori = mysqli_fetch_assoc($result_kategori)['total'];

$query_stok = "SELECT SUM(stok) as total FROM barang";
$result_stok = mysqli_query($conn, $query_stok);
$total_stok = mysqli_fetch_assoc($result_stok)['total'];

$query_transaksi = "SELECT COUNT(*) as total FROM transaksi WHERE DATE(tanggal_transaksi) = CURDATE()";
$result_transaksi = mysqli_query($conn, $query_transaksi);
$total_transaksi = mysqli_fetch_assoc($result_transaksi)['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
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
                <li class="menu-item active"><a href="index.php">Dashboard</a></li>
                <li class="menu-item"><a href="barang.php">Data Barang</a></li>
                <li class="menu-item"><a href="transaksi.php">Transaksi</a></li>
                <?php if (isAdmin()): ?>
                <li class="menu-item"><a href="manajemen_user.php">Manajemen User</a></li>
                <?php endif; ?>
                <li class="menu-item logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Dashboard</h1>
                <div class="header-logout">
                    <div class="user-welcome">
                        Selamat datang, <strong><?php echo $_SESSION['nama_lengkap']; ?></strong>
                    </div>
                    <span class="role-badge <?php echo $_SESSION['role']; ?>">
                        <?php echo $_SESSION['role']; ?>
                    </span>
                    <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">Logout</a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <h3>Total Barang</h3>
                    <div class="stat-value"><?php echo $total_barang; ?></div>
                    <div class="stat-footer">Jenis barang tersedia</div>
                </div>
                <div class="stat-card">
                    <h3>Total Kategori</h3>
                    <div class="stat-value"><?php echo $total_kategori; ?></div>
                    <div class="stat-footer">Kategori barang</div>
                </div>
                <div class="stat-card">
                    <h3>Total Stok</h3>
                    <div class="stat-value"><?php echo $total_stok ?: 0; ?></div>
                    <div class="stat-footer">Stok barang total</div>
                </div>
                <div class="stat-card">
                    <h3>Transaksi Hari Ini</h3>
                    <div class="stat-value"><?php echo $total_transaksi; ?></div>
                    <div class="stat-footer">Transaksi hari ini</div>
                </div>
            </div>

            <!-- Tabel Barang Terbaru -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">Data Barang Terbaru</h2>
                    <div class="table-controls">
                        <input type="text" class="search-box" placeholder="Search..." id="searchBarang">
                        <a href="barang.php" class="btn btn-primary">Lihat Semua</a>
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
                            <th>Harga Jual</th>
                            <?php if (isAdmin()): ?>
                            <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT b.*, k.nama_kategori FROM barang b 
                                 LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                 ORDER BY b.created_at DESC LIMIT 5";
                        $result = mysqli_query($conn, $query);
                        $no = 1;
                        while($row = mysqli_fetch_assoc($result)) {
                            echo "<tr>";
                            echo "<td>" . $no++ . "</td>";
                            echo "<td>" . $row['id_barang'] . "</td>";
                            echo "<td>" . $row['nama_kategori'] . "</td>";
                            echo "<td>" . $row['nama_barang'] . "</td>";
                            echo "<td>" . $row['merek'] . "</td>";
                            echo "<td>" . $row['stok'] . "</td>";
                            echo "<td>Rp " . number_format($row['harga_jual'], 0, ',', '.') . "</td>";
                            if (isAdmin()) {
                                echo "<td>
                                        <button class='btn btn-primary' onclick='editBarang(\"" . $row['id_barang'] . "\")'>Edit</button>
                                        <button class='btn btn-danger' onclick='hapusBarang(\"" . $row['id_barang'] . "\")'>Hapus</button>
                                      </td>";
                            }
                            echo "</tr>";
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
        // Fungsi pencarian sederhana
        document.getElementById('searchBarang').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        function hapusBarang(id) {
            if(confirm('Apakah Anda yakin ingin menghapus barang ini?')) {
                window.location.href = 'barang.php?delete=' + id;
            }
        }

        function editBarang(id) {
            alert('Fitur edit barang untuk ID: ' + id + ' akan diimplementasikan');
        }
    </script>
</body>
</html>