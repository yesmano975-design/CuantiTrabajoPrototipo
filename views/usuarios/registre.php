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
    <title>CuantiTrabajo | Crear Cuenta</title>
    <link rel="shortcut icon" type="image/png" href="../../img/Logo.png">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- CSS de Registro -->
    <link rel="stylesheet" href="../../public/registro.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../../public/darkmode.css">
</head>
<body>

    <div class="register-container">
        
        <!-- Panel Hero (Imagen y Branding) -->
        <div class="register-hero">
            <div class="hero-content">
                <h2>Únete a la <br><span>Revolución</span> Agrícola</h2>
                <p>Regístrate en CuantiTrabajo y comienza a registrar tus jornadas, actividades y llevar un control transparente de tus pagos de forma inmediata.</p>
            </div>
        </div>

        <!-- Panel Formulario -->
        <div class="register-form-wrapper">
            <div class="register-card">

                <!-- Encabezado -->
                <div class="register-header">
                    <img src="../../img/Logo.png" alt="CuantiTrabajo" style="height:80px; margin-bottom:16px;">
                    <h1>Crear cuenta</h1>
                    <p>Ingresa tus datos personales para solicitar acceso al sistema de CuantiTrabajo.</p>
                </div>

                <!-- Formulario de registro -->
                <form action="../../controllers/UsuarioController.php" method="POST">

                    <!-- Nombre completo -->
                    <div class="form-group">
                        <label for="nombre">Nombre completo</label>
                        <div class="input-wrap no-icon">
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                placeholder="Ej: Juan Pérez"
                                required
                                maxlength="150"
                            >
                        </div>
                    </div>

                    <!-- Correo electrónico -->
                    <div class="form-group">
                        <label for="email">Correo electrónico</label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope"></i>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="correo@ejemplo.com"
                                required
                                maxlength="150"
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
                                placeholder="Crea una contraseña segura"
                                required
                            >
                        </div>
                    </div>

                    <!-- Botón registrarse -->
                    <button type="submit" class="btn-register">
                        Registrarse <i class="fas fa-user-plus ml-2"></i>
                    </button>

                    <!-- Enlace al login -->
                    <div class="login-link">
                        ¿Ya tienes una cuenta en el sistema? <a href="login.php">Inicia sesión aquí</a>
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
        }).then(() => {
            <?php if (!empty($alert['redirect'])): ?>
                window.location.href = '<?= htmlspecialchars($alert['redirect']) ?>';
            <?php endif; ?>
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
