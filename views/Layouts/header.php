<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

$titulo = $titulo ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CuantiTrabajo | <?= htmlspecialchars($titulo) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Deshabilitar el preflight de Tailwind que añade estilos base no deseados
        tailwind.config = {
            corePlugins: {
                preflight: false
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/main.css?v=1.0">
    <link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/sidebar.css?v=1.0">
    <link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/dashboard.css?v=1.0">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; background: #1B4332; overflow: hidden; }
        body { display: flex; margin: 0; padding: 0; }
        .sidebar-premium { background: #1B4332 !important; }
    </style>
    <script>
        (function() {
            const t = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', t);
            if (t === 'dark') document.documentElement.style.background = '#111e17';
        })();
    </script>
</head>
<body style="margin:0;padding:0;background:#1B4332;">
<div style="display:flex;min-height:100vh;width:100%;background:#f2f6f4;margin:0;padding:0;">
