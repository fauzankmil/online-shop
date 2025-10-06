<?php
include '../../config.php';

// Kita akan menampilkan invoice berdasarkan group_invoice, jika ada
// Ambil semua group invoice yang berbeda
$groups_query = $server->query("SELECT DISTINCT group_invoice FROM `invoice` WHERE id_user='$iduser' AND tipe_progress='Belum Bayar' AND group_invoice IS NOT NULL");

// Siapkan array untuk menyimpan group yang sudah ditampilkan
$displayed_groups = array();

// Select invoice tanpa grup dulu
$select_invoice = $server->query("SELECT * FROM `invoice`, `iklan`, `kategori` 
                                WHERE invoice.id_user='$iduser' 
                                AND invoice.tipe_progress='Belum Bayar' 
                                AND (invoice.group_invoice IS NULL OR invoice.group_invoice = '')
                                AND invoice.id_iklan=iklan.id 
                                AND iklan.id_kategori=kategori.id 
                                ORDER BY `invoice`.`idinvoice` DESC");

// Hitung total invoice (baik grup maupun individual)
$total_items = mysqli_num_rows($select_invoice) + mysqli_num_rows($groups_query);

if ($total_items == 0) {
?>
    <div class="box_res_order_0">
        <img src="../assets/icons/list.svg" alt="">
        <p>Belum ada pesanan</p>
    </div>
<?php
} else {
?>
    <div class="box_isi_res_order">
        <?php
        // Tampilkan grup invoice terlebih dahulu
        while ($group = mysqli_fetch_assoc($groups_query)) {
            $group_code = $group['group_invoice'];
            
            // Ambil semua invoice dalam grup ini
            $group_invoices = $server->query("SELECT * FROM `invoice`, `iklan`, `kategori` 
                                             WHERE invoice.id_user='$iduser' 
                                             AND invoice.tipe_progress='Belum Bayar' 
                                             AND invoice.group_invoice='$group_code' 
                                             AND invoice.id_iklan=iklan.id 
                                             AND iklan.id_kategori=kategori.id");
            
            // Hitung jumlah item dan total harga grup
            $total_items_in_group = mysqli_num_rows($group_invoices);
            $total_price_group = 0;
            $total_ongkir_group = 0;
            $first_invoice = null;
            
            // Loop pertama untuk menghitung total
            while ($invoice_item = mysqli_fetch_assoc($group_invoices)) {
                if (!$first_invoice) {
                    $first_invoice = $invoice_item; // Simpan data invoice pertama untuk thumbnail
                }
                
                $hitung_diskon = ($invoice_item['diskon_i'] / 100) * $invoice_item['harga_i'];
                $harga_diskon = ($invoice_item['harga_i'] - $hitung_diskon) * $invoice_item['jumlah'];
                $total_price_group += $harga_diskon;
                $total_ongkir_group += $invoice_item['harga_ongkir'];
                
                // Tambahkan ke array grup yang sudah ditampilkan
                $displayed_groups[] = $invoice_item['idinvoice'];
            }
            
            // Reset pointer hasil query
            mysqli_data_seek($group_invoices, 0);
            
            // Total biaya keseluruhan grup
            $total_price_with_shipping = $total_price_group + $total_ongkir_group;
            
            // Ambil gambar dari invoice pertama untuk thumbnail
            $exp_gambar_od = explode(',', $first_invoice['gambar']);
        ?>
            <div class="isi_cart group-cart">
                <div class="box_gambar_judul">
                    <img src="<?php echo $url; ?>assets/image/product/<?php echo $exp_gambar_od[0]; ?>" alt="">
                    <div class="box_judul_ic">
                        <h1>Grup Pesanan (<?php echo $total_items_in_group; ?> Produk)</h1>
                        <p>Pembelian Sekaligus</p>
                        <p>Total <span><?php echo $total_items_in_group; ?> Produk</span></p>
                    </div>
                </div>
                <div class="box_detail_isi_cart">
                    <div class="box_total_harga">
                        <p>Total Harga</p>
                        <h1><span>Rp</span> <?php echo number_format($total_price_with_shipping, 0, ".", "."); ?></h1>
                    </div>
                    <a href="<?php echo $url; ?>checkout/group/<?php echo $group_code; ?>">
                        <div class="bayar">Bayar</div>
                    </a>
                </div>
            </div>
        <?php
        }
        
        // Tampilkan invoice individual (yang tidak dalam grup)
        while ($invoice_data = mysqli_fetch_assoc($select_invoice)) {
            // Skip jika invoice ini sudah ditampilkan sebagai bagian dari grup
            if (in_array($invoice_data['idinvoice'], $displayed_groups)) {
                continue;
            }
            
            $hitung_diskon_fs = ($invoice_data['diskon_i'] / 100) * $invoice_data['harga_i'];
            $harga_diskon_fs = ($invoice_data['harga_i'] - $hitung_diskon_fs) * $invoice_data['jumlah'];
            $harga_semua_fs = $harga_diskon_fs + $invoice_data['harga_ongkir'];
            $exp_gambar_od = explode(',', $invoice_data['gambar']);
        ?>
            <div class="isi_cart" id="isi_cart<?php echo $invoice_data['id']; ?>">
                <div class="box_gambar_judul">
                    <img src="<?php echo $url; ?>assets/image/product/<?php echo $exp_gambar_od[0]; ?>" alt="">
                    <div class="box_judul_ic">
                        <h1><?php echo $invoice_data['judul']; ?></h1>
                        <p>Kategori <span><?php echo $invoice_data['nama']; ?></span></p>
                        <p>Total Produk <span><?php echo $invoice_data['jumlah']; ?></span></p>
                    </div>
                </div>
                <div class="box_detail_isi_cart">
                    <div class="box_total_harga">
                        <p>Total Harga</p>
                        <h1><span>Rp</span> <?php echo number_format($harga_semua_fs, 0, ".", "."); ?></h1>
                    </div>
                    <a href="<?php echo $url; ?>checkout/detail/<?php echo $invoice_data['idinvoice']; ?>">
                        <div class="bayar" id="button_checkout<?php echo $invoice_data['id']; ?>">Bayar</div>
                    </a>
                </div>
            </div>
        <?php
        }
        ?>
    </div>
<?php
}
?>

<style>
    .group-cart {
    border-left: 3px solid #ff6600;
    position: relative;
}

.group-cart::before {
    content: "Pembelian Grup";
    position: absolute;
    top: 5px;
    right: 5px;
    background-color: #ff6600;
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 4px;
    z-index: 5;
}
    .box_res_order_0 {
        width: 100%;
        background-color: var(--white);
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 170px 0;
    }

    .box_res_order_0 img {
        height: 80px;
    }

    .box_res_order_0 p {
        font-size: 15px;
        font-weight: 500;
        text-align: center;
        color: var(--semi-black);
        margin-top: 15px;
    }

    .box_isi_res_order {
        width: 100%;
        margin-top: 15px;
        display: grid;
        grid-template-columns: 1fr;
        grid-gap: 5px;
    }

    .isi_cart {
        width: 100%;
        padding: 15px 20px;
        background-color: var(--white);
        box-sizing: border-box;
        overflow: hidden;
        display: flex;
        align-items: center;
    }

    .box_gambar_judul {
        width: 450px;
        overflow: hidden;
        float: left;
    }

    .isi_cart img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 3px;
        float: left;
    }

    .box_judul_ic {
        width: calc(100% - 95px);
        float: right;
    }

    .box_judul_ic h1 {
        font-size: 15px;
        font-weight: 500;
        color: var(--black);
        margin-bottom: 8px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .box_judul_ic p {
        font-size: 13px;
        font-weight: 500;
        color: var(--grey);
        margin-top: 3px;
    }

    .box_judul_ic p span {
        color: var(--orange);
    }

    .box_detail_isi_cart {
        width: calc(100% - 450px);
        float: right;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: flex-end;
    }

    .box_total_harga {
        margin-left: 20px;
        text-align: right;
    }

    .box_total_harga p {
        font-size: 13px;
        font-weight: 500;
        color: var(--grey);
        margin-top: 3px;
    }

    .box_total_harga h1 {
        font-size: 18px;
        font-weight: 600;
        color: var(--orange);
        margin-top: 3px;
    }

    .box_total_harga h1 span {
        font-size: 14px;
    }

    .bayar {
        background-color: var(--orange);
        color: var(--white);
        border-radius: 3px;
        height: 45px;
        font-weight: 500;
        font-size: 16px;
        margin-left: 20px;
        width: 120px;
        display: flex;
        justify-content: center;
        align-items: center;
        cursor: pointer;
    }

    .bayar img {
        width: 20px;
        height: 20px;
    }

    .loading_checkout {
        display: none;
    }

    @media only screen and (max-width: 900px) {
        .isi_cart {
            display: block;
            padding: 15px;
        }

        .box_gambar_judul {
            width: 100%;
            /* background-color: red; */
        }

        .isi_cart img {
            width: 65px;
            height: 65px;
        }

        .box_judul_ic {
            width: calc(100% - 80px);
            float: right;
            /* background-color: blue; */
        }

        .box_judul_ic h1 {
            font-size: 13px;
        }

        .box_judul_ic p {
            font-size: 11.5px;
        }

        .box_detail_isi_cart {
            width: 100%;
            /* background-color: blue; */
            margin-top: 15px;
            padding-top: 13px;
            border-top: 1px solid var(--border-grey);
            justify-content: flex-start;
        }

        .box_total_harga {
            flex: 1;
            margin-left: 0;
            text-align: left;
            /* background-color: red; */
        }

        .box_total_harga p {
            font-size: 11px;
            font-weight: 500;
            color: var(--grey);
            margin-top: 0px;
        }

        .box_total_harga h1 {
            font-size: 14px;
            font-weight: 600;
            color: var(--orange);
            margin-top: 3px;
        }

        .box_total_harga h1 span {
            font-size: 12px;
        }

        .box_remove_cart {
            margin-left: 15px;
        }

        .bayar {
            width: 105px;
            height: 38px;
            font-size: 14px;
            font-weight: 600;
        }

        .bayar img {
            width: 15px;
            height: 15px;
        }
    }
</style>