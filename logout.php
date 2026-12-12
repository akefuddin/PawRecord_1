<?php
require 'includes/db.php';
$was_admin = is_admin();
session_destroy();
go($was_admin ? 'admin/login.php' : 'index.php');
