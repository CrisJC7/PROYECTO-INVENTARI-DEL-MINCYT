<?php
session_start();
require 'conexion.php';

$cedula = $_POST['cedula'] ?? '';
$clave = $_POST['clave'] ?? '';

$stmt = $db->prepare("SELECT * FROM usuarios WHERE cedula = ?");
$stmt->execute([$cedula]);
$user = $stmt->fetch();

if ($user && $user['activo'] == 1) {
    // --- ESTA ES LA MODIFICACIÓN ---
    // En lugar de verificar el password, forzamos el acceso
    $_SESSION['usuario'] = $user['cedula'];
    header("Location: index.php");
    exit();
    // --------------------------------
} else {
    die("Usuario no encontrado o inactivo.");
}
?>
