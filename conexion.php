<?php
// Configuración de la ruta a la base de datos
// Ajusta la ruta si tus archivos PHP están en otra carpeta
$ruta_db = 'inventario.db'; 

try {
    $db = new PDO('sqlite:' . $ruta_db);
    // Blindaje de integridad referencial para SQLite
$db->exec('PRAGMA foreign_keys = ON;');
    // Habilitar errores para depuración rápida
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error fatal al conectar con la base de datos: " . $e->getMessage());
}
?>
