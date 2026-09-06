<?php
require 'app/config/database.php';
$db = Database::getInstance();
$db->forceMigrate();
echo "Migration done (flag reset).";
