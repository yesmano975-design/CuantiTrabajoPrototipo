<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CuantiTrabajo — Gestión de Pagos Agrícolas</title>
    <meta name="description" content="Plataforma profesional para la gestión de pagos y jornadas de trabajadores agrícolas: abonadores, tractoristas, fumigadores y regadores.">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- CSS propio del proyecto -->
    <link rel="stylesheet" href="style.css?v=1.2">
    <link rel="stylesheet" href="../Styles/darkmode.css">

    <!-- Font Awesome (íconos) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

    <!-- ============================================================
         NAVBAR
         ============================================================ -->
    <nav class="navbar" id="navbar">
        <div class="container">
            <div class="navbar-inner">
                <a href="#inicio" class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <span class="logo-text">CuantiTrabajo</span>
                </a>

                <ul class="nav-links">
                    <li><a href="#inicio" class="nav-link">Inicio</a></li>
                    <li><a href="#roles" class="nav-link">Servicios</a></li>
                    <li><a href="#nosotros" class="nav-link">Nosotros</a></li>
                    <li><a href="#objetivos" class="nav-link">Objetivos</a></li>
                    <li><a href="../views/usuarios/login.php" class="nav-btn-ingresar">Ingresar</a></li>
                </ul>

                <!-- Menú móvil simple (Opcional) -->
                <div class="mobile-menu-btn" style="display: none;">
                    <i class="fas fa-bars"></i>
                </div>
            </div>
        </div>
    </nav>


    <!-- ============================================================
         HERO — CARRUSEL
         ============================================================ -->
    <section id="inicio" style="padding: 0;">
        <!-- ── Slide 1: Tractoristas ── -->
        <div class="slide active">
            <img src="../img/hero_tractor.png" class="slide-bg" alt="Gestión para Tractoristas">
            <div class="slide-content">
                <h1>Potencia el Campo con Precisión</h1>
                <p>Gestión automatizada para tractoristas. Registra horas de labranza y mantenimiento con total transparencia.</p>
                <div class="hero-btns">
                    <a href="../views/usuarios/login.php" class="btn btn-primary">Empezar Ahora</a>
                    <a href="#roles" class="btn btn-accent">Ver Roles</a>
                </div>
            </div>
        </div>

        <!-- ── Slide 2: Fumigadores ── -->
        <div class="slide">
            <img src="../img/hero_sprayer.png" class="slide-bg" alt="Gestión para Fumigadores">
            <div class="slide-content">
                <h1>Control de Plagas, Pagos Seguros</h1>
                <p>Calcula automáticamente los jornales de fumigación basándose en hectáreas cubiertas o tiempo trabajado.</p>
                <div class="hero-btns">
                    <a href="../views/usuarios/login.php" class="btn btn-primary">Empezar Ahora</a>
                </div>
            </div>
        </div>

        <!-- ── Slide 3: Riego ── -->
        <div class="slide">
            <img src="../img/hero_irrigation.png" class="slide-bg" alt="Gestión para Regadores">
            <div class="slide-content">
                <h1>Eficiencia Hídrica y Laboral</h1>
                <p>Monitorea el trabajo de regadores y abonadores. Pagos justos para un crecimiento sostenible.</p>
                <div class="hero-btns">
                    <a href="../views/usuarios/login.php" class="btn btn-primary">Empezar Ahora</a>
                </div>
            </div>
        </div>

        <!-- Botones de navegación -->
        <button class="btn-slide btn-slide-prev" onclick="changeSlide(-1)">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button class="btn-slide btn-slide-next" onclick="changeSlide(1)">
            <i class="fas fa-chevron-right"></i>
        </button>

        <!-- Puntos indicadores -->
        <div class="slide-dots" id="slideDots"></div>
    </section>


    <!-- ============================================================
         SECCIÓN ROLES (SERVICIOS)
         ============================================================ -->
    <section id="roles">
        <div class="container">
            <div class="section-header">
                <span>Nuestras Soluciones</span>
                <h2>Gestión por Especialidad</h2>
                <p>CuantiTrabajo se adapta a las necesidades específicas de cada labor en el campo.</p>
            </div>

            <div class="roles-grid">
                <!-- Abonadores -->
                <div class="role-card">
                    <div class="role-icon"><i class="fas fa-seedling"></i></div>
                    <h3>Abonadores</h3>
                    <p>Registro preciso de aplicaciones de fertilizantes y abono por lote, asegurando pagos exactos por rendimiento.</p>
                </div>

                <!-- Tractoristas -->
                <div class="role-card">
                    <div class="role-icon"><i class="fas fa-tractor"></i></div>
                    <h3>Tractoristas</h3>
                    <p>Control de horas máquina, consumo de combustible y mantenimiento preventivo integrado al pago de nómina.</p>
                </div>

                <!-- Fumigadores -->
                <div class="role-card">
                    <div class="role-icon"><i class="fas fa-spray-can-sparkles"></i></div>
                    <h3>Fumigadores</h3>
                    <p>Gestión de jornadas de control fitosanitario con seguimiento de productos aplicados y áreas cubiertas.</p>
                </div>

                <!-- Regadores -->
                <div class="role-card">
                    <div class="role-icon"><i class="fas fa-faucet-drip"></i></div>
                    <h3>Regadores</h3>
                    <p>Monitoreo de turnos de riego y gestión de infraestructura hídrica con reportes detallados de actividad diaria.</p>
                </div>
            </div>
        </div>
    </section>


    <!-- ============================================================
         NOSOTROS — MISIÓN Y VISIÓN
         ============================================================ -->
    <section id="nosotros" style="background: var(--primary-ultra);">
        <div class="container">
            <div class="section-header">
                <span>Sobre Nosotros</span>
                <h2>Compromiso con el Agro</h2>
            </div>

            <div class="roles-grid">
                <div class="role-card" style="border-top: 4px solid var(--primary-light);">
                    <div class="role-icon"><i class="fas fa-bullseye"></i></div>
                    <h3>Nuestra Misión</h3>
                    <p>
                        Proveer una herramienta tecnológica accesible que simplifique el registro de jornales,
                        asegure pagos justos y a tiempo, y fortalezca la confianza entre empleadores y
                        trabajadores del campo.
                    </p>
                </div>

                <div class="role-card" style="border-top: 4px solid var(--accent-dark);">
                    <div class="role-icon"><i class="fas fa-eye"></i></div>
                    <h3>Nuestra Visión</h3>
                    <p>
                        Ser el sistema de referencia para la gestión laboral agrícola en la región, reconocido
                        por su precisión en el cálculo de pagos y facilidad de uso para el sector rural.
                    </p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number">70%</span>
                    <span class="stat-label">Más Eficiente</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">100%</span>
                    <span class="stat-label">Transparencia</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">24/7</span>
                    <span class="stat-label">Disponibilidad</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">+500</span>
                    <span class="stat-label">Trabajadores</span>
                </div>
            </div>
        </div>
    </section>


    <!-- ============================================================
         OBJETIVOS
         ============================================================ -->
    <section id="objetivos">
        <div class="container">
            <div class="section-header">
                <span>Metas Clave</span>
                <h2>Objetivos Estratégicos</h2>
            </div>

            <div class="roles-grid">
                <div class="role-card">
                    <div class="role-icon" style="color: var(--sky);"><i class="fas fa-bolt"></i></div>
                    <h3>Automatización</h3>
                    <p>Eliminamos el error humano en el cálculo de jornales y descuentos de ley.</p>
                </div>

                <div class="role-card">
                    <div class="role-icon" style="color: var(--sky);"><i class="fas fa-shield-halved"></i></div>
                    <h3>Seguridad</h3>
                    <p>Tus datos y registros de pago están protegidos con encriptación de grado bancario.</p>
                </div>

                <div class="role-card">
                    <div class="role-icon" style="color: var(--sky);"><i class="fas fa-chart-line"></i></div>
                    <h3>Trazabilidad</h3>
                    <p>Historial completo de pagos y labores para auditorías y control interno.</p>
                </div>
            </div>
        </div>
    </section>


    <!-- ============================================================
         FOOTER
         ============================================================ -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="#" class="logo">
                        <div class="logo-icon"><i class="fas fa-leaf"></i></div>
                        <span class="logo-text">CuantiTrabajo</span>
                    </a>
                    <p>Tecnología al servicio del campo. Gestión justa, pagos transparentes y eficiencia operativa para el agro moderno.</p>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>

                <div class="footer-col">
                    <h4 class="footer-title">Enlaces</h4>
                    <ul class="footer-links">
                        <li><a href="#inicio">Inicio</a></li>
                        <li><a href="#roles">Servicios</a></li>
                        <li><a href="#nosotros">Nosotros</a></li>
                        <li><a href="#objetivos">Objetivos</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4 class="footer-title">Legal</h4>
                    <ul class="footer-links">
                        <li><a href="#">Privacidad</a></li>
                        <li><a href="#">Términos</a></li>
                        <li><a href="#">Soporte</a></li>
                    </ul>
                </div>

                <div class="footer-col footer-contact">
                    <h4 class="footer-title">Contacto</h4>
                    <p><i class="fas fa-envelope"></i> info@cuantitrabajo.com</p>
                    <p><i class="fas fa-phone"></i> +57 310 123 4567</p>
                    <p><i class="fas fa-location-dot"></i> Valle del Cauca, Colombia</p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; 2026 CuantiTrabajo. Todos los derechos reservados.</p>
                <p>Desarrollado con <i class="fas fa-heart" style="color: var(--accent);"></i> para el sector agrícola.</p>
            </div>
        </div>
    </footer>


    <!-- ============================================================
         JAVASCRIPT — Carrusel y Navbar
         ============================================================ -->
    <script>
        // Lógica del Carrusel
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');
        const dotsContainer = document.getElementById('slideDots');

        // Crear puntos dinámicamente
        slides.forEach((_, i) => {
            const dot = document.createElement('button');
            dot.classList.add('dot');
            if (i === 0) dot.classList.add('active');
            dot.addEventListener('click', () => goToSlide(i));
            dotsContainer.appendChild(dot);
        });

        function getDots() {
            return document.querySelectorAll('.dot');
        }

        function goToSlide(index) {
            slides[currentSlide].classList.remove('active');
            getDots()[currentSlide].classList.remove('active');
            currentSlide = (index + slides.length) % slides.length;
            slides[currentSlide].classList.add('active');
            getDots()[currentSlide].classList.add('active');
        }

        function changeSlide(direction) {
            goToSlide(currentSlide + direction);
        }

        // Auto slide cada 6 segundos
        setInterval(() => changeSlide(1), 6000);

        // Efecto Navbar al hacer Scroll
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('navbar');
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });

        // Dark mode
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
                const icon = document.getElementById('darkFloatIcon');
                if (icon) icon.className = t === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            });
        })();
    </script>

    <button class="dark-float-btn" id="darkFloatBtn" onclick="toggleDark()" title="Cambiar tema">
        <i class="fas fa-moon" id="darkFloatIcon"></i>
    </button>

</body>
</html>
