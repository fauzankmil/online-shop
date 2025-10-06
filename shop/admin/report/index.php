<?php
include '../../config.php';

$page_admin = 'report'; // Set active menu

// Cek login admin
if (isset($_COOKIE['login_admin'])) {
    if ($akun_adm == 'false') {
        header("location: " . $url . "system/admin/logout");
    }
} else {
    header("location: " . $url . "admin/login/");
}

// Filter tanggal (default: bulan ini)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Ambil data report
$total_query = $server->query("SELECT 
    COUNT(*) as total_orders,
    SUM((harga_i - (harga_i * diskon_i / 100)) * jumlah + harga_ongkir) as total_revenue
    FROM `invoice` 
    WHERE tipe_progress IN ('Dikemas', 'Dikirim', 'Selesai')
    AND waktu_transaksi BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'");
$total_data = mysqli_fetch_assoc($total_query);

// Produk Terjual
$product_query = $server->query("SELECT SUM(jumlah) as total_products
    FROM `invoice` 
    WHERE tipe_progress IN ('Dikemas', 'Dikirim', 'Selesai')
    AND waktu_transaksi BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'");
$product_data = mysqli_fetch_assoc($product_query);
?>
<!DOCTYPE html>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Report</title>
    <link rel="icon" href="../../assets/icons/<?php echo $logo; ?>" type="image/svg">
    <link rel="stylesheet" href="../../assets/css/admin/category/index.css">
    <link rel="stylesheet" href="./report.css">
    
</head>

<body>
    

    <div class="admin">
        <?php include '../partials/menu.php'; ?>
        <div class="content_admin">
            <h1 class="title_content_admin">Laporan Penjualan</h1>
            <div class="isi_content_admin">
                <!-- CONTENT -->
                
                <!-- Filter Form -->
                <div class="filter-section">
                    <form method="GET" action="" class="filter-form">
                        <div class="form-group">
                            <label>Tanggal Awal:</label>
                            <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="form-group">
                            <label>Tanggal Akhir:</label>
                            <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                        </div>
                        <button type="submit" class="filter-btn">Filter</button>
                    </form>
                    
                    <!-- Export Buttons -->
                    <div class="export-buttons">
    <a href="#" class="export-btn pdf-btn" onclick="printReport()">
        <i class="ri-file-pdf-line"></i> Export PDF
    </a>
  
</div>
                </div>
                
                <!-- Summary Cards -->
                <div class="report-summary">
                    <div class="summary-card">
                        <div class="card-icon revenue-icon">
                            <i class="ri-money-dollar-circle-line"></i>
                        </div>
                        <div class="card-info">
                            <h3>Total Pendapatan</h3>
                            <p>Rp <?php echo number_format($total_data['total_revenue'] ?? 0, 0, '.', '.'); ?></p>
                        </div>
                    </div>
                    
                    <div class="summary-card">
                        <div class="card-icon orders-icon">
                            <i class="ri-shopping-cart-2-line"></i>
                        </div>
                        <div class="card-info">
                            <h3>Total Pesanan</h3>
                            <p><?php echo number_format($total_data['total_orders'] ?? 0, 0, '.', '.'); ?> Pesanan</p>
                        </div>
                    </div>
                    
                    <div class="summary-card">
                        <div class="card-icon products-icon">
                            <i class="ri-box-3-line"></i>
                        </div>
                        <div class="card-info">
                            <h3>Produk Terjual</h3>
                            <p><?php echo number_format($product_data['total_products'] ?? 0, 0, '.', '.'); ?> Produk</p>
                        </div>
                    </div>
                </div>
                
                <!-- Report Table -->
                <div class="report-table">
                    <h2>Detail Transaksi</h2>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Tanggal</th>
                                    <th>Invoice ID</th>
                                    <th>Produk</th>
                                    <th>Pembeli</th>
                                    <th>Jumlah</th>
                                    <th>Harga</th>
                                    <th>Ongkir</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $order_query = $server->query("SELECT i.*, ikl.judul, a.nama_lengkap
                                    FROM `invoice` i
                                    JOIN `iklan` ikl ON i.id_iklan = ikl.id
                                    JOIN `akun` a ON i.id_user = a.id
                                    WHERE i.tipe_progress IN ('Dikemas', 'Dikirim', 'Selesai')
                                    AND i.waktu_transaksi BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
                                    ORDER BY i.waktu_transaksi DESC");
                                
                                $no = 1;
                                $grand_total = 0;
                                
                                while ($row = mysqli_fetch_assoc($order_query)) {
                                    $harga_diskon = ($row['harga_i'] - ($row['harga_i'] * $row['diskon_i'] / 100)) * $row['jumlah'];
                                    $total = $harga_diskon + $row['harga_ongkir'];
                                    $grand_total += $total;
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['waktu_transaksi'])); ?></td>
                                    <td>#<?php echo $row['idinvoice']; ?></td>
                                    <td><?php echo $row['judul']; ?></td>
                                    <td><?php echo $row['nama_lengkap']; ?></td>
                                    <td><?php echo $row['jumlah']; ?></td>
                                    <td>Rp <?php echo number_format($harga_diskon, 0, '.', '.'); ?></td>
                                    <td>Rp <?php echo number_format($row['harga_ongkir'], 0, '.', '.'); ?></td>
                                    <td>Rp <?php echo number_format($total, 0, '.', '.'); ?></td>
                                    <td><span class="status-<?php echo strtolower($row['tipe_progress']); ?>"><?php echo $row['tipe_progress']; ?></span></td>
                                </tr>
                                <?php
                                }
                                
                                if (mysqli_num_rows($order_query) == 0) {
                                    echo '<tr><td colspan="10" class="no-data">Tidak ada data transaksi</td></tr>';
                                }
                                ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="8" class="text-right"><strong>Grand Total:</strong></td>
                                    <td colspan="2"><strong>Rp <?php echo number_format($grand_total, 0, '.', '.'); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

    </div>
    <div id="res"></div>

    <!-- JS -->
    <script src="../../assets/js/admin/report/index.js"></script>
    <!-- JS -->
     <script>
function printReport() {
    // Buat iframe untuk print
    let iframe = document.createElement('iframe');
    iframe.style.display = 'none';
    document.body.appendChild(iframe);
    
    // Isi iframe dengan konten untuk print
    let html = `
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan Penjualan</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 20px;
                color: #333;
            }
            h1, h2, h3 {
                margin-top: 0;
            }
            h1 {
                text-align: center;
                color: #333;
                margin-bottom: 5px;
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
            }
            .header p {
                font-size: 14px;
                color: #666;
                margin-top: 0;
            }
            .summary {
                display: flex;
                justify-content: space-between;
                margin-bottom: 30px;
                flex-wrap: wrap;
            }
            .summary-box {
                border: 1px solid #ddd;
                padding: 15px;
                border-radius: 5px;
                background-color: #f9f9f9;
                width: 30%;
                box-sizing: border-box;
                text-align: center;
            }
            .summary-box h3 {
                margin: 0 0 10px 0;
                font-size: 16px;
                color: #666;
            }
            .summary-box p {
                margin: 0;
                font-size: 20px;
                font-weight: bold;
                color: #333;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
            }
            th, td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: left;
                font-size: 14px;
            }
            th {
                background-color: #f2f2f2;
                font-weight: bold;
            }
            tr:nth-child(even) {
                background-color: #f9f9f9;
            }
            .total-row td {
                font-weight: bold;
                background-color: #f5f5f5;
            }
            .text-right {
                text-align: right;
            }
            .footer {
                text-align: right;
                font-size: 12px;
                color: #666;
                margin-top: 20px;
            }
            @media print {
                body {
                    print-color-adjust: exact;
                    -webkit-print-color-adjust: exact;
                }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Laporan Penjualan</h1>
            <p>Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
        </div>
        
        <div class="summary">
            <div class="summary-box">
                <h3>Total Pendapatan</h3>
                <p>Rp <?php echo number_format($total_data['total_revenue'] ?? 0, 0, '.', '.'); ?></p>
            </div>
            <div class="summary-box">
                <h3>Total Pesanan</h3>
                <p><?php echo number_format($total_data['total_orders'] ?? 0, 0, '.', '.'); ?> Pesanan</p>
            </div>
            <div class="summary-box">
                <h3>Produk Terjual</h3>
                <p><?php echo number_format($product_data['total_products'] ?? 0, 0, '.', '.'); ?> Produk</p>
            </div>
        </div>
        
        <h2>Detail Transaksi</h2>
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Invoice ID</th>
                    <th>Produk</th>
                    <th>Pembeli</th>
                    <th>Jml</th>
                    <th>Harga</th>
                    <th>Ongkir</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <!-- Clone table rows from the main page -->
                ${document.querySelector('.report-table table tbody').innerHTML}
                <tr class="total-row">
                    <td colspan="8" class="text-right">Grand Total:</td>
                    <td colspan="2">Rp <?php echo number_format($grand_total, 0, '.', '.'); ?></td>
                </tr>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
    </body>
    </html>`;
    
    // Tambahkan konten ke iframe
    iframe.contentWindow.document.open();
    iframe.contentWindow.document.write(html);
    iframe.contentWindow.document.close();
    
    // Setelah konten dimuat, print dan hapus iframe
    iframe.onload = function() {
        iframe.contentWindow.print();
        setTimeout(function() {
            document.body.removeChild(iframe);
        }, 1000);
    };
}
</script>
</body>

</html>