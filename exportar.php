<?php
/**
 * SGIT 2.0 - Exportación Selectiva a Excel (Formato CSV)
 * Descripción: Permite al usuario elegir qué segmento del inventario descargar.
 */
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// CAPA DE SEGURIDAD MEDIANTE ID DE ROL
$roles_permitidos = [1, 2]; 
if (!isset($_SESSION['id_rol']) || !in_array($_SESSION['id_rol'], $roles_permitidos)) {
    header("Location: index.php?error=autorizacion");
    exit();
}

require 'conexion.php';

// Obtener las categorías existentes
try {
    $stmt_cat = $db->query("SELECT DISTINCT categoria FROM activos WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria ASC");
    $categorias = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $categorias = [];
}

// === INTERCEPCIÓN DE PROCESAMIENTO ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ejecutar_exportacion'])) {
    $filtro_estado = $_POST['filtro_estado'] ?? 'Todos';
    $filtro_categoria = $_POST['filtro_categoria'] ?? 'Todos';

    $query = "SELECT serial, nombre, estado, categoria, fecha_registro, descripcion FROM activos WHERE 1=1";
    $params = [];

    if ($filtro_estado !== 'Todos') {
        $query .= " AND estado = ?";
        $params[] = $filtro_estado;
    }

    if ($filtro_categoria !== 'Todos') {
        $query .= " AND categoria = ?";
        $params[] = $filtro_categoria;
    }

    $query .= " ORDER BY fecha_registro DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $activos_filtrados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Reporte_MINCYT_' . date('Ymd_His') . '.csv');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Serial / Codigo', 'Nombre del Activo', 'Estado Actual', 'Categoria', 'Fecha de Registro', 'Descripcion']);

    foreach ($activos_filtrados as $fila) {
        fputcsv($output, $fila);
    }

    fclose($output);
    exit(); 
}

include 'header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow border-0 rounded-4">
                <div class="card-header bg-success text-white p-4 rounded-top-4">
                    <h4 class="mb-0 fw-bold"><i class="fa-solid fa-file-excel me-2"></i> Exportación Personalizada</h4>
                </div>
                <div class="card-body p-4">
                    <form action="exportar.php" method="POST">
                        <div class="mb-3">
                            <label for="filtro_estado" class="form-label fw-semibold text-secondary">1. Filtrar por Estado Jurídico:</label>
                            <select class="form-select form-select-lg border-2" id="filtro_estado" name="filtro_estado">
                                <option value="Todos">Descargar Todos los Estados</option>
                                <option value="En Almacén">Solo "En Almacén"</option>
                                <option value="Asignado">Solo "Asignado"</option>
                                <option value="En Reparación">Solo "En Reparación"</option>
                                <option value="Desincorporado">Solo "Desincorporado"</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="filtro_categoria" class="form-label fw-semibold text-secondary">2. Filtrar por Categoría:</label>
                            <select class="form-select form-select-lg border-2" id="filtro_categoria" name="filtro_categoria">
                                <option value="Todos">Descargar Todas las Categorías</option>
                                <?php if (!empty($categorias)) {
                                    foreach ($categorias as $cat) {
                                        echo '<option value="' . htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') . '</option>';
                                    }
                                } ?>
                            </select>
                        </div>

                        <input type="hidden" name="ejecutar_exportacion" value="1">

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg fw-bold py-3 rounded-3 shadow-sm">
                                <i class="fa-solid fa-download me-2"></i> Generar y Descargar Reporte (.CSV)
                            </button>
                            <a href="index.php" class="btn btn-light btn-lg border fw-semibold py-2">Volver al Panel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>