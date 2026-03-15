<?php
$host   = getenv('DB_HOST') ?: 'db';
$dbuser = getenv('DB_USER') ?: 'root';
$dbpass = getenv('DB_PASS') ?: 'root';
$dbname = getenv('DB_NAME') ?: 'new_leave_online';

$conn = new mysqli($host, $dbuser, $dbpass, $dbname);
$conn->set_charset('utf8mb4');

if ($conn->connect_error) {
    die('เชื่อมต่อฐานข้อมูลล้มเหลว: ' . $conn->connect_error);
}
