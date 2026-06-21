<?php
/**
 * SGIT 2.0 - Importación Masiva de Inventario (Estructura Real)
 * Descripción: Importa datos desde un CSV adaptándose al esquema exacto de la tabla 'activos'.
 */
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// CAPA DE SEGURIDAD MEDIANTE ID DE ROL
// Permitimos solo a los IDs 1 (Admin) y 2 (Encargado)
$roles_permitidos = [1, 2]; 
if (!isset($_SESSION['id_rol']) || !in_array($_SESSION['id_rol'], $roles_permitidos)) {
    header("Location: index.php?error=autorizacion");
    exit();
}
require 'conexion.php';
date_default_timezone_set('America/Caracas');

$mensaje = "";
$tipo_alert = "info";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['archivo_csv'])) {
    $archivo = $_FILES['archivo_csv'];
    
    $ext = pathinfo($archivo['name'], PATHINFO_EXTENSION);
    if ($archivo['size'] == 0 || strtolower($ext) !== 'csv') {
        $mensaje = "Error: Por favor suba un archivo válido con extensión .csv";
        $tipo_alert = "danger";
    } else {
        if (($handle = fopen($archivo['tmp_name'], "r")) !== FALSE) {
            
            // Omitir la primera línea de encabezados
            fgetcsv($handle, 1000, ",");
            
            $fila_actual = 1;
            $estados_validos = ['En Almacén', 'Asignado', 'En Reparación', 'Desincorporado'];
            
            try {
                $db->beginTransaction();
                
                // CONSULTA ADAPTADA A TU ESQUEMA REAL
                $sql = "INSERT INTO activos (serial, nombre, estado, fecha_registro, categoria, descripcion) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($sql);
                
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $fila_actual++;
                    
                    if (empty(array_filter($data))) continue;
                    
                    // Mapeo según tu orden en el nuevo Excel de pruebas
                    $serial      = trim($data[0] ?? '');
                    $nombre      = trim($data[1] ?? '');
                    $estado      = trim($data[2] ?? '');
                    $categoria   = trim($data[3] ?? 'General');
                    $descripcion = trim($data[4] ?? '');
                    $fecha_reg   = date('Y-m-d H:i:s'); // Se genera automáticamente
                    
                    // Validaciones estrictas de consistencia
                    if (empty($serial) || empty($nombre) || empty($estado)) {
                        throw new Exception("Fila $fila_actual: El Serial, el Nombre y el Estado son estrictamente obligatorios.");
                    }
                    
                    if (!in_array($estado, $estados_validos)) {
                        throw new Exception("Fila $fila_actual: El estado '$estado' no es válido. Use los formatos del Dashboard.");
                    }
                    
                    // Ejecución en la base de datos
                    $stmt->execute([$serial, $nombre, $estado, $fecha_reg, $categoria, $descripcion]);
                }
                
                $db->commit();
                $mensaje = "¡Éxito! El inventario ha sido actualizado masivamente con los nuevos activos.";
                $tipo_alert = "success";
                
            } catch (Exception $e) {
                $db->rollBack();
                // Manejo amigable si el usuario intenta duplicar un Serial que ya existe
                if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
                    $mensaje = "Error en la importación. Se canceló todo el proceso porque uno de los Seriales ya se encuentra registrado en el sistema.";
                } else {
                    $mensaje = "Error en la importación. Proceso cancelado. " . $e->getMessage();
                }
                $tipo_alert = "danger";
            }
            
            fclose($handle);
        }
    }
}

include 'header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-primary text-white p-4 rounded-top-4">
                    <h4 class="mb-0 fw-bold"><i class="fa-solid fa-file-import me-2"></i> Importación Masiva de Inventario</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if (!empty($mensaje)): ?>
                        <div class="alert alert-<?php echo $tipo_alert; ?> alert-dismissible fade show" role="alert">
                            <?php echo $mensaje; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-warning border-0 bg-light-warning text-dark mb-4">
                        <h6 class="fw-bold"><i class="fa-solid fa-triangle-exclamation text-warning me-2"></i> Nueva Estructura del Archivo</h6>
                        <p class="small mb-2">Modifica tu plantilla de Excel para que las columnas sigan este orden exacto antes de exportar a **CSV**:</p>
                        <table class="table table-sm table-bordered bg-white mb-0 small font-monospace text-center">
                            <thead class="table-dark">
                                <tr>
                                    <th>Col 1</th>
                                    <th>Col 2</th>
                                    <th>Col 3</th>
                                    <th>Col 4</th>
                                    <th>Col 5</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Serial / Código</td>
                                    <td>Nombre Equipo</td>
                                    <td>Estado</td>
                                    <td>Categoría</td>
                                    <td>Descripción</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="small mt-2 mb-0 text-muted">* Estados permitidos: <span class="badge bg-secondary">En Almacén</span> <span class="badge bg-secondary">Asignado</span> <span class="badge bg-secondary text-dark">En Reparación</span> <span class="badge bg-secondary">Desincorporado</span></p>
                    </div>

                    <form action="importar.php" method="POST" enctype="multipart/form-data">
                        <div class="mb-4">
                            <label for="archivo_csv" class="form-label fw-semibold text-secondary">Seleccione el archivo .CSV corregido:</label>
                            <input class="form-control form-control-lg border-2" type="file" id="archivo_csv" name="archivo_csv" accept=".csv" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold py-3 rounded-3 shadow">
                                <i class="fa-solid fa-upload me-2"></i> Procesar e Integrar al Inventario
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>