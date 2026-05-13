# Mastermind Express

Un juego de Mastermind interactivo desarrollado con Laravel 12 y MySQL, con persistencia de puntuaciones en base de datos.

## Características

- 🎮 Juego Mastermind con 4 colores y 8 intentos
- 💾 Persistencia de resultados en base de datos
- 🏆 Ranking top 5 automático
- ⚡ Interfaz interactiva con AJAX
- 🎨 Diseño moderno con Blade + CSS personalizado

## Requisitos

- PHP 8.1+
- MySQL 5.7+ (o MariaDB)
- Composer
- XAMPP (o equivalente con PHP y MySQL)

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/Spaciva/desafio3dss.git
cd mastermind
```

### 2. Instalar dependencias

```bash
composer install
```

### 3. Configurar variables de entorno

Crear o editar el archivo `.env`:

```bash
cp .env.example .env
```

Editar `.env` con tus datos de base de datos:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307          # Ajustar si usas otro puerto
DB_DATABASE=mastermind_db
DB_USERNAME=root
DB_PASSWORD=          # Vacío por defecto en XAMPP

SESSION_DRIVER=database
```

### 4. Crear la base de datos

Opción A: Usando XAMPP (GUI)
- Abrir phpMyAdmin en `http://localhost:8080/phpmyadmin/`
- Crear base de datos `mastermind_db`

Opción B: Usando línea de comandos
```bash
"C:\xampp\mysql\bin\mysql.exe" -u root -P 3307 -e "CREATE DATABASE mastermind_db;"
```

### 5. Ejecutar migraciones

```bash
php artisan migrate
```

Este comando crea todas las tablas necesarias:
- `users` - Usuarios
- `cache` - Cache
- `jobs` - Jobs
- `rankings` - Puntuaciones guardadas
- `game_scores` - Historial de partidas
- `sessions` - Sesiones de usuario

### 6. Iniciar el servidor

Opción A: Laravel artisan serve (recomendado para desarrollo)
```bash
php artisan serve
```
Luego acceder a `http://127.0.0.1:8000`

Opción B: A través de XAMPP
- Copiar carpeta al `htdocs` de XAMPP
- Acceder a `http://localhost/DESAFIO3DSS/mastermind/public`

## Estructura del Proyecto

```
mastermind/
├── app/
│   ├── Http/Controllers/GameController.php     # Lógica del juego
│   └── Models/Ranking.php                      # Modelo de rankings
├── database/
│   ├── migrations/                             # Migraciones SQL
│   └── seeders/                                # Seeders (opcional)
├── resources/
│   └── views/welcome.blade.php                # Interfaz del juego (UI + AJAX)
├── routes/
│   └── web.php                                # Rutas del juego
├── public/
│   └── index.php                              # Punto de entrada
├── .env                                        # Configuración del entorno
└── composer.json                              # Dependencias PHP
```

## Cómo Jugar

1. **Ingresa tu nombre** en el campo "Nombre del jugador"
2. **Selecciona 4 colores** haciendo clic en las casillas de intento
3. **Elige el color** de la paleta
4. **Envía el intento** con el botón "Enviar intento"
5. **Recibe pistas**:
   - 🟢 **Exactos**: Color correcto en posición correcta
   - 🟡 **Color**: Color correcto en posición incorrecta
6. **Gana** adivinando los 4 colores en 8 intentos

## Rutas de API

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/` | Página principal del juego |
| POST | `/guess` | Enviar un intento |
| POST | `/reset` | Reiniciar partida |
| GET | `/ranking` | Obtener ranking top 5 |

## Tecnologías Usadas

- **Backend**: Laravel 12
- **Base de Datos**: MySQL
- **Frontend**: Blade, JavaScript (AJAX), CSS3
- **ORM**: Eloquent

## Troubleshooting

### Error: "Unknown database 'mastermind_db'"
- Verifica que la base de datos existe en MySQL
- Ejecuta: `php artisan migrate`

### Error de conexión AJAX
- Verifica que tu `.env` tiene la URL correcta
- Comprueba que el servidor Laravel está corriendo
- Abre la consola del navegador (F12) para ver errores

### Las pistas no se muestran
- Verifica que el ranking se carga automáticamente
- Abre la consola del navegador (F12) y revisa errores de red

## Licencia

MIT

## Autor

Spaciva

---

**¡Disfruta jugando Mastermind!** 🎮
