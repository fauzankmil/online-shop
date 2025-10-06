<?php
include '../config.php';
$page = 'KERANJANG';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=yes" />
    <title>Keranjang Belanja</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="icon" href="../assets/icons/<?php echo $logo; ?>" type="image/svg">
    <link rel="stylesheet" href="../assets/css/cart/index.css">
    <style>
        /* CSS untuk tombol checkout all */
        .checkout-all-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .total-all-summary {
            display: flex;
            flex-direction: column;
        }
        
        .total-all-title {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .total-all-price {
            font-size: 20px;
            font-weight: bold;
            color: #ff6600;
        }
        
        .checkout-all-btn {
            background-color: #ff6600;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px 20px;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s;
        }
        
        .checkout-all-btn:hover {
            background-color: #e45c00;
        }
        
        .loading-checkout-all {
            display: none;
            background-color: #ff6600;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px 20px;
            font-weight: bold;
        }
        
        .loading-checkout-all img {
            width: 24px;
            height: 24px;
        }
    </style>
</head>

<body>
    <!-- HEADER -->
    <?php include '../partials/header.php'; ?>
    <!-- HEADER -->

    <!-- CONTENT -->
    <div class="width">
        <?php
        if (isset($_COOKIE['login'])) {
            $select_cart = $server->query("SELECT * FROM `kategori`, `keranjang`, `iklan` WHERE keranjang.id_user='$iduser' AND keranjang.id_iklan=iklan.id AND iklan.id_kategori=kategori.id ORDER BY `keranjang`.`id` DESC");
            $cek_cart = mysqli_num_rows($select_cart);
            
            // Untuk checkout all, kita perlu menghitung total harga semua produk
            $total_harga_all = 0;
            $cart_ids = [];
            $cart_data_all = [];
            
            while ($data = mysqli_fetch_assoc($select_cart)) {
                $cart_data_all[] = $data;
            }
            
            // Reset pointer hasil query
            mysqli_data_seek($select_cart, 0);
        ?>
            <div class="header_cart" id="header_cart">
                <p>Total Keranjang Belanja <span><?php echo $cek_cart; ?></span></p>
            </div>
            
            <?php if ($cek_cart > 0) { 
                // Hitung total harga semua produk
                foreach ($cart_data_all as $data) {
                    $hitung_diskon = ($data['diskon_k'] / 100) * $data['harga_k'];
                    $harga_diskon = ($data['harga_k'] - $hitung_diskon) * $data['jumlah'];
                    $total_harga_all += $harga_diskon;
                    $cart_ids[] = $data['id'];
                }
            ?>
                <!-- Tombol Checkout All -->
                <div class="checkout-all-container">
                    <div class="total-all-summary">
                        <span class="total-all-title">Total Semua Produk:</span>
                        <span class="total-all-price">Rp <?php echo number_format($total_harga_all, 0, ".", "."); ?></span>
                    </div>
                    <div class="checkout-all-btn" id="checkout-all-btn" onclick="checkoutAll()">
                        Checkout Semua
                    </div>
                    <div class="loading-checkout-all" id="loading-checkout-all">
                        <img src="../assets/icons/loading-w.svg" alt="Loading">
                    </div>
                </div>
            <?php } ?>
            
            <div class="box_isi_cart">
                <?php
                if ($cek_cart) {
                    while ($cart_data = mysqli_fetch_array($select_cart)) {
                        $hitung_diskon_fs = ($cart_data['diskon_k'] / 100) * $cart_data['harga_k'];
                        $harga_diskon_fs = ($cart_data['harga_k'] - $hitung_diskon_fs) * $cart_data['jumlah'];
                        $exp_gambar_cd = explode(',', $cart_data['gambar']);
                ?>
                        <div class="isi_cart" id="isi_cart<?php echo $cart_data['id']; ?>">
                            <div class="box_gambar_judul">
                                <img src="../assets/image/product/<?php echo $exp_gambar_cd[0]; ?>" alt="">
                                <div class="box_judul_ic">
                                    <h1><?php echo $cart_data['judul']; ?></h1>
                                    <p>Kategori <span><?php echo $cart_data['nama']; ?></span></p>
                                    <p>Total Produk <span><?php echo $cart_data['jumlah']; ?></span></p>
                                </div>
                            </div>
                            <div class="box_detail_isi_cart">
                                <div class="box_total_harga">
                                    <p>Total Harga</p>
                                    <h1><span>Rp</span> <?php echo number_format($harga_diskon_fs, 0, ".", "."); ?></h1>
                                </div>
                                <div class="bayar" id="button_checkout<?php echo $cart_data['id']; ?>" onclick="checkout('<?php echo $cart_data['id']; ?>')">Checkout</div>
                                <div class="bayar loading_checkout" id="loading_checkout<?php echo $cart_data['id']; ?>"><img src="../assets/icons/loading-w.svg" alt=""></div>
                                <div class="box_remove_cart" onclick="removecart(<?php echo $cart_data['id']; ?>)">
                                    <i class="ri-delete-bin-line" id="icon_remove_cart<?php echo $cart_data['id']; ?>"></i>
                                    <img src="../assets/icons/loading-o.svg" id="loading_remove_cart<?php echo $cart_data['id']; ?>">
                                </div>
                            </div>
                        </div>
                    <?php
                    }
                    
                    // Menyimpan data cart ids sebagai JSON untuk digunakan oleh javascript
                    $cart_ids_json = json_encode($cart_ids);
                    ?>
                    <script>
                        var cartIds = <?php echo $cart_ids_json; ?>;
                    </script>
                <?php
                } else {
                    ?>
                    <div class="box_cart_0">
                        <img src="../assets/icons/shopping-cart.svg" class="cart_0">
                        <p class="p_cart_0">Belum Ada Produk Di Keranjang</p>
                    </div>
                <?php
                }
                ?>
            </div>
        <?php
        } else {
            include '../partials/belum-login.php';
        }
        ?>
    </div>
    <div id="res"></div>
    <!-- CONTENT -->

    <!-- BOTTOM NAVIGATION -->
    <?php include '../partials/bottom-navigation.php'; ?>
    <!-- BOTTOM NAVIGATION -->

    <!-- FOOTER -->
    <?php include '../partials/footer.php'; ?>
    <!-- FOOTER -->

    <!-- JS -->
    <script src="../assets/js/cart/index.js"></script>
    <!-- JS -->
</body>

</html>