<?php
/**
 * SGIT 2.0 - Componente de Navegación Centralizado (UI/UX Rediseñado)
 * Descripción: Interfaz premium responsiva con control de excepciones para roles.
 */

// PREVENCIÓN DE ERRORES: Si el archivo padre no inició sesión, la aseguramos aquí sin duplicar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);

// Forzamos casteo a entero para neutralizar inconsistencias de la base de datos
$rol_actual = isset($_SESSION['id_rol']) ? (int)$_SESSION['id_rol'] : 3;
$nombre_usuario = isset($_SESSION['nombre_completo']) ? htmlspecialchars($_SESSION['nombre_completo'], ENT_QUOTES, 'UTF-8') : 'Usuario Activo';

// Matriz de mapeo dinámico de UI por rol
switch ($rol_actual) {
    case 1:
        $texto_rol = "Administrador";
        $badge_class = "bg-danger text-white";
        break;
    case 2:
        $texto_rol = "Encargado de Almacén";
        $badge_class = "bg-warning text-dark";
        break;
    case 3:
    default:
        $texto_rol = "Operador / Lector";
        $badge_class = "bg-info text-dark";
        break;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>SGIT 2.0 - Panel de Control</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-width: 280px;
            --bg-sidebar: #0f172a;
            --bg-sidebar-hover: #1e293b;
            --accent-glow: #38bdf8;
            --text-primary: #f1f5f9;
            --text-muted: #64748b;
            --bg-app: #f8fafc;
        }

        body { 
            background-color: var(--bg-app); 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* --- Estructura Sidebar Premium --- */
        .sidebar { 
            background: var(--bg-sidebar); 
            color: var(--text-primary); 
            width: var(--sidebar-width); 
            height: 100vh; 
            position: fixed; 
            top: 0; left: 0; 
            padding: 30px 24px; 
            box-shadow: 4px 0 25px rgba(0,0,0,0.3); 
            z-index: 1000;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar-brand { 
            color: #fff; 
            font-weight: 700; 
            font-size: 1.3rem;
            letter-spacing: -0.5px; 
            margin-bottom: 2.5rem; 
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .sidebar-brand i {
            color: var(--accent-glow);
        }

        /* --- Caja de Perfil Ergonómica --- */
        .user-profile-card { 
            background: rgba(255, 255, 255, 0.03); 
            padding: 16px; 
            border-radius: 16px; 
            margin-bottom: 2rem; 
            border: 1px solid rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
        }
        
        .user-profile-card h6 { 
            color: #ffffff; 
            font-weight: 600; 
            font-size: 0.88rem; 
            margin: 0 0 4px 0; 
            white-space: nowrap; 
            overflow: hidden; 
            text-overflow: ellipsis; 
        }

        /* --- Menú de Navegación Estilizado --- */
        .nav-menu { 
            list-style: none; 
            padding: 0; 
            margin: 0; 
            flex-grow: 1;
        }
        
        .nav-menu li { 
            margin-bottom: 6px; 
        }
        
        .nav-menu a { 
            color: #94a3b8; 
            text-decoration: none; 
            display: flex; 
            align-items: center; 
            padding: 14px 16px; 
            border-radius: 12px; 
            transition: all 0.2s ease; 
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .nav-menu a i { 
            margin-right: 14px; 
            font-size: 1.1rem; 
            width: 24px; 
            text-align: center;
            transition: transform 0.2s ease;
        }
        
        .nav-menu a:hover { 
            background: var(--bg-sidebar-hover); 
            color: #ffffff; 
        }
        
        .nav-menu a:hover i {
            transform: scale(1.1);
            color: var(--accent-glow);
        }
        
        /* Estado Activo de Alta Fidelidad */
        .nav-menu a.active { 
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.15) 0%, rgba(56, 189, 248, 0.03) 100%); 
            color: var(--accent-glow); 
            font-weight: 600; 
            border-left: 4px solid var(--accent-glow);
            padding-left: 12px; /* Compensa el borde para mantener alineación */
        }
        
        .nav-menu a.active i {
            color: var(--accent-glow);
        }

        /* --- Contenedor de Contenido Principal --- */
        .main-content { 
            margin-left: var(--sidebar-width); 
            padding: 45px; 
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        /* --- Adaptabilidad Responsiva Avanzada --- */
        @media (max-width: 992px) {
            .sidebar { 
                width: 100%; 
                height: auto; 
                position: relative; 
                padding: 20px;
            }
            .main-content { 
                margin-left: 0; 
                padding: 24px; 
            }
            .nav-menu {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }
            .nav-menu li { margin: 0; }
        }
    </style>
</head>
<body>

<nav class="sidebar">
    <div class="sidebar-brand d-flex align-items-center mb-4 px-2">
    <div style="width: 45px; height: 45px; position: relative; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
        <div style="position: absolute; width: 100%; height: 100%; border: 1.5px solid rgba(56, 189, 248, 0.4); border-radius: 12px; transform: rotate(45deg);"></div>
        <i class="fa-solid fa-cube" style="font-size: 20px; color: #00109c;"></i>
        <i class="fa-solid fa-code" style="position: absolute; bottom: -2px; right: -2px; font-size: 10px; color: #000000; background: #4500b3; padding: 2px; border-radius: 50%;"></i>
    </div>
    
    <div class="d-flex flex-column">
        <span style="font-size: 1.1rem; font-weight: 800; letter-spacing: 1px; color: #00a1b6;">inventario de almacen</span>
        <span style="font-size: 0.6rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Inventario Tecnológico</span>
    </div>
</div>
    
    <div class="user-profile-card">
        <div class="d-flex align-items-center">
            <div class="me-3 text-white-50">
                <i class="fa-solid fa-circle-user fa-2x"></i>
            </div>
            <div style="overflow: hidden; width: 100%;">
                <h6><?php echo $nombre_usuario; ?></h6>
                <span class="badge <?php echo $badge_class; ?> p-1 px-2 rounded-3" style="font-size: 0.65rem; font-weight: 700; text-uppercase: true;">
                    <?php echo $texto_rol; ?>
                </span>
            </div>
        </div>
    </div>
    <?php if ($rol_actual === 1 || $rol_actual === 2): ?>
            <li>
                <a href="importar.php" class="<?php echo ($current_page == 'importar.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-file-import"></i> Importar CSV
                </a>
            </li>
            <li>
                <a href="exportar.php" class="<?php echo ($current_page == 'exportar.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-file-excel"></i> Exportar Datos
                </a>
            </li>
        <?php endif; ?>
    <ul class="nav-menu">
        <li>
            <a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-pie"></i> PAGINA PRINCIPAL
            </a>
        </li>
        <li>
            <a href="inventario.php" class="<?php echo ($current_page == 'inventario.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-boxes-stacked"></i> Almacén General
            </a>
        </li>
   
        
        
        <?php if ($rol_actual === 1): ?>
            <li>
                <a href="gestion_usuarios.php" class="<?php echo ($current_page == 'gestion_usuarios.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-users-gear"></i> Control de Usuarios
                </a>
            </li>
        <?php endif; ?>
        
        <li class="w-100 d-none d-lg-block"><hr class="border-secondary my-3 opacity-25"></li>
        
        <li class="ms-lg-auto-custom">
            <a href="logout.php" class="text-danger hover-danger">
                <i class="fa-solid fa-power-off"></i> Salir del Sistema
            </a>
        </li>
    </ul>
</nav>

<div class="main-content">