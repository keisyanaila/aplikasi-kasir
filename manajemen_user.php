<?php
include 'config.php';
checkAuth();

// Hanya admin yang bisa mengakses halaman ini
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

// Handle tambah user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Validasi
    if (empty($username) || empty($password) || empty($nama_lengkap)) {
        $error = "Semua field harus diisi!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // Cek apakah username sudah ada
        $check_query = "SELECT id_user FROM users WHERE username = '$username'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user baru
            $insert_query = "INSERT INTO users (username, password, nama_lengkap, role) 
                            VALUES ('$username', '$hashed_password', '$nama_lengkap', '$role')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = "User berhasil ditambahkan!";
            } else {
                $error = "Terjadi kesalahan: " . mysqli_error($conn);
            }
        }
    }
}

// Handle hapus user
if (isset($_GET['hapus_user'])) {
    $id_user = (int)$_GET['hapus_user'];
    
    // Cegah hapus diri sendiri
    if ($id_user == $_SESSION['user_id']) {
        $error = "Tidak dapat menghapus akun sendiri!";
    } else {
        $delete_query = "DELETE FROM users WHERE id_user = $id_user";
        if (mysqli_query($conn, $delete_query)) {
            $success = "User berhasil dihapus!";
        } else {
            $error = "Terjadi kesalahan: " . mysqli_error($conn);
        }
    }
}

// Query semua user
$query_users = "SELECT * FROM users ORDER BY created_at DESC";
$result_users = mysqli_query($conn, $query_users);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Kasir - Manajemen User</title>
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
                <li class="menu-item"><a href="barang.php">Data Barang</a></li>
                <li class="menu-item"><a href="transaksi.php">Transaksi</a></li>
                <li class="menu-item active"><a href="manajemen_user.php">Manajemen User</a></li>
                <li class="menu-item logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Manajemen User</h1>
                <div class="header-logout">
                    <div class="user-welcome">
                        Admin: <strong><?php echo $_SESSION['nama_lengkap']; ?></strong>
                    </div>
                    <span class="role-badge admin"><?php echo $_SESSION['role']; ?></span>
                    <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">Logout</a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Form Tambah User -->
            <div class="form-container">
                <h3>Tambah User Baru</h3>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required minlength="6">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select id="role" name="role" class="form-control" required>
                                <option value="petugas">Petugas</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="tambah_user" class="btn btn-success">Tambah User</button>
                </form>
            </div>

            <!-- Tabel User -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">Daftar User</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Role</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if(mysqli_num_rows($result_users) > 0) {
                            while($user = mysqli_fetch_assoc($result_users)) {
                                echo "<tr>";
                                echo "<td>" . $no++ . "</td>";
                                echo "<td>" . htmlspecialchars($user['username']) . "</td>";
                                echo "<td>" . htmlspecialchars($user['nama_lengkap']) . "</td>";
                                echo "<td><span class='role-badge " . $user['role'] . "'>" . $user['role'] . "</span></td>";
                                echo "<td>" . date('d/m/Y H:i', strtotime($user['created_at'])) . "</td>";
                                echo "<td>";
                                if ($user['id_user'] != $_SESSION['user_id']) {
                                    echo "<a href='manajemen_user.php?hapus_user=" . $user['id_user'] . "' class='btn btn-danger' onclick='return confirm(\"Yakin ingin menghapus user " . htmlspecialchars($user['username']) . "?\")'>Hapus</a>";
                                } else {
                                    echo "<span style='color: #7f8c8d;'>Akun aktif</span>";
                                }
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align: center;'>Tidak ada data user</td></tr>";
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
</body>
</html>