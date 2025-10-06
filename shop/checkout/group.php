<?php
include '../config.php';
include '../system/location/provinsi.php';
require_once '../assets/composer/midtrans-php-master/Midtrans.php';

// Ambil kode grup dari URL
$group_code = $_GET['group_code'];

// Dapatkan semua invoice yang berkaitan dengan grup ini
$invoices = $server->query("SELECT * FROM `invoice`, `iklan`, `kategori` 
                           WHERE invoice.group_invoice='$group_code' 
                           AND invoice.id_user='$iduser' 
                           AND invoice.id_iklan=iklan.id 
                           AND iklan.id_kategori=kategori.id");

// Hitung jumlah invoice
$jumlah_invoice = mysqli_num_rows($invoices);

if ($jumlah_invoice == 0) {
    header("Location: " . $url);
    exit;
}

// Inisialisasi variabel untuk total harga, total ongkir, dll
$total_harga_semua = 0;
$total_ongkir_semua = 0;
$total_biaya_semua = 0;
$alamat_pengiriman = '';
$provinsi_pengiriman = '';
$kota_pengiriman = '';
$any_paid = false;
$payment_status = 'Belum Bayar';

// Ambil informasi alamat dan status pembayaran dari invoice pertama
$first_invoice = mysqli_fetch_assoc($invoices);
mysqli_data_seek($invoices, 0); // Reset pointer ke awal

if (!empty($first_invoice['kota'])) {
    $prov_exp_li = explode(',', $first_invoice['provinsi']);
    $kota_exp_li = explode(',', $first_invoice['kota']);
    $alamat_pengiriman = $first_invoice['alamat_lengkap'];
    $provinsi_pengiriman = $prov_exp_li[1];
    $kota_pengiriman = $kota_exp_li[1];
}

// Cek status pembayaran grup
while ($check_invoice = mysqli_fetch_assoc($invoices)) {
    if (!empty($check_invoice['bukti_transfer'])) {
        $any_paid = true;
        $payment_status = $check_invoice['tipe_progress'];
        $bukti_transfer = $check_invoice['bukti_transfer'];
        $bank_manual = $check_invoice['bank_manual'];
        break;
    }
}
mysqli_data_seek($invoices, 0); // Reset pointer ke awal

// MIDTRANS
// Set your Merchant Server Key
\Midtrans\Config::$serverKey = $midtrans_server_key;
// Set to Development/Sandbox Environment (default). Set to true for Production Environment (accept real transaction).
\Midtrans\Config::$isProduction = false;
// Set sanitization on (default)
\Midtrans\Config::$isSanitized = true;
// Set 3DS transaction for credit card to true
\Midtrans\Config::$is3ds = true;

$order_id_midtrans = $group_code . '-midtrans-' . time();

// NOMOR REKENING
$select_norek = $server->query("SELECT * FROM `nomor_rekening` WHERE `idnorek`='1' ");
$data_norek = mysqli_fetch_assoc($select_norek);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Grup</title>
    <link rel="icon" href="../../assets/icons/<?php echo $logo; ?>" type="image/svg">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
    <script type="text/javascript" src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="SB-Mid-client-rwRR5kz4E-kNnJs2"></script>
    <link rel="stylesheet" href="../../assets/css/checkout/detail.css">
    <style>
        /* Tambahan CSS untuk multiple product */
        .multiple-products-header {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .multiple-products-count {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        
        .multiple-products-total {
            font-size: 18px;
            font-weight: bold;
            color: #ff6600;
        }
        
        .detail_checkout {
            margin-bottom: 20px;
        }
        
        .box_detail_checkout {
            margin-bottom: 10px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        
        .box_detail_checkout:last-child {
            border-bottom: none;
        }
        
        .total_pesanan_all {
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .total_pesanan_all p {
            font-size: 16px;
            font-weight: 500;
            color: #333;
        }
        
        .total_pesanan_all h5 {
            font-size: 20px;
            font-weight: bold;
            color: #ff6600;
        }
        
        .payment-details {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 3px solid #28a745;
        }
        
        .payment-details h3 {
            margin-top: 0;
            color: #28a745;
            font-size: 18px;
        }
        
        .payment-details-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .payment-details-label {
            font-weight: bold;
            color: #666;
        }
        
        .payment-details img {
            max-width: 100%;
            margin-top: 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
    </style>
</head>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Atasi masalah popup tidak menutup setelah upload
    const originalXhr = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function() {
        const method = arguments[0];
        const url = arguments[1];
        
        if (method === 'POST' && url.includes('upload_bukti_transfer_group.php')) {
            this.addEventListener('load', function() {
                if (this.status === 200) {
                    try {
                        // Coba jalankan setiap script dari respon
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = this.responseText;
                        const scripts = tempDiv.getElementsByTagName('script');
                        
                        for (let i = 0; i < scripts.length; i++) {
                            if (scripts[i].textContent) {
                                eval(scripts[i].textContent);
                            }
                        }
                        
                        // Jika berhasil upload, sembunyikan modal
                        if (this.responseText.includes('Bukti transfer berhasil')) {
                            document.getElementById('back_transfer_manual').style.display = 'none';
                            // Reload halaman setelah upload berhasil
                            window.location.reload();
                        }
                    } catch (e) {
                        console.error('Error evaluating script:', e);
                    }
                }
            });
        }
        
        return originalXhr.apply(this, arguments);
    };
});
</script>

<body id="body">
    <!-- SETTING LOKASI -->
    <div class="setting_lokasi" id="setting_lokasi" style="display: <?php echo (empty($kota_pengiriman) && !$any_paid) ? 'flex' : 'none'; ?>">
        <div class="isi_setting_lokasi">
            <h1>Tentukan Alamat Pengiriman</h1>
            <div class="form_provinsi_kota">
                <div class="isi_form_provinsi_kota">
                    <select class="select" id="provinsi" onchange="changeProvinsi()">
                        <option value="" selected disabled hidden>Pilih Provinsi</option>
                        <?php
                        foreach ($provinsi_isi_data as $key_provinsi_isi_data => $value_provinsi_isi_data) {
                        ?>
                            <option value="<?php echo $value_provinsi_isi_data['province_id']; ?>"><?php echo $value_provinsi_isi_data['province']; ?></option>
                        <?php
                        }
                        ?>
                    </select>
                </div>
                <div class="isi_form_provinsi_kota">
                    <select class="select" id="kota">
                        <option value="" selected disabled hidden>Pilih Kota</option>
                    </select>
                </div>
            </div>
            <textarea class="textarea alamat_lengkap" id="alamat_lengkap" rows="3" placeholder="Alamat Lengkap"></textarea>
            <div class="button simpan_lokasi" id="simpan_lokasi" onclick="SimpanLlokasiGrup('<?php echo $group_code; ?>')">
                <p>Simpan</p>
            </div>
            <div class="button simpan_lokasi" id="loading_lokasi">
                <img src="../../assets/icons/loading-w.svg">
            </div>
            <div class="button batal_lokasi" id="batal_lokasi" onclick="BatalLlokasi()" style="display: <?php echo empty($kota_pengiriman) ? 'none' : 'block'; ?>">
                <p>Batalkan</p>
            </div>
        </div>
    </div>
    <!-- SETTING LOKASI -->

    <!-- UBAH ONGKIR -->
    <div class="ubah_ongkir" id="ubah_ongkir">
        <div class="ubah_ongkir_isi">
            <div class="close_ubah_ongkir" onclick="CloseUbahOngkir()">
                <i class="ri-close-line"></i>
            </div>
            <h1>Opsi Pengiriman</h1>
            <center><img src="../../assets/icons/loading-o.svg" class="loading_ubah_ongkir" id="loading_ubah_ongkir"></center>
            <div class="res_ubah_ongkir" id="res_ubah_ongkir"></div>
        </div>
    </div>
    <!-- UBAH ONGKIR -->

    <!-- TRANSFER MANUAL -->
    <div class="back_transfer_manual" id="back_transfer_manual">
        <div class="transfer_manual">
            <h1>Selesaikan Pembayaran</h1>
            <div class="box_transfer_manual">
                <div class="isi_box_transfer_manual">
                    <h5>BANK <?php echo $data_norek['nama_bank']; ?></h5>
                    <h6>a.n <?php echo $data_norek['an']; ?></h6>
                </div>
                <div class="isi_box_transfer_manual">
                    <h4>Nomor Rekening</h4>
                    <h2><?php echo $data_norek['norek']; ?></h2>
                </div>
                <div class="isi_box_transfer_manual">
                    <h4>Harga Yang Dibayarkan</h4>
                    <h2>Rp <span id="total-harga-transfer">0</span></h2>
                </div>
                <div class="isi_box_transfer_manual">
                    <h4 class="p_input">Upload Bukti Transfer</h4>
                    <input type="file" class="input" id="inp_bukti_transfer" accept="image/*" onchange="change_image()">
                    <p class="alert_file_npng_bt" id="alert_file_npng_bt">Pastikan file berformat jpg/png</p>
                </div>
                <p></p>
                <div class="isi_box_transfer_manual">
                    <div class="button" id="ubt" onclick="upload_bukti_transfer_manual_grup('<?php echo $group_code; ?>', '<?php echo $data_norek['nama_bank']; ?>')">
                        <p>Upload Bukti Transfer</p>
                    </div>
                    <div class="button" id="loading_ubt">
                        <img src="../../assets/icons/loading-w.svg" alt="">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- TRANSFER MANUAL -->

    <!-- HEADER -->
    <?php include '../partials/header.php'; ?>
    <!-- HEADER -->

    <!-- CONTENT -->
    <div class="width">
        <div class="checkout">
            <div class="alamat">
                <div class="box_alamat">
                    <h1><i class="ri-map-pin-2-line"></i> Alamat Pengiriman</h1>
                    <?php if (!$any_paid) { ?>
                    <h5 id="ubah_alamat" onclick="ubahAlamat()">UBAH</h5>
                    <?php } ?>
                </div>
                <?php if (!empty($kota_pengiriman)) { ?>
                    <p><?php echo $alamat_pengiriman; ?>, <?php echo $kota_pengiriman; ?>, <?php echo $provinsi_pengiriman; ?>, Indonesia</p>
                <?php } else { ?>
                    <p>Alamat pengiriman belum ditentukan</p>
                <?php } ?>
            </div>
            
            <!-- Header untuk multiple products -->
            <div class="multiple-products-header">
                <div class="multiple-products-count">
                    <?php echo $jumlah_invoice; ?> Produk Dipesan
                </div>
                <?php if ($any_paid) { ?>
                <div class="multiple-products-status">Status: <?php echo $payment_status; ?></div>
                <?php } ?>
            </div>
            
            
            
            <div class="detail_checkout">
                <h1>Produk Dipesan</h1>
                
                <?php 
                // Loop through all products
                while ($invoice_data = mysqli_fetch_array($invoices)) {
                    $hitung_diskon_fs = ($invoice_data['diskon_i'] / 100) * $invoice_data['harga_i'];
                    $harga_diskon_fs = ($invoice_data['harga_i'] - $hitung_diskon_fs) * $invoice_data['jumlah'];
                    $harga_satuan = $harga_diskon_fs / $invoice_data['jumlah'];
                    $exp_gambar_id = explode(',', $invoice_data['gambar']);
                    
                    // Calculate shipping cost
                    if (!empty($invoice_data['kota'])) {
                        $harga_ongkir = $invoice_data['harga_ongkir'];
                    } else {
                        $harga_ongkir = 0;
                    }
                    
                    // Sum all prices
                    $total_harga_semua += $harga_diskon_fs;
                    $total_ongkir_semua += $harga_ongkir;
                ?>
                    <div class="box_detail_checkout">
                        <div class="rincian_checkout">
                            <img src="../../assets/image/product/<?php echo $exp_gambar_id[0]; ?>" alt="">
                            <div class="judul_rincian_checkout">
                                <h1><?php echo $invoice_data['judul']; ?></h1>
                                <p>Kategori <span><?php echo $invoice_data['nama']; ?></span></p>
                                <p>Total Produk <span><?php echo $invoice_data['jumlah']; ?></span></p>
                            </div>
                        </div>
                        <div class="box_harga_satuan_checkout">
                            <div class="harga_satuan_checkout">
                                <p>Harga Satuan</p>
                                <h5>Rp <?php echo number_format($harga_satuan, 0, ".", "."); ?></h5>
                            </div>
                            <div class="harga_satuan_checkout">
                                <h5><?php echo $invoice_data['jumlah']; ?></h5>
                            </div>
                            <div class="harga_satuan_checkout" id="subtotal_produk">
                                <p>Subtotal Produk</p>
                                <h5>Rp <?php echo number_format($harga_diskon_fs, 0, ".", "."); ?></h5>
                                <p>Jumlah</p>
                            </div>
                        </div>
                        
                        <?php if (!empty($invoice_data['kota'])) { ?>
                            <div class="opsi_pengiriman">
                                <div class="isi_opsi_pengiriman_1">
                                    <h5>Opsi Pengiriman:</h5>
                                </div>
                                <div class="box_isi_opsi_pengiriman">
                                    <?php if (!$any_paid) { ?>
                                    <div class="isi_opsi_pengiriman">
                                        <h4 id="ubah_onkirrrr" onclick="UbahOngkir('<?php echo $kota_exp_li[0]; ?>')">UBAH</h4>
                                    </div>
                                    <?php } ?>
                                    <div class="isi_opsi_pengiriman isi_opsi_pengiriman_nk">
                                        <h5><?php echo strtoupper($invoice_data['kurir']); ?> <?php echo $invoice_data['layanan_kurir']; ?></h5>
                                        <p>Perkiraan sampai <?php echo $invoice_data['etd']; ?> hari</p>
                                    </div>
                                    <div class="isi_opsi_pengiriman isi_opsi_pengiriman_hg">
                                        <h5>Rp <?php echo number_format($harga_ongkir, 0, ".", "."); ?></h5>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php
                }
                
                // Calculate total
                $total_biaya_semua = $total_harga_semua + $total_ongkir_semua;
                
                // Prepare Midtrans params
                $params = array(
                    'transaction_details' => array(
                        'order_id' => $order_id_midtrans,
                        'gross_amount' => $total_biaya_semua,
                    ),
                    'customer_details' => array(
                        'first_name' => $profile['nama_lengkap'],
                        'email' => $profile['email'],
                    ),
                );
                $snapToken = \Midtrans\Snap::getSnapToken($params);
                ?>
                
                <!-- Tampilkan total semua -->
                <div class="total_pesanan_all">
                    <p>Total Pesanan (<?php echo $jumlah_invoice; ?> produk):</p>
                    <?php if (!empty($kota_pengiriman)) { ?>
                        <h5><span>Rp</span> <?php echo number_format($total_biaya_semua, 0, ".", "."); ?></h5>
                    <?php } else { ?>
                        <h5><span>Rp</span> <?php echo number_format($total_harga_semua, 0, ".", "."); ?></h5>
                    <?php } ?>
                </div>
            </div>
            
            <div class="button_bayar">
                <?php if (!$any_paid && !empty($kota_pengiriman)) { ?>
                    <div class="box_bayar">
                        <?php
                        if ($nama_tipe_pembayaran == 'Midtrans') {
                        ?>
                            <div class="button" id="pay-button">
                                <p>Bayar Sekarang</p>
                            </div>
                        <?php
                        }
                        if ($nama_tipe_pembayaran == 'Manual') {
                        ?>
                            <div class="button" onclick="pembayaran_manual_show()">
                                <p>Bayar Sekarang</p>
                            </div>
                        <?php
                        }
                        ?>
                    </div>
                <?php } else if ($any_paid) { ?>
                    <h1 class="p_mokf_manual">Menunggu Konfirmasi</h1>
                <?php } ?>
            </div>
        </div>
    </div>
    
    <input type="hidden" id="group_code" value="<?php echo $group_code; ?>">
    <input type="hidden" id="total_biaya" value="<?php echo $total_biaya_semua; ?>">
    <div id="res"></div>

    <script type="text/javascript">
        // Update total harga transfer
        document.getElementById('total-harga-transfer').textContent = '<?php echo number_format($total_biaya_semua, 0, ".", "."); ?>';
        
        var payButton = document.getElementById('pay-button');
        // For example trigger on button clicked, or any time you need
        if (payButton) {
            payButton.addEventListener('click', function() {
                snap.pay('<?php echo $snapToken; ?>'); // Replace it with your transaction token
            });
        }
        
        // Function to handle group payment
        function pembayaran_manual_show() {
            document.getElementById('back_transfer_manual').style.display = 'flex';
        }
        
        // Function to change provinsi
        function changeProvinsi() {
            var provinsi = document.getElementById('provinsi');
            var id_provinsi_val = provinsi.value;
            
            if (id_provinsi_val != '') {
                document.getElementById('kota').innerHTML = '<option value="" selected disabled hidden>Loading...</option>';
                
                var data_kota = new FormData();
                data_kota.append('id_provinsi', id_provinsi_val);
                var xhttp = new XMLHttpRequest();
                xhttp.onreadystatechange = function() {
                    if (this.readyState == 4 && this.status == 200) {
                        document.getElementById('kota').innerHTML = this.responseText;
                    }
                };
                xhttp.open("POST", "../../system/location/kota.php", true);
                xhttp.send(data_kota);
            }
        }
        
        // Function to save location for group
        function SimpanLlokasiGrup(group_code) {
            var provinsi = document.getElementById('provinsi');
            var provinsi_text = provinsi.options[provinsi.selectedIndex].text;
            var kota = document.getElementById('kota');
            var kota_text = kota.options[kota.selectedIndex].text;
            var alamat_lengkap = document.getElementById('alamat_lengkap').value;

            if (provinsi.value == '' || kota.value == '' || alamat_lengkap == '') {
                alert('Lengkapi form terlebih dahulu');
            } else {
                document.getElementById('simpan_lokasi').style.display = 'none';
                document.getElementById('loading_lokasi').style.display = 'flex';

                var data_lokasi = new FormData();
                data_lokasi.append('id_provinsi', provinsi.value);
                data_lokasi.append('provinsi', provinsi_text);
                data_lokasi.append('id_kota', kota.value);
                data_lokasi.append('kota', kota_text);
                data_lokasi.append('alamat_lengkap', alamat_lengkap);
                data_lokasi.append('group_code', group_code);

                var xhttp = new XMLHttpRequest();
                xhttp.onreadystatechange = function() {
                    if (this.readyState == 4 && this.status == 200) {
                        document.getElementById('res').innerHTML = this.responseText;
                        document.getElementById('simpan_lokasi').style.display = 'flex';
                        document.getElementById('loading_lokasi').style.display = 'none';
                        
                        // Reload page after saving location
                        location.reload();
                    }
                };
                xhttp.open("POST", "../../system/checkout/save_location_group.php", true);
                xhttp.send(data_lokasi);
            }
        }
        
        function ubahAlamat() {
            document.getElementById('setting_lokasi').style.display = 'flex';
            document.getElementById('batal_lokasi').style.display = 'block';
        }
        
        function BatalLlokasi() {
            document.getElementById('setting_lokasi').style.display = 'none';
        }
        
        // Function to upload transfer proof for group
        function upload_bukti_transfer_manual_grup(group_code, bank) {
            var file_bukti = document.getElementById('inp_bukti_transfer');
            
            if (file_bukti.files.length == 0) {
                alert('Pilih gambar bukti transfer');
            } else {
                document.getElementById('ubt').style.display = 'none';
                document.getElementById('loading_ubt').style.display = 'flex';

                var data_bukti = new FormData();
                data_bukti.append('file_bukti', file_bukti.files[0]);
                data_bukti.append('group_code', group_code);
                data_bukti.append('bank', bank);

                var xhttp = new XMLHttpRequest();
                xhttp.onreadystatechange = function() {
                    if (this.readyState == 4 && this.status == 200) {
                        document.getElementById('res').innerHTML = this.responseText;
                        document.getElementById('ubt').style.display = 'flex';
                        document.getElementById('loading_ubt').style.display = 'none';
                    }
                };
                xhttp.open("POST", "../../system/checkout/upload_bukti_transfer_group.php", true);
                xhttp.send(data_bukti);
            }
        }
        
        // Fungsi untuk mengubah ongkir
        function UbahOngkir(kota_tujuan) {
            document.getElementById('ubah_ongkir').style.display = 'flex';
            document.getElementById('loading_ubah_ongkir').style.display = 'block';
            document.getElementById('res_ubah_ongkir').style.display = 'none';

            var data_ubah_ongkir = new FormData();
            data_ubah_ongkir.append('kota_tujuan', kota_tujuan);
            data_ubah_ongkir.append('berat_barang', '<?php echo array_sum(array_column(mysqli_fetch_all($invoices, MYSQLI_ASSOC), "berat")); ?>');
            data_ubah_ongkir.append('jumlah_barang', '<?php echo array_sum(array_column(mysqli_fetch_all($invoices, MYSQLI_ASSOC), "jumlah")); ?>');
            data_ubah_ongkir.append('group_code', '<?php echo $group_code; ?>');
            
            var xhttp = new XMLHttpRequest();
            xhttp.onreadystatechange = function() {
                if (this.readyState == 4 && this.status == 200) {
                    document.getElementById('res_ubah_ongkir').innerHTML = this.responseText;
                    document.getElementById('loading_ubah_ongkir').style.display = 'none';
                    document.getElementById('res_ubah_ongkir').style.display = 'block';
                }
            };
            xhttp.open("POST", "../../system/checkout/ubah_ongkir_group.php", true);
            xhttp.send(data_ubah_ongkir);
        }
        
        function CloseUbahOngkir() {
            document.getElementById('ubah_ongkir').style.display = 'none';
        }
    </script>
    <!-- CONTENT -->

    <!-- FOOTER -->
    <?php include '../partials/footer.php'; ?>
    <!-- FOOTER -->

    <!-- JS -->
    <script src="../../assets/js/checkout/detail.js"></script>
    <!-- JS -->
</body>

</html>