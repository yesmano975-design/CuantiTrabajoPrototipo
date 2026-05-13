<?php
session_start();
$alert = $_SESSION['alert'] ?? null;
unset($_SESSION['alert']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CuantiTrabajo | Iniciar Sesión</title>
    <link rel="shortcut icon" type="image/png" href="../../img/Logo.png">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- CSS de Login -->
    <link rel="stylesheet" href="../../public/login.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../../public/darkmode.css">
</head>
<body>

    <div class="login-container">
        
        <!-- Panel Izquierdo (Imagen y Branding) -->
        <div class="login-hero">
            <div class="hero-content">
                <h2>Potencia el <br><span>Campo</span> con Precisión</h2>
                <p>Plataforma integral para la gestión de nóminas, jornales y actividades agrícolas. Ingresa al sistema para llevar el control total de tus trabajadores en campo.</p>
            </div>
        </div>

        <!-- Panel Derecho (Formulario) -->
        <div class="login-form-wrapper">
            <div class="login-card">

                <!-- Encabezado -->
                <div class="login-header">
                    <img src="../../img/Logo.png" alt="CuantiTrabajo" style="height:80px; margin-bottom:16px;">
                    <h1>Bienvenido</h1>
                    <p>Ingresa tus credenciales para acceder al portal de administración y trabajadores.</p>
                </div>

                <!-- Formulario -->
                <form action="../../controllers/AuthController.php" method="POST">

                    <!-- Usuario / correo -->
                    <div class="form-group">
                        <label for="email">Usuario o correo electrónico</label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope"></i>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="correo@ejemplo.com"
                                required
                            >
                        </div>
                    </div>

                    <!-- Contraseña -->
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock"></i>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="••••••••"
                                required
                            >
                        </div>
                    </div>

                    <!-- Botón ingresar -->
                    <button type="submit" class="btn-ingresar">
                        Ingresar <i class="fas fa-arrow-right ml-2"></i>
                    </button>

                    <!-- Botón registrarse -->
                    <div class="btn-registro-wrap">
                        <span>¿No tienes cuenta en CuantiTrabajo?</span>
                        <a href="registre.php" class="btn-registro">Solicitar Acceso / Registrarse</a>
                    </div>

                </form>
            </div>
        </div>
        
    </div>

    <!-- SweetAlert de sesión -->
    <?php if ($alert): ?>
    <script>
        Swal.fire({
            icon: '<?= htmlspecialchars($alert['icon']) ?>',
            title: '<?= htmlspecialchars($alert['title']) ?>',
            text: '<?= htmlspecialchars($alert['text']) ?>',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: 'var(--primary)'
        });
    </script>
    <?php endif; ?>

    <button class="dark-float-btn" id="darkFloatBtn" onclick="toggleDark()" title="Cambiar tema">
        <i class="fas fa-moon" id="darkFloatIcon"></i>
    </button>
    <script>
        function toggleDark() {
            const html = document.documentElement;
            const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            document.getElementById('darkFloatIcon').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }
        (function(){
            const t = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', t);
            document.addEventListener('DOMContentLoaded', function(){
                document.getElementById('darkFloatIcon').className = t === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            });
        })();
    </script>
</body>
</html>
