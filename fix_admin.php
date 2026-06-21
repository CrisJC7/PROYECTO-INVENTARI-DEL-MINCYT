<?php
require 'conexion.php';

// Reemplaza 00000000 por tu cédula real para darte rango Admin (Rol 1)
$cedula_admin = '32099602'; 

try {
    $stmt = $db->prepare("UPDATE usuarios SET id_rol = 1, activo = 1 WHERE cedula = ?");
    $stmt->execute([$cedula_admin]);
    echo "¡Acceso administrativo restaurado con éxito para la cédula: $cedula_admin!";
} catch (PDOException $e) {
    echo "Error al restaurar: " . $e->getMessage();
}
?>
