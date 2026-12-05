<?php
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}
// settings.php | owner: Vinh | database settings used by every connection (brief: do not set a password)
$host   = "localhost";
$user   = "root";
$pwd    = "";                 // XAMPP default: no password
$sql_db = "pedapigogy_db";
