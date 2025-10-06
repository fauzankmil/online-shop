<?php
include '../../config.php';

// Fungsi untuk menyimpan pilihan kurir untuk semua invoice dalam grup
if (isset($_POST['group_code']) && isset($_POST['kurir']) && isset($_POST['id_kurir']) && isset($_POST['layanan_kurir']) && isset($_POST['etd']) && isset($_POST['harga_ongkir'])) {
    
    $group_code = $_POST['group_code'];
    $kurir = $_POST['kurir'];
    $id_kurir = $_POST['id_kurir'];
    $layanan_kurir = $_POST['layanan_kurir'];
    $etd = $_POST['etd'];
    $harga_ongkir = $_POST['harga_ongkir'];
    
    // Get all invoices in this group
    $invoices = $server->query("SELECT * FROM `invoice` WHERE `group_invoice`='$group_code' AND `id_user`='$iduser'");
    
    // Calculate shipping cost for each invoice based on its quantity
    $total_updates = 0;
    
    while ($invoice = mysqli_fetch_assoc($invoices)) {
        $invoice_id = $invoice['idinvoice'];
        $jumlah = $invoice['jumlah'];
        
        // Calculate shipping cost for this item
        $item_shipping_cost = ($harga_ongkir / mysqli_num_rows($invoices)) * $jumlah;
        
        // Update the invoice with new shipping info
        $update_invoice = $server->query("UPDATE `invoice` SET 
            `kurir`='$kurir',
            `id_kurir`='$id_kurir',
            `layanan_kurir`='$layanan_kurir',
            `etd`='$etd',
            `harga_ongkir`='$item_shipping_cost'
            WHERE `idinvoice`='$invoice_id' AND `id_user`='$iduser'");
            
        if ($update_invoice) {
            $total_updates++;
        }
    }
    
    if ($total_updates > 0) {
        echo "<script>
            document.getElementById('ubah_ongkir').style.display = 'none';
            location.reload();
        </script>";
    } else {
        echo "<script>
            alert('Gagal mengubah ongkir!');
            document.getElementById('ubah_ongkir').style.display = 'none';
        </script>";
    }
} else {
    echo "<script>
        alert('Parameter tidak lengkap!');
        document.getElementById('ubah_ongkir').style.display = 'none';
    </script>";
}