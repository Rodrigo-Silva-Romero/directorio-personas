# Directorio de personas

Aplicación web que permite registrar, consultar, buscar y ordenar personas. Implementa una arquitectura en capas, validaciones en el frontend y backend, y comunicación asíncrona mediante una API REST.

## Demo online

[Acceder a la aplicación](https://directorio-personas-production.up.railway.app)

## Características

- Registro de personas mediante AJAX, sin recargar la página.
- Validación de nombre, email y teléfono.
- Control de emails y teléfonos duplicados.
- Generación automática de la fecha de registro.
- Listado paginado de hasta 8 registros por página.
- Búsqueda por nombre o email.
- Ordenamiento por más recientes (predeterminado), más antiguos, A-Z y Z-A.
- Diseño responsive.

## Tecnologías

- **Frontend:** HTML5, CSS3, Bootstrap 5 y JavaScript (Fetch API).
- **Backend:** PHP 8.4 y PDO.
- **Base de datos:** MySQL 8.4.
- **Infraestructura:** Apache, Docker, Docker Compose y Railway.
- **Testing:** Postman.

## Arquitectura y estructura del proyecto

Se optó por una arquitectura de tres capas en el backend, complementada por las entidades del dominio, con el objetivo de separar responsabilidades, facilitar el mantenimiento del código y permitir su escalabilidad.

El frontend utiliza JavaScript modular, separando la comunicación con la API, las validaciones, la presentación y la coordinación de eventos.

```text
directorio-personas/
├── backend/
│   ├── Controllers/     # Controladores HTTP
│   ├── Services/        # Lógica de negocio
│   ├── DataAccess/      # Acceso a datos
│   ├── Domain/          # Entidades
│   ├── Config/          # Conexión a MySQL
│   ├── Exceptions/      # Excepciones personalizadas
│   ├── Utils/           # Registro de errores
│   └── api/             # Punto de entrada de la API
├── frontend/public/
│   ├── assets/
│   │   ├── css/
│   │   └── js/
│   │       ├── services/    # Comunicación con la API
│   │       ├── validators/  # Validaciones
│   │       ├── views/       # Gestión de la interfaz
│   │       └── app.js       # Coordinación de eventos
│   └── index.html
├── database/            # Script SQL
├── docker/              # Configuración de Apache
├── tests/               # Colección de Postman
├── .env.example
├── .gitignore
├── .dockerignore
├── Dockerfile
├── docker-compose.yml
├── README.md
└── PROCESO_IA.md
```

## API

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/personas.php` | Listar personas |
| POST | `/api/personas.php` | Registrar una persona |

El método GET admite los parámetros `pagina`, `busqueda` y `orden`.

Ejemplo de consulta:

```http
GET /api/personas.php?pagina=1&busqueda=Ana&orden=recientes
```

Ejemplo de registro mediante POST:

```json
{
  "nombre": "Ana Pérez",
  "email": "ana@example.com",
  "telefono": "099123456"
}
```

El teléfono es opcional. El identificador y la fecha de registro son generados automáticamente por MySQL.

## Ejecución local

### Requisitos

- Git.
- Docker y Docker Compose (Docker Desktop en Windows o macOS, por ejemplo).

No es necesario instalar PHP, Apache ni MySQL localmente.

### 1. Clonar el repositorio

Abrir una terminal y ejecutar:

```bash
git clone https://github.com/Rodrigo-Silva-Romero/directorio-personas.git
cd directorio-personas
```

### 2. Iniciar la aplicación

Asegurarse de que Docker esté en funcionamiento y, desde la carpeta raíz del proyecto, ejecutar:

```bash
docker compose up --build -d
```

Docker Compose construye e inicia la aplicación y MySQL, ejecutando automáticamente el script `database/schema.sql` durante la primera inicialización de la base de datos.

### 3. Acceder a la aplicación

Abrir en el navegador:

http://localhost:8080

### 4. Detener la aplicación

```bash
docker compose stop
```

Los registros se conservan mediante un volumen persistente de Docker.

### Configuración local

Docker Compose incluye valores predeterminados para la conexión a MySQL, por lo que no es necesario configurar variables de entorno manualmente.

Si se desea personalizar la configuración, se puede crear un archivo `.env` en la raíz del proyecto utilizando `.env.example` como referencia.

## Despliegue en Railway

El entorno de producción utiliza dos servicios dentro de un mismo proyecto de Railway:

- Aplicación PHP con Apache, construida mediante el Dockerfile.
- Base de datos MySQL.

### 1. Crear el servicio MySQL

Crear un proyecto en Railway y agregar un servicio MySQL. Desde la pestaña **Console** de ese servicio, conectarse a la base de datos:

```bash
mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"
```

Ejecutar el contenido de `database/schema.sql` para inicializar la estructura de la base de datos.

### 2. Agregar la aplicación

Dentro del mismo proyecto, agregar el repositorio de GitHub y seleccionar la rama `main`. Railway detecta el Dockerfile y construye la imagen de la aplicación.

### 3. Configurar las variables de entorno

En la sección **Variables** del servicio de la aplicación, agregar las siguientes referencias al servicio MySQL:

| Variable | Referencia |
|---|---|
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_NAME` | `${{MySQL.MYSQLDATABASE}}` |
| `DB_USER` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |

Estas referencias permiten utilizar las credenciales del servicio MySQL sin incluirlas en el repositorio.

### 4. Desplegar y generar el dominio público

Aplicar los cambios mediante **Deploy**. Una vez iniciado el servicio de la aplicación, acceder a **Settings → Networking → Public Networking → Generate Domain** y utilizar el puerto interno 80 de Apache.

Los despliegues automáticos están habilitados para los cambios enviados a la rama `main` de GitHub.

## Seguridad

- **Consultas preparadas mediante PDO:** separan las instrucciones SQL de los datos ingresados por el usuario para prevenir inyecciones SQL.
- **Validaciones en el frontend y backend:** permiten detectar errores antes del envío y garantizan que las reglas de negocio se comprueben en el servidor.
- **Restricciones de unicidad en MySQL:** impiden almacenar emails y teléfonos duplicados, incluso ante solicitudes simultáneas.
- **Variables de entorno:** permiten gestionar las credenciales de conexión sin incluir credenciales de producción en el código fuente.
- **Manejo centralizado de excepciones:** permite registrar errores internamente sin exponer información técnica al usuario.
- **Acceso restringido al backend:** Apache impide el acceso directo a los archivos internos, exponiendo únicamente el frontend y la API.
- **Prevención de XSS:** se utiliza `textContent` para mostrar los datos ingresados por el usuario como texto, evitando que se interpreten como código HTML.

## Pruebas

Se realizaron pruebas automatizadas de integración de la API mediante Postman y pruebas funcionales manuales desde el navegador.

**Resultados de Postman:**

- 47 peticiones ejecutadas.
- 155 comprobaciones exitosas.
- 0 comprobaciones fallidas.

La colección está disponible en [tests/Personas_API.postman_collection.json](./tests/Personas_API.postman_collection.json).
