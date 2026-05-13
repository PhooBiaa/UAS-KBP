<?php
require_once 'class/akun.php';
$akun = new Akun();
$akun->cekLogin();

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
    
    
    if (in_array($ext, ['jpg','jpeg','png','webp'])) {
        $dir = __DIR__ . '/uploads/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        
        
        $filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $path = $dir . $filename;
        
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $path)) {
            $dbPath = 'uploads/' . $filename;
            $uid = (int)$_SESSION['user_id'];
            $conn = $akun->getConnection();
            
            // Hapus avatar lama di server agar penyimpanan tidak penuh
            $res = mysqli_query($conn, "SELECT avatar_image FROM users WHERE id=$uid");
            if ($res && $row = mysqli_fetch_assoc($res)) {
                if (!empty($row['avatar_image']) && file_exists(__DIR__ . '/' . $row['avatar_image'])) {
                    unlink(__DIR__ . '/' . $row['avatar_image']);
                }
            }
            
            // Simpan ke database dan perbarui Session
            mysqli_query($conn, "UPDATE users SET avatar_image='$dbPath' WHERE id=$uid");
            $_SESSION['avatar_image'] = $dbPath;
        }
    }
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit;