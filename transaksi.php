<?php
include 'config.php';
checkAuth();

// Inisialisasi keranjang di session
if(!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Handle tambah ke keranjang
if(isset($_POST['tambah_keranjang'])) {
    $id_barang = $_POST['id_barang'];
    $qty = (int)$_POST['qty'];
    
    $query = "SELECT * FROM barang WHERE id_barang = '$id_barang' AND stok >= $qty";
    $result = mysqli_query($conn, $query);
    $barang = mysqli_fetch_assoc($result);
    
    if($barang) {
        $item = [
            'id_barang' => $barang['id_barang'],
            'nama_barang' => $barang['nama_barang'],
            'harga_jual' => $barang['harga_jual'],
            'qty' => $qty,
            'subtotal' => $barang['harga_jual'] * $qty
        ];
        
        // Cek apakah barang sudah ada di keranjang
        $found = false;
        foreach($_SESSION['keranjang'] as &$keranjang_item) {
            if($keranjang_item['id_barang'] == $id_barang) {
                $keranjang_item['qty'] += $qty;
                $keranjang_item['subtotal'] = $keranjang_item['harga_jual'] * $keranjang_item['qty'];
                $found = true;
                break;
            }
        }
        
        if(!$found) {
            $_SESSION['keranjang'][] = $item;
        }
    } else {
        echo "<script>alert('Stok tidak mencukupi atau barang tidak ditemukan!');</script>";
    }
}

// Handle hapus dari keranjang
if(isset($_GET['hapus_keranjang'])) {
    $index = (int)$_GET['hapus_keranjang'];
    if(isset($_SESSION['keranjang'][$index])) {
        unset($_SESSION['keranjang'][$index]);
        $_SESSION['keranjang'] = array_values($_SESSION['keranjang']);
    }
    header("Location: transaksi.php");
    exit();
}

// Handle reset keranjang
if(isset($_GET['reset'])) {
    $_SESSION['keranjang'] = [];
    header("Location: transaksi.php");
    exit();
}

// Handle proses transaksi
if(isset($_POST['proses_transaksi'])) {
    $total_harga = (float)$_POST['total_harga'];
    $bayar = (float)$_POST['bayar'];
    
    if($bayar < $total_harga) {
        echo "<script>alert('Jumlah pembayaran kurang!');</script>";
    } else {
        $kembalian = $bayar - $total_harga;
        
        // Insert transaksi
        $id_user = $_SESSION['user_id'];
        $query_transaksi = "INSERT INTO transaksi (total_harga, bayar, kembalian, id_user) VALUES ($total_harga, $bayar, $kembalian, $id_user)";
        
        
            $id_transaksi = mysqli_insert_id($conn);
            
            // Insert detail transaksi
            foreach($_SESSION['keranjang'] as $item) {
                $id_barang = $item['id_barang'];
                $qty = $item['qty'];
                $harga = $item['harga_jual'];
                $subtotal = $item['subtotal'];
                
                $query_detail = "INSERT INTO detail_transaksi (id_transaksi, id_barang, qty, harga, subtotal) 
                                 VALUES ($id_transaksi, '$id_barang', $qty, $harga, $subtotal)";
                mysqli_query($conn, $query_detail);
                
                // Update stok barang
                $query_update_stok = "UPDATE barang SET stok = stok - $qty WHERE id_barang = '$id_barang'";
                mysqli_query($conn, $query_update_stok);
            }
            
            // Kosongkan keranjang
            $_SESSION['keranjang'] = [];
            
            echo "<script>
                    alert('Transaksi berhasil!\\\\nTotal: Rp " . number_format($total_harga, 0, ',', '.') . "\\\\nBayar: Rp " . number_format($bayar, 0, ',', '.') . "\\\\nKembalian: Rp " . number_format($kembalian, 0, ',', '.') . "');
                    window.location.href = 'transaksi.php';
                  </script>";
            echo "<script>alert('Terjadi kesalahan saat memproses transaksi!');</script>";
        }
    }


// Query barang untuk pilihan
$query_barang = "SELECT * FROM barang WHERE stok > 0 ORDER BY nama_barang";
$result_barang = mysqli_query($conn, $query_barang);

// Hitung total keranjang
$total_keranjang = 0;
foreach($_SESSION['keranjang'] as $item) {
    $total_keranjang += $item['subtotal'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Kasir - Transaksi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="logo">
                <h1>NELNDAH MART</h1>
                <div class="user-info-sidebar">
                    <?php echo $_SESSION['nama_lengkap']; ?> 
                    <span class="role-badge <?php echo $_SESSION['role']; ?>">
                        <?php echo $_SESSION['role']; ?>
                    </span>
                </div>
            </div>
            <ul class="menu">
                <li class="menu-item"><a href="index.php">Dashboard</a></li>
                <li class="menu-item"><a href="barang.php">Data Barang</a></li>
                <li class="menu-item active"><a href="transaksi.php">Transaksi</a></li>
                <?php if (isAdmin()): ?>
                <li class="menu-item"><a href="manajemen_user.php">Manajemen User</a></li>
                <?php endif; ?>
                <li class="menu-item logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Keranjang Penjualan</h1>
                <div class="header-logout">
                    <div class="user-welcome">
                        Kasir: <strong><?php echo $_SESSION['nama_lengkap']; ?></strong>
                    </div>
                    <span class="role-badge <?php echo $_SESSION['role']; ?>">
                        <?php echo $_SESSION['role']; ?>
                    </span>
                    <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">Logout</a>
                </div>
            </div>

            <div class="keranjang-container">
                <!-- Form Tambah Barang -->
                <div class="keranjang-items">
                    <h3>Tambah Barang ke Keranjang</h3>
                    <form method="POST" style="margin-bottom: 20px;">
                        <div class="form-group">
                            <label>Pilih Barang:</label>
                            <select name="id_barang" class="form-control" required>
                                <option value="">-- Pilih Barang --</option>
                                <?php 
                                mysqli_data_seek($result_barang, 0); // Reset pointer result
                                while($barang = mysqli_fetch_assoc($result_barang)): ?>
                                    <option value="<?php echo $barang['id_barang']; ?>">
                                        <?php echo $barang['nama_barang'] . " - Rp " . number_format($barang['harga_jual'], 0, ',', '.') . " (Stok: " . $barang['stok'] . ")"; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Jumlah:</label>
                            <input type="number" name="qty" class="form-control" value="1" min="1" required>
                        </div>
                        <button type="submit" name="tambah_keranjang" class="btn btn-primary">Tambah ke Keranjang</button>
                    </form>

                    <!-- Daftar Keranjang -->
                    <h3>Keranjang Belanja</h3>
                    <?php if(empty($_SESSION['keranjang'])): ?>
                        <p style="text-align: center; color: #7f8c8d; padding: 20px;">Keranjang kosong</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Barang</th>
                                    <th>Harga</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach($_SESSION['keranjang'] as $index => $item): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                                        <td>Rp <?php echo number_format($item['harga_jual'], 0, ',', '.'); ?></td>
                                        <td><?php echo $item['qty']; ?></td>
                                        <td>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                        <td>
                                            <a href="transaksi.php?hapus_keranjang=<?php echo $index; ?>" class="btn btn-danger" onclick="return confirm('Hapus dari keranjang?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Ringkasan Transaksi -->
                <div class="keranjang-summary">
                    <h3>Ringkasan Transaksi</h3>
                    <div class="summary-item">
                        <span>Total Harga:</span>
                        <span style="font-weight: bold; color: #2c3e50;">Rp <?php echo number_format($total_keranjang, 0, ',', '.'); ?></span>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="total_harga" value="<?php echo $total_keranjang; ?>">
                        <div class="form-group">
                            <label>Bayar (Rp):</label>
                            <input type="number" name="bayar" class="form-control" required min="<?php echo $total_keranjang; ?>" value="<?php echo $total_keranjang; ?>">
                        </div>
                        
                        <button type="submit" name="proses_transaksi" class="btn btn-success" <?php echo empty($_SESSION['keranjang']) ? 'disabled' : ''; ?>>Proses Transaksi</button>
                        <a href="transaksi.php?reset=1" class="btn btn-danger" onclick="return confirm('Yakin ingin mengosongkan keranjang?')">Reset Keranjang</a>
                    </form>

                    <?php if(!empty($_SESSION['keranjang'])): ?>
                    <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                        <h4>Info Transaksi</h4>
                        <p>Jumlah item: <strong><?php echo count($_SESSION['keranjang']); ?></strong></p>
                        <p>Total item: <strong><?php echo array_sum(array_column($_SESSION['keranjang'], 'qty')); ?></strong></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="footer">
                <p>Eaa Mart | Login sebagai: <?php echo $_SESSION['nama_lengkap']; ?> (<?php echo $_SESSION['role']; ?>)</p>
            </div>
        </div>
    </div>
</body>
</html>
