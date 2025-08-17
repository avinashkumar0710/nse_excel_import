<?php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = ''; // adjust if you’ve set a password
$db_name = 'nse';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
