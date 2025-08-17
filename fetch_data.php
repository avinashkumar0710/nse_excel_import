<?php
include 'config.php';

// Get all parameters from request
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 1000;
$startDate = isset($_GET['startDate']) ? $conn->real_escape_string($_GET['startDate']) : null;
$endDate = isset($_GET['endDate']) ? $conn->real_escape_string($_GET['endDate']) : null;
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : null;

// Base SQL query
$sql = "SELECT 
    trade_date, mkt, series, symbol, security,
    prev_close_price, open_price, high_price, low_price, close_price,
    average_price, net_trdval, net_trdqty, trades, delivery_qty,
    high_52_week, low_52_week
FROM nss
WHERE 1=1";

// Add date range filter if provided
if ($startDate && $endDate) {
    $sql .= " AND trade_date BETWEEN '$startDate' AND '$endDate'";
} elseif ($startDate) {
    $sql .= " AND trade_date >= '$startDate'";
} elseif ($endDate) {
    $sql .= " AND trade_date <= '$endDate'";
}

// Add search filter if provided
if ($search) {
    $search = '%' . $search . '%';
    $sql .= " AND (symbol LIKE '$search' OR security LIKE '$search')";
}

// Add sorting and pagination
$sql .= " ORDER BY trade_date DESC LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['trade_date']}</td>";
        echo "<td>{$row['mkt']}</td>";
        echo "<td>{$row['series']}</td>";
        echo "<td>{$row['symbol']}</td>";
        echo "<td>{$row['security']}</td>";
        echo "<td>" . number_format($row['prev_close_price'], 2) . "</td>";
        echo "<td>" . number_format($row['open_price'], 2) . "</td>";
        echo "<td>" . number_format($row['high_price'], 2) . "</td>";
        echo "<td>" . number_format($row['low_price'], 2) . "</td>";
        echo "<td>" . number_format($row['close_price'], 2) . "</td>";
        echo "<td>" . number_format($row['average_price'], 2) . "</td>";
        echo "<td>" . number_format($row['net_trdval'], 2) . "</td>";
        echo "<td>" . number_format($row['net_trdqty']) . "</td>";
        echo "<td>" . number_format($row['trades']) . "</td>";
        echo "<td>" . number_format($row['delivery_qty']) . "</td>";
        echo "<td>" . number_format($row['high_52_week'], 2) . "</td>";
        echo "<td>" . number_format($row['low_52_week'], 2) . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='17'>⚠️ No records found for the selected filters.</td></tr>";
}

$conn->close();
?>