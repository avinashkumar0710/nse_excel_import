<?php
require 'vendor/autoload.php';
include 'config.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if (!isset($_FILES['excelFile']) || $_FILES['excelFile']['error'] !== UPLOAD_ERR_OK) {
    die("<p style='color:red'>❌ File upload failed.</p>");
}

$spreadsheet = IOFactory::load($_FILES['excelFile']['tmp_name']);
$sheet = $spreadsheet->getActiveSheet();
$data = $sheet->toArray();

$stmt = $conn->prepare("INSERT INTO nss (
    trade_date, mkt, series, symbol, security,
    prev_close_price, open_price, high_price, low_price, close_price,
    average_price, net_trdval, net_trdqty, trades, delivery_qty,
    high_52_week, low_52_week
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$successCount = 0;
$failCount = 0;
$failedRows = [];

$conn->begin_transaction();

for ($i = 1; $i < count($data); $i++) {
    $row = $data[$i];

    // Simple validation
    if (empty($row[0]) || !strtotime($row[0]) || !is_numeric($row[5])) {
        $failCount++;
        $failedRows[] = $row;
        continue;
    }

    // Assign values to avoid reference error
    $date     = date('Y-m-d', strtotime($row[0]));
$mkt      = $row[1] ?? 'N';
$series   = $row[2] ?? '';
$symbol   = $row[3] ?? '';
$security = $row[4] ?? '';

$prev     = (float)($row[5] ?? 0);
$open     = (float)($row[6] ?? 0);
$high     = (float)($row[7] ?? 0);
$low      = (float)($row[8] ?? 0);
$close    = (float)($row[9] ?? 0);
$avg      = (float)($row[10] ?? 0);
$val      = (float)($row[11] ?? 0);
$qty      = (int)($row[12] ?? 0);
$trades   = (int)($row[13] ?? 0);
$delivery = (int)($row[14] ?? 0);
$hi52     = (float)($row[15] ?? 0);
$lo52     = (float)($row[16] ?? 0);
    

    try {
      $stmt->bind_param(
    "ssssssssddddiiiii",
    $date, $mkt, $series, $symbol, $security,
    $prev, $open, $high, $low, $close,
    $avg, $val, $qty, $trades, $delivery,
    $hi52, $lo52
);



        if ($stmt->execute()) {
            $successCount++;
        } else {
            $failCount++;
            $failedRows[] = $row;
        }
    } catch (Exception $e) {
        $failCount++;
        $failedRows[] = $row;
        error_log("Row import error: " . $e->getMessage());
    }
}

$conn->commit();
$stmt->close();
$conn->close();

// echo "<h3 style='color:green'>✅ Import Summary</h3>";
// echo "<p>✔️ Imported: <strong>{$successCount}</strong> rows</p>";
// echo "<p>❌ Failed: <strong>{$failCount}</strong> rows</p>";

if ($failCount > 0) {
    $logFile = fopen('failed_rows_log.csv', 'w');
    foreach ($failedRows as $failedRow) {
        fputcsv($logFile, $failedRow);
    }
    fclose($logFile);
    echo "<p>📂 Logged failed rows to <code>failed_rows_log.csv</code></p>";
}

echo "<p style='color:blue'>📦 Import process completed.</p>";
?>
