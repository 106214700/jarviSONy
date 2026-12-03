<?php
/*
 * settings.php | Bui The Vinh | Database connection settings for XAMPP (empty root password per brief)
 */

// Block direct browser access to this configuration file.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}

$host   = 'localhost';
$user   = 'root';
$pwd    = '';
$sql_db = 'pedapigogy_db';
