<?php
include '../../config.php';

if (isset($_POST['id_invoice'])) {
    $id_invoice = $_POST['id_invoice'];
    $waktu_selesai = date('Y-m-d H:i:s');
    
    // Verifikasi bahwa invoice ini milik user yang login
    $check_invoice = $server->query("SELECT * FROM `invoice` WHERE `idinvoice`='$id_invoice' AND `id_user`='$iduser' AND `tipe_progress`='Dikirim'");
    
    if (mysqli_num_rows($check_invoice) > 0) {
        // Update status invoice menjadi Selesai
        $update_invoice = $server->query("UPDATE `invoice` SET 
            `tipe_progress`='Selesai',
            `waktu_selesai`='$waktu_selesai'
            WHERE `idinvoice`='$id_invoice' AND `id_user`='$iduser'");
            
        if ($update_invoice) {
            // Tambahkan notifikasi
            $insert_notif = $server->query("INSERT INTO `notification`
                (`id_user`, `id_invoice`, `nama_notif`, `deskripsi_notif`, `waktu_notif`) 
                VALUES ('$iduser', '$id_invoice', 'Pesanan Telah Sampai', 'Pesanan sudah sampai ke tempat tujuan', '$waktu_selesai')");
                
            

            // pindah ke halaman sudah sampai
            // echo "<script>window.location.href='sudah-sampai';</script>";
        } else {
            echo "<script>alert('Gagal mengupdate status pesanan');</script>";
        }
    } else {
        echo "<script>alert('Invoice tidak ditemukan atau bukan milik Anda');</script>";
    }
} else {
    echo "<script>alert('Parameter tidak lengkap');</script>";
}
?>
