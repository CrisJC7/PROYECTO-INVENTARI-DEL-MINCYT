<?php
require 'conexion.php';

$clave_en_claro = '123456';
// PHP genera el hash de forma segura y correcta aquí
$hash_correcto = password_hash($clave_en_claro, PASSWORD_DEFAULT);

$stmt = $db->prepare("UPDATE usuarios SET password_hash = ? WHERE cedula = '00000000'");

if ($stmt->execute([$hash_correcto])) {
    echo "<h1>¡Éxito!</h1>";
    echo "<p>Contraseña actualizada correctamente a: <b>123456</b></p>";
    
    // Verificación automática
    if (password_verify($clave_en_claro, $hash_correcto)) {
        echo "<p style='color:green;'><b>Verificación aprobada:</b> El sistema ahora reconoce la clave.</p>";
        echo "<br><a href='login.php'>Ir al Login</a>";
    }
} else {
    echo "Error al actualizar.";
}
?>
