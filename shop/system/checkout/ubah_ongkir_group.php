<?php
include '../../config.php';

// Fungsi untuk mengubah ongkir pada grup invoice
if (isset($_POST['group_code']) && isset($_POST['kota_tujuan']) && isset($_POST['berat_barang']) && isset($_POST['jumlah_barang'])) {
    $group_code = $_POST['group_code'];
    $kota_tujuan = $_POST['kota_tujuan'];
    $berat_barang = $_POST['berat_barang'];
    $jumlah_barang = $_POST['jumlah_barang'];
    
    // Dapatkan invoices dalam grup
    $invoices = $server->query("SELECT * FROM `invoice` WHERE `group_invoice`='$group_code' AND `id_user`='$iduser'");
    
    // Ambil semua kurir
    $couriers = ["jne", "pos", "tiki"];
    
    foreach ($couriers as $courier) {
        echo '<div class="box_jenis_kurir">';
        echo '<h4>' . strtoupper($courier) . '</h4>';
        
        // Ambil tarif dari API Raja Ongkir untuk kurir ini
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.rajaongkir.com/starter/cost",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => "origin=$kota_id_toko&destination=$kota_tujuan&weight=$berat_barang&courier=$courier",
            CURLOPT_HTTPHEADER => array(
                "content-type: application/x-www-form-urlencoded",
                "key: $rajaongkir_key"
            ),
        ));
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        
        if ($err) {
            echo "cURL Error #:" . $err;
        } else {
            $data_cost = json_decode($response, true);
            $costs = $data_cost['rajaongkir']['results'][0]['costs'];
            
            if (count($costs) > 0) {
                echo '<div class="isi_jenis_kurir">';
                
                foreach ($costs as $key => $cost) {
                    $service = $cost['service'];
                    $description = $cost['description'];
                    $etd = $cost['cost'][0]['etd'];
                    $price = $cost['cost'][0]['value'] * $jumlah_barang;
                    
                    echo '<div class="isi_service_kurir" onclick="PilihKurirGrup(\'' . $courier . '\', \'' . $key . '\', \'' . $service . '\', \'' . $etd . '\', \'' . $price . '\', \'' . $group_code . '\')">';
                    echo '<div class="box_service_kurir">';
                    echo '<h5>' . $service . '</h5>';
                    echo '<p>' . $description . '</p>';
                    echo '</div>';
                    echo '<div class="box_etd_kurir">';
                    echo '<h5>Rp ' . number_format($price, 0, ".", ".") . '</h5>';
                    echo '<p>Estimasi ' . $etd . ' hari</p>';
                    echo '</div>';
                    echo '</div>';
                }
                
                echo '</div>';
            } else {
                echo '<div class="isi_jenis_kurir">';
                echo '<div class="isi_service_kurir">';
                echo '<div class="box_service_kurir">';
                echo '<h5>Tidak tersedia</h5>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
            }
        }
        
        echo '</div>';
    }
    
    // JavaScript untuk menangani pilihan kurir
    echo '
    <script>
        function PilihKurirGrup(kurir, id_kurir, layanan_kurir, etd, harga_ongkir, group_code) {
            var data_kurir = new FormData();
            data_kurir.append("kurir", kurir);
            data_kurir.append("id_kurir", id_kurir);
            data_kurir.append("layanan_kurir", layanan_kurir);
            data_kurir.append("etd", etd);
            data_kurir.append("harga_ongkir", harga_ongkir);
            data_kurir.append("group_code", group_code);
            
            var xhttp = new XMLHttpRequest();
            xhttp.onreadystatechange = function() {
                if (this.readyState == 1) {
                    document.getElementById("res_ubah_ongkir").innerHTML = \'<center><img src="../../assets/icons/loading-o.svg" style="width: 40px;"></center>\';
                }
                if (this.readyState == 4 && this.status == 200) {
                    document.getElementById("res").innerHTML = this.responseText;
                    var getscriptres = document.getElementsByTagName("script");
                    for (var i = 0; i < getscriptres.length - 0; i++) {
                        if (getscriptres[i + 0].text != null) eval(getscriptres[i + 0].text);
                    }
                }
            };
            xhttp.open("POST", "../../system/checkout/simpan_pilih_kurir_group.php", true);
            xhttp.send(data_kurir);
        }
    </script>
    ';
} else {
    echo "Parameter tidak lengkap";
}