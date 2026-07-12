<?php
// Lokasi: src/views/admin/users.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AdminController.php';

// Cek login dan role
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../public/login.php");
    exit;
}

 $admin = new AdminController();

// Logika Hapus User
if (isset($_GET['delete'])) {
    $id_delete = intval($_GET['delete']);
    
    // Keamanan Tambahan: Cek dulu role user yang mau dihapus
    $cek_user = mysqli_query($GLOBALS['koneksi'], "SELECT role FROM users WHERE id='$id_delete'");
    $data_user = mysqli_fetch_assoc($cek_user);

    // Jika user bukan admin, baru boleh hapus
    if ($data_user && $data_user['role'] != 'admin') {
        $admin->deleteUser($id_delete);
        // Redirect agar refresh
        header("Location: users.php?msg=deleted");
        exit;
    } else {
        // Jika mencoba hapus admin, tolak
        header("Location: users.php?error=cannot_delete_admin");
        exit;
    }
}

 $users = $admin->getAllUsers();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola User - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --accent: #dc3545; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 250px; background: var(--black); color: white; display: flex; flex-direction: column; border-right: 2px solid var(--accent); }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--accent); margin: 0; font-size: 22px; }
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; border-left: 4px solid transparent; transition: 0.3s; }
        .nav-menu li a:hover, .nav-menu li a.active { background: #1E1E1E; color: #fff; border-left-color: var(--accent); }
        
        /* Main Content */
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        h1 { margin-top: 0; }
        
        /* Alert Messages */
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; font-size: 14px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        table { width: 100%; background: white; border-collapse: collapse; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-top: 20px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #333; color: white; }
        tr:hover { background: #f9f9f9; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-buyer { background: #e7f3ff; color: #0056b3; }
        .badge-seller { background: #fff3cd; color: #856404; }
        .badge-admin { background: #d4edda; color: #155724; }
        
        .btn-delete { background: #ffdddd; color: red; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 12px; border: 1px solid #ffcccc; }
        .btn-delete:hover { background: red; color: white; }
        
        .protected-text { color: #888; font-size: 12px; font-style: italic; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-user-shield"></i> Admin</h2>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php" class="active"><i class="fas fa-users"></i> Kelola User</a></li>
            <li><a href="categories.php"><i class="fas fa-list"></i> Kategori</a></li>
            <li><a href="payments.php"><i class="fas fa-credit-card"></i> Pembayaran</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main">
        <h1>Manajemen User</h1>
        <p>Berikut adalah daftar semua pengguna terdaftar.</p>

        <!-- Pesan Notifikasi -->
        <?php if(isset($_GET['msg'])) : ?>
            <div class="alert alert-success">User berhasil dihapus.</div>
        <?php endif; ?>
        <?php if(isset($_GET['error'])) : ?>
            <div class="alert alert-danger">Gagal! Admin tidak bisa dihapus.</div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>No</th> <!-- Kolom Nomor Urut -->
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1; // Inisialisasi Nomor
                while($u = mysqli_fetch_assoc($users)) : 
                ?>
                <tr>
                    <td><?php echo $no++; ?></td> <!-- Menampilkan Nomor -->
                    <td><?php echo htmlspecialchars($u['name']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $u['role']; ?>">
                            <?php echo ucfirst($u['role']); ?>
                        </span>
                    </td>
                    <td>
                        <!-- Logika Proteksi Admin -->
                        <?php if($u['role'] == 'admin') : ?>
                            <span class="protected-text"><i class="fas fa-lock"></i> Protected</span>
                        <?php else : ?>
                            <a href="users.php?delete=<?php echo $u['id']; ?>" class="btn-delete" onclick="return confirm('Yakin hapus user ini?')">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>