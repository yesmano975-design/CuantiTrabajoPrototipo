# 01 — Arquitectura del Proyecto

CuantiTrabajo sigue el patron **MVC (Modelo - Vista - Controlador)** implementado manualmente en PHP puro.

## Estructura de carpetas

```
CuantiTrabajoPrototipo/
│
├── config/
│   └── database.php          # Clase Database — conexion PDO a MySQL
│
├── controllers/              # Reciben peticiones, validan y llaman al modelo
│   ├── AuthController.php    # Login y logout
│   ├── TrabajadorController.php
│   ├── LoteController.php
│   ├── ActividadController.php
│   ├── PagoController.php
│   ├── UsuarioController.php       # Registro publico (secretaria)
│   └── AdminUsuarioController.php  # CRUD usuarios desde el admin
│
├── models/                   # Logica de negocio y consultas SQL
│   ├── Usuario.php
│   ├── Trabajador.php
│   ├── Lote.php
│   ├── ActividadLaboral.php
│   └── Pago.php
│
├── views/
│   ├── usuarios/
│   │   ├── login.php         # Pagina de inicio de sesion
│   │   └── registre.php      # Registro de nuevos usuarios
│   ├── dashboard/
│   │   ├── admin.php         # Dashboard principal
│   │   ├── trabajadores.php
│   │   ├── lotes.php
│   │   ├── actividades.php
│   │   ├── pagos.php
│   │   ├── tarifas.php
│   │   └── usuarios.php
│   └── Layouts/
│       ├── header.php        # DOCTYPE, CSS, apertura del flex
│       ├── sidebar.php       # Menu lateral + apertura del main
│       └── footer.php        # Cierre del main y body
│
├── public/
│   ├── index.php             # Landing page publica
│   ├── dashboard.css         # Estilos del dashboard
│   ├── login.css
│   └── registro.css
│
├── Styles/
│   ├── sidebar.css           # Estilos especificos del sidebar
│   └── dashboard.css         # Sistema de diseno del dashboard
│
├── sql/
│   └── pagos1.sql            # Script completo de la BD con datos iniciales
│
└── img/
    ├── Logo.png              # Logo color (login/registro)
    └── Logo_B.png            # Logo blanco (sidebar)
```

## Como fluye una peticion

```
Usuario hace clic en un boton
        |
        v
Vista (views/dashboard/xxx.php)
  — Formulario con action apuntando al controlador
        |
        v
Controlador (controllers/XxxController.php)
  — Valida los datos del POST/GET
  — Llama al metodo del modelo
        |
        v
Modelo (models/Xxx.php)
  — Ejecuta la consulta SQL via PDO
  — Retorna true o mensaje de error
        |
        v
Controlador
  — Guarda alerta en $_SESSION['alert']
  — Redirige de vuelta a la vista
        |
        v
Vista
  — Lee $_SESSION['alert'] y muestra SweetAlert
```

## Conexion a la base de datos

Toda conexion pasa por `config/database.php`:

```php
$database = new Database();
$db       = $database->conectar(); // retorna PDO
$model    = new NombreModelo($db);
```

La clase `Database` usa PDO con:
- Host: 127.0.0.1
- Puerto: 3320
- BD: pagos
- Usuario: root
- Contrasena: (vacia)
