<?php
require 'conexion.php';
$datos = $db->query("SELECT * FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($datos);
echo "</pre>";
?>
