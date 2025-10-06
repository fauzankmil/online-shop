<?php
include '../../config.php';

// Pastikan parameter group_code ada
if (!isset($_POST['group_code'])) {
    echo "<script>alert('Parameter group_code diperlukan');</script>";
    exit;
}

$group_code = $_POST['group_code'];
$bank = $_POST['bank'];

// Pastikan direktori untuk upload file ada
$upload_dir = '../../assets/image/bukti_transfer/';
if (!file_exists($upload_dir)) {
    // Jika direktori tidak ada, coba buat
    if (!mkdir($upload_dir, 0777, true)) {
        echo "<script>alert('Gagal membuat direktori untuk upload. Silakan hubungi administrator.');</script>";
        exit;
    }
}

// Upload file bukti transfer
$nama_file = $group_code . '-bukti-transfer.jpg';
$tujuan_upload = $upload_dir . $nama_file;

// Cek apakah file yang diupload adalah gambar
$tipe_file = $_FILES['file_bukti']['type'];
if ($tipe_file != "image/jpeg" && $tipe_file != "image/png") {
    echo "<script>
        alert('Format file harus JPG/PNG!');
        document.getElementById('alert_file_npng_bt').style.display = 'block';
    </script>";
    exit;
}

// Upload gambar dengan penanganan error yang lebih baik
if (move_uploaded_file($_FILES['file_bukti']['tmp_name'], $tujuan_upload)) {
    // Jika berhasil upload, update semua invoice dalam grup
    $get_invoices = $server->query("SELECT * FROM `invoice` WHERE `group_invoice`='$group_code' AND `id_user`='$iduser'");
    
    if (mysqli_num_rows($get_invoices) == 0) {
        echo "<script>alert('Grup invoice tidak ditemukan');</script>";
        exit;
    }
    
    $waktu_transaksi = date('Y-m-d H:i:s');
    $total_update_success = 0;
    
    // Update semua invoice dalam grup dengan bukti transfer yang sama
    while ($invoice = mysqli_fetch_assoc($get_invoices)) {
        $id_invoice = $invoice['idinvoice'];
        
        $update_bukti = $server->query("UPDATE `invoice` SET 
            `bukti_transfer`='$nama_file',
            `bank_manual`='$bank',
            `waktu_transaksi`='$waktu_transaksi',
            `tipe_progress`='Dikemas'
            WHERE `idinvoice`='$id_invoice' AND `id_user`='$iduser'");
            
        if ($update_bukti) {
            $total_update_success++;
            
            // Tambahkan notifikasi untuk setiap invoice
            $insert_notif_1 = $server->query("INSERT INTO `notification`
                (`id_user`, `id_invoice`, `nama_notif`, `deskripsi_notif`, `waktu_notif`) 
                VALUES ('$iduser', '$id_invoice', 'Pembayaran Berhasil', 'Pembayaran pesanan sudah berhasil terverifikasi', '$waktu_transaksi')");
                
            $insert_notif_2 = $server->query("INSERT INTO `notification`
                (`id_user`, `id_invoice`, `nama_notif`, `deskripsi_notif`, `waktu_notif`) 
                VALUES ('$iduser', '$id_invoice', 'Pesanan Dikemas', 'Pesanan sedang dalam proses pengemasan oleh penjual', '$waktu_transaksi')");
        }
    }
    
    if ($total_update_success > 0) {
        echo "<script>
            alert('Bukti transfer berhasil diupload!');
            window.location.href = '" . $url . "checkout/group/" . $group_code . "'; 
        </script>";
    } else {
        echo "<script>alert('Gagal mengupdate invoice!');</script>";
    }
} else {
    // Tampilkan pesan error yang lebih detail
    $error_msg = '';
    switch ($_FILES['file_bukti']['error']) {
        case UPLOAD_ERR_INI_SIZE:
            $error_msg = 'File terlalu besar, melebihi batas ukuran yang diperbolehkan';
            break;
        case UPLOAD_ERR_FORM_SIZE:
            $error_msg = 'File terlalu besar, melebihi batas ukuran form';
            break;
        case UPLOAD_ERR_PARTIAL:
            $error_msg = 'File hanya terupload sebagian';
            break;
        case UPLOAD_ERR_NO_FILE:
            $error_msg = 'Tidak ada file yang diupload';
            break;
        case UPLOAD_ERR_NO_TMP_DIR:
            $error_msg = 'Folder temporary tidak ditemukan';
            break;
        case UPLOAD_ERR_CANT_WRITE:
            $error_msg = 'Gagal menulis file ke disk';
            break;
        case UPLOAD_ERR_EXTENSION:
            $error_msg = 'Upload dihentikan oleh ekstensi';
            break;
        default:
            $error_msg = 'Pastikan folder tujuan ada dan writable (' . $upload_dir . ')';
            break;
    }
    
    echo "<script>alert('Gagal mengupload file: " . $error_msg . "');</script>";
}