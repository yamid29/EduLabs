# EduLabs Help Desk

EduLabs es una aplicación web de soporte técnico que reúne tickets, asistencia con Gemini y conversaciones entre usuarios y agentes. Busca centralizar las solicitudes, darles seguimiento y conservar el historial de atención para reducir la dispersión de información en correos y mensajes separados.

El proyecto es un prototipo funcional. No se ha desplegado y no tiene una URL de producción.

## Módulos

### Gestión de tickets

- Crear, consultar, editar y filtrar tickets por estado y categoría.
- Registrar título, descripción, categoría, nombre del solicitante, responsable opcional, prioridad y estado.
- Usar prioridades **Baja**, **Media** y **Alta**.
- Avanzar el estado en este orden: **Abierto → En Progreso → Resuelto → Cerrado**.
- Consultar el historial de cambios de estado.
- Eliminar un ticket solo cuando está **Cerrado**.

### Asistente de tickets con Gemini

- Al crear un ticket, pedir sugerencias de categoría, prioridad y redacción del título y la descripción.
- Revisar las sugerencias y elegir si se aplican antes de guardar.
- En el detalle, consultar el sentimiento estimado (**Frustrado**, **Neutral** o **Urgente**), el tono recomendado y una solución inicial.
- Hacer preguntas a Gemini desde el detalle del ticket.
- Las llamadas se realizan desde Laravel. Si Gemini no está configurado o no responde, se muestra el error; no se sustituye por respuestas simuladas.

### Chat de soporte

- Iniciar conversaciones y consultar el historial asociado a la sesión del navegador.
- Si hay un agente disponible, asignarle la conversación; si no, solicitar una respuesta automática a Gemini.
- Permitir al agente tomar conversaciones, responder y pedir a Gemini un borrador. El borrador requiere revisión y envío manual.
- Permitir al agente cerrar la conversación. El historial se conserva y no se aceptan nuevos mensajes.
- Registrar presencia temporal del agente mientras utiliza el panel; la presencia se renueva periódicamente y caduca al dejar de renovarse.
- Consultar mensajes nuevos mediante polling HTTP cada **3 segundos** mientras está abierta la vista de conversación. No usa WebSockets, Reverb ni Echo.

## Tecnologías

Versiones instaladas y verificadas en el entorno de desarrollo del proyecto:

| Tecnología | Versión o uso |
| --- | --- |
| PHP | 8.4.0 instalado; el proyecto requiere `^8.3` |
| Laravel | Framework 13.46.0; `composer.json` declara `^13.17` |
| Blade | Plantillas de interfaz |
| Tailwind CSS | 4.3.5 |
| Vite | 8.4.3 |
| Laravel Vite Plugin | 3.2.1 |
| JavaScript | JavaScript del navegador, sin framework adicional |
| Node.js / npm | 26.13.0 / 11.20.0 en el entorno verificado |
| SQLite | Base de datos local de desarrollo |
| Gemini API | Cliente HTTP de Laravel; sin SDK adicional |

Las versiones instaladas pueden variar según `composer.lock` y `package-lock.json`. Vite 8 requiere Node.js `^20.19.0` o `>=22.12.0`.

## Arquitectura

Se conserva la estructura habitual de Laravel y se separan responsabilidades por módulo:

```text
app/
├── Http/
│   ├── Controllers/       # Coordinan solicitudes web
│   ├── Middleware/        # Protegen el panel del agente y tickets
│   └── Requests/          # Validan datos recibidos
├── Models/                # Tickets, historial, conversaciones y mensajes
├── Repositories/          # Consultas y persistencia con Eloquent
└── Services/              # Reglas y casos de uso
    ├── AI/                # Cliente reutilizable de Gemini
    ├── Chat/
    └── Tickets/

database/migrations/       # Esquema de Laravel, tickets e historial de chat
resources/views/           # Interfaces Blade
resources/css/app.css      # Entrada de Tailwind CSS 4
resources/js/app.js        # Interacciones de asistente y chat
routes/web.php             # Rutas web
```

Los controladores coordinan las solicitudes; los Form Requests validan; los servicios aplican reglas; los repositorios acceden a datos mediante modelos; y las vistas Blade presentan las interfaces. Vite compila CSS y JavaScript.

## Requisitos

- PHP 8.3 o superior, Composer y extensión PDO SQLite habilitada.
- Node.js `^20.19.0` o `>=22.12.0` y npm.
- Git para clonar el repositorio.
- Conexión a Internet para instalar dependencias y usar Gemini.
- Una API Key de Gemini para las funciones de IA. El resto de la aplicación puede abrirse sin ella, pero las respuestas y sugerencias de Gemini no estarán disponibles.

## Instalación local

Clona el repositorio y entra en su carpeta:

```bash
git clone https://github.com/yamid29/EduLabs.git
cd EduLabs
```

Instala las dependencias PHP y JavaScript:

```bash
composer install
npm ci
```

Crea el entorno local a partir del ejemplo. En PowerShell:

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}
```

En Bash:

```bash
test -f .env || cp .env.example .env
```

Genera la clave de Laravel:

```bash
php artisan key:generate
```

## Configuración de entorno

Edita `.env` localmente. `.env.example` contiene nombres y valores de referencia, no debe utilizarse para guardar secretos. `.env` está excluido de Git.

| Variable | Función |
| --- | --- |
| `APP_NAME` | Nombre de la aplicación; puede establecerse como `EduLabs`. |
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | Entorno, modo de depuración y URL local. En desarrollo se utiliza normalmente `local`, `true` y `http://localhost:8000`. |
| `APP_KEY` | Clave de cifrado de Laravel; se genera con `php artisan key:generate`. |
| `DB_CONNECTION` | Controlador de base de datos. Para desarrollo local debe ser `sqlite`. |
| `GEMINI_API_KEY` | Credencial de Google AI Studio utilizada por el backend al llamar a Gemini. |
| `GEMINI_MODEL` | Modelo de texto solicitado a Gemini. El valor predeterminado del proyecto es `gemini-3.5-flash-lite`. |
| `CHAT_AGENT_ACCESS_KEY` | Secreto compartido para iniciar sesión en el panel del agente. No es una cuenta individual. |

No incluyas las API Keys, contraseñas ni claves de acceso en commits, capturas o reportes. Para producción, configura estos valores en el almacén de secretos del proveedor de alojamiento.

### SQLite

`.env.example` usa `DB_CONNECTION=sqlite`. La configuración de Laravel utiliza `database/database.sqlite` si no se define una ruta diferente. Crea el archivo si aún no existe.

PowerShell:

```powershell
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File database/database.sqlite | Out-Null
}
```

Bash:

```bash
test -f database/database.sqlite || touch database/database.sqlite
```

El archivo SQLite está excluido de Git. La configuración de ejemplo usa también la base de datos para sesión, caché y cola, por lo que deben ejecutarse las migraciones.

### Gemini

1. Crea una API Key desde Google AI Studio.
2. Asigna el valor a `GEMINI_API_KEY` en tu `.env` local.
3. Deja `GEMINI_MODEL` con el modelo configurado o reemplázalo por un modelo habilitado para tu proyecto de Google.
4. Verifica que PHP pueda conectarse por HTTPS y validar certificados TLS. No desactives esa validación. Si PHP informa `cURL error 60`, configura un bundle CA confiable para cURL/OpenSSL en el entorno PHP.

Gemini se invoca desde el servidor: la clave no se expone al navegador. Las pruebas usan HTTP fake y no consumen cuota.

### Acceso del agente

Define `CHAT_AGENT_ACCESS_KEY` en `.env` con un secreto largo, no reutilizado y diferente de la API Key. Abre `/chat/agent/login`, escribe un nombre visible y esa clave. La aplicación valida la clave y conserva el acceso mediante la sesión del navegador.

Los agentes no tienen cuentas individuales ni roles. La disponibilidad se renueva mientras el panel detecta actividad reciente; tras dejar de renovarse, caduca y las conversaciones asignadas pueden volver a atención IA.

## Migraciones

Desde la raíz del proyecto, ejecuta:

```bash
php artisan migrate
```

Esto crea las tablas de tickets, historial de estados, conversaciones y mensajes, además de las tablas de soporte de Laravel para la configuración de sesión/caché/cola. No crea datos de demostración.

## Ejecución local

Compila los assets e inicia los procesos de desarrollo en terminales separadas:

```bash
npm run build
```

Terminal 1:

```bash
php artisan serve
```

Terminal 2:

```bash
npm run dev
```

Abre `http://127.0.0.1:8000`. Las rutas útiles son:

| Ruta | Uso |
| --- | --- |
| `/chat/agent/login` | Acceso compartido del agente |
| `/tickets` | Listado y gestión de tickets; requiere sesión de agente |
| `/chat` | Historial de chat del navegador actual |
| `/chat/new` | Inicio de una conversación pública |

La ruta `/` sigue mostrando la página de bienvenida estándar de Laravel. Las rutas del chat para usuarios no requieren login.

## Ejemplos prácticos

### 1. Crear y actualizar un ticket

1. Inicia sesión como agente en `/chat/agent/login` usando el secreto configurado en `CHAT_AGENT_ACCESS_KEY`.
2. Abre `/tickets` y selecciona crear ticket.
3. Completa título, descripción, categoría y solicitante. El responsable se puede indicar como texto y es opcional; elige prioridad.
4. Guarda el ticket y abre su detalle.
5. Para cambiar el estado, edita el ticket y selecciona el siguiente estado permitido. El historial registra el estado anterior, el nuevo y la fecha.
6. En el listado puedes combinar los filtros de estado y categoría. Solo los tickets cerrados ofrecen eliminación.

También puedes abrir el listado filtrado con parámetros, por ejemplo:

```text
/tickets?status=Abierto&category=Acceso
```

### 2. Usar el asistente Gemini en un ticket

1. Con la sesión de agente iniciada, abre `/tickets/create`.
2. Escribe un título y una descripción y solicita sugerencias.
3. Revisa la categoría, prioridad y redacción propuestas. Elige aplicarlas o continúa con tus datos antes de guardar.
4. Abre el detalle del ticket y espera el análisis de sentimiento, tono recomendado y solución inicial.
5. Escribe una pregunta sobre el contexto del ticket y consulta a Gemini desde el mismo panel.

Se necesita `GEMINI_API_KEY` y acceso HTTPS válido desde PHP. Si la API no está disponible, la interfaz informa el error y no presenta una respuesta simulada.

### 3. Atender una conversación de chat

1. En un navegador de usuario, abre `/chat/new` y envía una consulta. No requiere login.
2. Si el agente está disponible, la conversación se asigna a su nombre. Si no hay agente disponible, se solicita una respuesta automática a Gemini.
3. En otro navegador, inicia sesión como agente en `/chat/agent/login` y abre el panel de conversaciones activas.
4. Abre la conversación y responde como agente. La vista de conversación consulta mensajes nuevos periódicamente sin recargar.
5. Para pedir ayuda a Gemini, pulsa **Sugerir respuesta con Gemini**. Revisa el borrador y envíalo manualmente si corresponde.
6. Pulsa **Cerrar conversación** para finalizarla. El historial permanece guardado y el chat bloquea mensajes nuevos.

La vista de conversación actualiza mensajes por polling HTTP cada tres segundos; no es una conexión WebSocket. En el panel del agente, el latido de disponibilidad se envía cada 20 segundos y también devuelve el listado vigente de conversaciones activas. JavaScript reemplaza el contenido del listado con cada respuesta, por lo que las nuevas aparecen sin recargar, las cerradas desaparecen y no se duplican.

## Pruebas automatizadas

Ejecuta todos los casos con:

```bash
php artisan test
```

Las pruebas cubren filtros, transiciones e historial de tickets, eliminación restringida, rutas protegidas, asistencia Gemini, persistencia y privacidad del chat, asignación de agentes, polling, cierre e historial. PHPUnit usa SQLite en memoria según `phpunit.xml`; las llamadas de prueba a Gemini se simulan con HTTP fake.

## Seguridad y limitaciones conocidas

- Mantén `.env` fuera de Git y genera una `APP_KEY` distinta para cada entorno.
- No expongas `GEMINI_API_KEY` al cliente. Usa HTTPS y almacena las credenciales en el entorno del servidor.
- Las rutas de tickets y del asistente Gemini están protegidas por el middleware del panel de agente. El chat de usuarios permanece público y asocia las conversaciones a un token de sesión cuyo hash se guarda en base de datos.
- El agente se autentica mediante una clave compartida y sesión; no hay identidades, permisos por rol ni auditoría individual.
- El historial de chat se asocia a la sesión del navegador, no a una cuenta de usuario.
- El polling evita recargas, pero no ofrece entrega push inmediata ni WebSockets. Los mensajes pueden tardar hasta tres segundos en aparecer y el listado del agente hasta el siguiente latido (20 segundos).
- SQLite está previsto para desarrollo local. PostgreSQL aún no está configurado ni validado para producción.
- No hay despliegue ni URL de producción. Antes de publicar, configura base de datos administrada, HTTPS, `APP_DEBUG=false`, secretos del entorno, respaldos y monitoreo.

## Estado
