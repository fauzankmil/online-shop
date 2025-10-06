<?php
include '../../config.php';

// Pastikan parameter group_code ada
if (!isset($_POST['group_code'])) {
    echo "Parameter group_code diperlukan";
    exit;
}

$group_code = $_POST['group_code'];
$id_provinsi = $_POST['id_provinsi'];
$provinsi = $_POST['provinsi'];
$id_kota = $_POST['id_kota'];
$kota = $_POST['kota'];
$alamat_lengkap = $_POST['alamat_lengkap'];

// Dapatkan semua invoice dalam grup ini
$get_invoices = $server->query("SELECT * FROM `invoice` WHERE `group_invoice`='$group_code' AND `id_user`='$iduser'");

if (mysqli_num_rows($get_invoices) == 0) {
    echo "Grup invoice tidak ditemukan";
    exit;
}

// Variable untuk menyimpan total ongkir seluruh invoice
$total_update_success = 0;

// Untuk setiap invoice, update informasi lokasi dan hitung ongkir
while ($invoice = mysqli_fetch_assoc($get_invoices)) {
    $id_invoice = $invoice['idinvoice'];
    $id_iklan = $invoice['id_iklan'];
    $jumlah = $invoice['jumlah'];
    
    // Get product weight for shipping calculation
    $get_product = $server->query("SELECT * FROM `iklan` WHERE `id`='$id_iklan'");
    $product_data = mysqli_fetch_assoc($get_product);
    $berat_barang = $product_data['berat'];
    
    // Set shipping variables
    $kurir = 'jne';
    $id_kurir = '0';
    
    // Calculate shipping cost with Raja Ongkir API
    $curl_jne = curl_init();
    curl_setopt_array($curl_jne, array(
        CURLOPT_URL => "https://api.rajaongkir.com/starter/cost",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => "origin=$kota_id_toko&destination=$id_kota&weight=$berat_barang&courier=$kurir",
        CURLOPT_HTTPHEADER => array(
            "content-type: application/x-www-form-urlencoded",
            "key: $rajaongkir_key"
        ),
    ));
    
    $response_cost_jne = curl_exec($curl_jne);
    $err_cost_jne = curl_error($curl_jne);
    curl_close($curl_jne);
    
    if ($err_cost_jne) {
        echo "cURL Error #:" . $err_cost_jne;
    } else {
        $data_cost_jne = json_decode($response_cost_jne, true);
        $data_cost_jne_arr = $data_cost_jne['rajaongkir']['results']['0']['costs'];
        $kurir_ongkir = $data_cost_jne['rajaongkir']['results']['0']['code'];
        $kurir_layanan_ongkir = $data_cost_jne_arr[$id_kurir]['service'];
        $etd_ongkir = $data_cost_jne_arr[$id_kurir]['cost']['0']['etd'];
        $harga_ongkir = $data_cost_jne_arr[$id_kurir]['cost']['0']['value'] * $jumlah;
        
        // Prepare location data
        $prov_inv = $id_provinsi . ',' . $provinsi;
        $kota_inv = $id_kota . ',' . $kota;
        
        // Update the invoice with new location and shipping info
        $update_invoice = $server->query("UPDATE `invoice` SET 
            `provinsi`='$prov_inv', 
            `kota`='$kota_inv', 
            `alamat_lengkap`='$alamat_lengkap',
            `kurir`='$kurir_ongkir',
            `layanan_kurir`='$kurir_layanan_ongkir',
            `etd`='$etd_ongkir',
            `harga_ongkir`='$harga_ongkir'
            WHERE `idinvoice`='$id_invoice' AND `id_user`='$iduser'");
            
        if ($update_invoice) {
            $total_update_success++;
        }
    }
}

if ($total_update_success > 0) {
    // First, check if the user already has location data
    $check_lokasi = $server->query("SELECT * FROM `lokasi_user` WHERE `id_user`='$iduser'");
    
    if (mysqli_num_rows($check_lokasi) > 0) {
        // Update existing location
        $update_lokasi = $server->query("UPDATE `lokasi_user` SET 
            `provinsi`='$provinsi',
            `id_provinsi`='$id_provinsi',
            `kota`='$kota',
            `id_kota`='$id_kota',
            `alamat_lengkap`='$alamat_lengkap'
            WHERE `id_user`='$iduser'");
    } else {
        // Insert new location
        $insert_lokasi = $server->query("INSERT INTO `lokasi_user`
            (`id_user`, `provinsi`, `id_provinsi`, `kota`, `id_kota`, `alamat_lengkap`) 
            VALUES ('$iduser', '$provinsi', '$id_provinsi', '$kota', '$id_kota', '$alamat_lengkap')");
    }
    
    echo "<script>alert('Alamat pengiriman berhasil disimpan');</script>";
} else {
    echo "<script>alert('Gagal menyimpan alamat pengiriman');</script>";
}