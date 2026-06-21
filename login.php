<?php
/**
 * SGIT 2.0 - Sistema de Autenticación Centralizado
 * Versión: Alta Fidelidad Visual (UI Premium Rediseñada)
 * Descripción: Maneja el acceso por Cédula e inyecta el id_rol real en la sesión.
 */
session_start();

// Si ya hay sesión activa, redirigimos al index para no mostrar el login innecesariamente
if (isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

require 'conexion.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($usuario) && !empty($password)) {
        try {
            // Consulta segura preparada contra inyección SQL
            $stmt = $db->prepare("SELECT * FROM usuarios WHERE cedula = ? AND activo = 1 LIMIT 1");
            $stmt->execute([$usuario]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificación de credenciales con password_verify
            if ($user && password_verify($password, $user['password_hash'])) { 
                
                // Regeneramos el ID de sesión para prevenir Session Fixation (Ataques de secuestro)
                session_regenerate_id(true);
                
                // Seteo estricto de variables basándonos en tu estructura real
                $_SESSION['usuario'] = $user['cedula'];
                $_SESSION['id_rol'] = (int)$user['id_rol']; // Casteamos a entero para comparaciones limpias
                $_SESSION['nombre_completo'] = $user['nombre_completo'];
                
                header("Location: index.php");
                exit();
            } else {
                $error = "Credenciales incorrectas. Acceso denegado.";
            }
        } catch (Exception $e) {
            $error = "Error interno del servidor. Intente de nuevo más tarde.";
        }
    } else {
        $error = "Los campos de usuario y contraseña son obligatorios.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALMACEN - Acceso Institucional</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        :root {
            --brand-dark: #090d16;
            --brand-card: #0f172a;
            --accent-cyan: #38bdf8;
            --accent-blue: #2563eb;
            --text-light: #f8fafc;
        }

        body { 
            background: linear-gradient(135deg, var(--brand-dark) 0%, #1e293b 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-family: 'Plus Jakarta Sans', sans-serif;
            padding: 20px;
        }

        /* --- Contenedor con Efecto de Cristal Neomórfico --- */
        .login-card { 
            background: rgba(255, 255, 255, 0.02); 
            border-radius: 28px; 
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.8),
                        0 0 50px -10px rgba(56, 189, 248, 0.15); 
            overflow: hidden; 
            width: 100%; 
            max-width: 1000px; 
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
        }

        .login-flex-container {
            display: flex;
            flex-direction: column;
        }

        @media (min-width: 768px) {
            .login-flex-container { flex-direction: row; }
            .login-image { width: 45%; }
            .login-form { width: 55%; }
        }

        /* --- Panel Lateral: Estética Tecnológica --- */
        .login-image { 
            background: radial-gradient(circle at top left, #102a80 0%, var(--brand-dark) 100%); 
            padding: 60px 45px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            align-items: center; 
            color: var(--text-light); 
            text-align: center; 
            position: relative;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .login-image::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, #ef4444 33%, #f8fafc 33%, #f8fafc 66%, #1d4ed8 66%);
        }

        .icon-glow-box {
            background: rgba(56, 189, 248, 0.08);
            border: 1px solid rgba(56, 189, 248, 0.2);
            box-shadow: 0 0 30px rgba(56, 189, 248, 0.2);
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* --- Formulario de Alta Fidelidad Visual --- */
        .login-form { 
            padding: 60px 50px; 
            background: #ffffff;
        }

        .form-label {
            font-size: 0.75rem;
            letter-spacing: 0.8px;
            color: #475569;
        }

        /* Campos interactivos con foco dinámico */
        .input-group-text {
            background-color: #f8fafc;
            border: 2px solid #e2e8f0;
            border-right: none;
            border-radius: 14px 0 0 14px;
            color: #94a3b8;
            padding: 14px 18px;
            transition: all 0.3s ease;
        }

        .form-control { 
            background-color: #f8fafc; 
            border: 2px solid #e2e8f0; 
            padding: 14px 16px; 
            border-radius: 14px;
            font-size: 0.95rem;
            color: #0f172a;
            transition: all 0.3s ease;
        }

        .form-control::placeholder {
            color: #94a3b8;
            opacity: 0.8;
        }

        /* Efecto de borde iluminado al hacer foco */
        .input-group:focus-within .input-group-text {
            border-color: var(--accent-blue);
            color: var(--accent-blue);
            background-color: #ffffff;
        }

        .form-control:focus { 
            background-color: #ffffff; 
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1); 
        }

        /* Botón con degradado degradante y sombra de elevación */
        .btn-primary { 
            background: linear-gradient(135deg, var(--accent-blue) 0%, #1d4ed8 100%); 
            border: none; 
            padding: 15px; 
            font-weight: 700; 
            letter-spacing: 0.8px; 
            border-radius: 14px; 
            color: white; 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.25);
        }

        .btn-primary:hover { 
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%); 
            transform: translateY(-2px); 
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <div class="login-card">
        <div class="login-flex-container">
            
            <div class="login-image">
    <div class="mb-4">
        <div style="width: 100px; height: 100px; position: relative; display: flex; align-items: center; justify-content: center;">
            <div style="position: absolute; width: 100%; height: 100%; border: 2px solid rgba(56, 189, 248, 0.3); border-radius: 30px; transform: rotate(45deg);"></div>
            <i class="fa-solid fa-cube" style="font-size: 45px; color: var(--accent-cyan); filter: drop-shadow(0 0 10px rgba(0, 7, 102, 0.5));"></i>
            <i class="fa-solid fa-code" style="position: absolute; bottom: 10px; right: 10px; font-size: 20px; color: white;"></i>
        </div>
    </div>
    
    <h2 class="fw-bold mb-2 tracking-wide text-uppercase" style="letter-spacing: 2px !important; font-size: 1.8rem;">ALMACEN</h2>
    <p class="text-white-50 small px-2 mb-0" style="font-size: 0.85rem; line-height: 1.5;">
        Sistema de Control de Inventario Tecnológico
    </p>
    <div class="mt-2 text-primary" style="font-size: 0.7rem; font-weight: 700; letter-spacing: 2px;">MINCYT</div>
    </p>
   <div class="mt-4 pt-4 border-top border-white border-opacity-10 w-100">
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-20 px-3 py-2 rounded-pill small tracking-wider text-uppercase font-monospace" style="font-size: 0.65rem; letter-spacing: 1px;">
                        Acceso Restringido
        </span>
    </div>
</div>
            <div class="login-form d-flex flex-column justify-content-center">
                <div class="mb-4">
                    <h3 class="fw-bold text-dark mb-1" style="letter-spacing: -0.5px;">Iniciar Sesión</h3>
                    <p class="text-muted small mb-0">Introduzca sus credenciales para acceder al sistema general.</p>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger rounded-3 small mb-4 py-3 shadow-sm" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-uppercase">Cédula de Identidad</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-id-card"></i></span>
                            <input type="text" name="usuario" class="form-control" require  autofocus placeholder="Ej: V12345678" style="border-radius: 0 14px 14px 0;">
                        </div>
                    </div>
                    
                    <div class="mb-5">
                        <label class="form-label fw-bold text-uppercase">Contraseña de Seguridad</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" require  placeholder="••••••••" style="border-radius: 0 14px 14px 0;">
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary text-uppercase">
                            Autenticar Usuario <i class="fa-solid fa-arrow-right-to-bracket ms-2"></i>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

</body>
</html>