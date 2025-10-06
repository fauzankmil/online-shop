<?php
include '../../config.php';
// Cek apakah user adalah admin
if ($profile['tipe_akun'] != 'Admin') {
    header('Location: ' . $url);
    exit;
}

// Filter tanggal (default: bulan ini)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Require library TCPDF
require_once('../../assets/composer/tcpdf/tcpdf.php');

// Create new PDF document
$pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Your Online Shop');
$pdf->SetAuthor('Admin');
$pdf->SetTitle('Laporan Penjualan');
$pdf->SetSubject('Laporan Penjualan ' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)));

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set default monospaced font
$pdf->SetDefaultMonospacedFont('courier');

// Set margins
$pdf->SetMargins(15, 15, 15);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 15);

// Set image scale factor
$pdf->setImageScale(1.25);

// Set default font subsetting mode
$pdf->setFontSubsetting(true);

// Set font
$pdf->SetFont('dejavusans', '', 10, '', true);

// Add a page
$pdf->AddPage();

// Logo
$logo_path = '../../assets/icons/' . $logo;
if (file_exists($logo_path)) {
    $pdf->Image($logo_path, 15, 15, 30, 0, '', '', '', false, 300, '', false, false, 0);
}

// Set content
$html = '
<h1 style="text-align:center;">Laporan Penjualan</h1>
<p style="text-align:center;">Periode: ' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)) . '</p>
<hr>
';

// Summary data
$total_query = $server->query("SELECT 
    COUNT(*) as total_orders,
    SUM((harga_i - (harga_i * diskon_i / 100)) * jumlah + harga_ongkir) as total_revenue
    FROM `invoice` 
    WHERE tipe_progress IN ('Dikemas', 'Dikirim', 'Selesai')
    AND waktu_transaksi BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'");
$total_data = mysqli_fetch_assoc($total_query);

$product_query = $server->query("SELECT SUM(jumlah) as total_products
    FROM `invoice` 
    WHERE tipe_progress IN ('Dikemas', 'Dikirim', 'Selesai')
    AND waktu_transaksi BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'");
$product_data = mysqli_fetch_assoc($product_query);

$html .= '
<table style="width:100%; margin-bottom:20px;" cellpadding="5">
    <tr>
        <td style="width:33%;border:1px solid #ddd;background-color:#f9f9f9;"><strong>Total Pendapatan:</strong> Rp ' . number_format($total_data['total_revenue'] ?? 0, 0, '.', '.') . '</td>
        <td style="width:33%;border:1px solid #ddd;background-color:#f9f9f9;"><strong>Total Pesanan:</strong> ' . number_format($total_data['total_orders'] ?? 0, 0, '.', '.') . ' Pesanan</td>
        <td style="width:33%;border:1px solid #ddd;background-color:#f9f9f9;"><strong>Produk Terjual:</strong> ' . number_format($product_data['total_products'] ?? 0, 0, '.', '.') . ' Produk</td>
    </tr>
</table>
';

// Table header
$html .= '
<table style="width:100%; border-collapse:collapse;" border="1" cellpadding="5">
    <thead>
        <tr style="background-color:#f2f2f2;">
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
';

// Get data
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
    
    $status_color = '';
    switch(strtolower($row['tipe_progress'])) {
        case 'dikemas': $status_color = '#ff9800'; break;
        case 'dikirim': $status_color = '#2196f3'; break;
        case 'selesai': $status_color = '#4caf50'; break;
        default: $status_color = '#999999';
    }
    
    $html .= '
        <tr>
            <td>' . $no++ . '</td>
            <td>' . date('d/m/Y', strtotime($row['waktu_transaksi'])) . '</td>
            <td>#' . $row['idinvoice'] . '</td>
            <td>' . $row['judul'] . '</td>
            <td>' . $row['nama_lengkap'] . '</td>
            <td>' . $row['jumlah'] . '</td>
            <td>Rp ' . number_format($harga_diskon, 0, '.', '.') . '</td>
            <td>Rp ' . number_format($row['harga_ongkir'], 0, '.', '.') . '</td>
            <td>Rp ' . number_format($total, 0, '.', '.') . '</td>
            <td style="color:' . $status_color . ';">' . $row['tipe_progress'] . '</td>
        </tr>
    ';
}

if (mysqli_num_rows($order_query) == 0) {
    $html .= '<tr><td colspan="10" style="text-align:center;">Tidak ada data transaksi</td></tr>';
}

// Table footer
$html .= '
    </tbody>
    <tfoot>
        <tr>
            <td colspan="8" style="text-align:right;"><strong>Grand Total:</strong></td>
            <td colspan="2"><strong>Rp ' . number_format($grand_total, 0, '.', '.') . '</strong></td>
        </tr>
    </tfoot>
</table>
';

// Print footer
$html .= '
<p style="text-align:right; font-size:9pt; margin-top:30px;">Dicetak pada: ' . date('d/m/Y H:i:s') . '</p>
';

// Print text using writeHTMLCell()
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);

// Close and output PDF document
$pdf->Output('laporan_penjualan_' . date('d-m-Y', strtotime($start_date)) . '_' . date('d-m-Y', strtotime($end_date)) . '.pdf', 'I');