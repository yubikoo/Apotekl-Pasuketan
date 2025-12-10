<?php
require 'config.php';

// hanya hapus session khusus customer
unset($_SESSION['customer_id'], $_SESSION['customer_name']);

header("Location: index.php");
exit;
