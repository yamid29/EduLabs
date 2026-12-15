# EduLabs Help Desk

EduLabs es una aplicación web de soporte técnico que reúne tickets, asistencia con Gemini y conversaciones entre usuarios y agentes. Busca centralizar las solicitudes, darles seguimiento y conservar el historial de atención para reducir la dispersión de información en correos y mensajes separados.

EduLabs está publicado en Render. Los enlaces de acceso se encuentran en la sección Estado del proyecto.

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

## Manual de usuario (resumen)

El manual completo está disponible en [Manual de usuario de EduLabs (PDF)](documentacion/Manual%20de%20Usuario%20EduLabs.pdf). A continuación se resume cómo utilizar los tres módulos.

### Tickets para el personal de soporte

El módulo de tickets está destinado al personal encargado de soporte; no es una sección pública.

1. Abre [el módulo de tickets](https://edulabs-by4f.onrender.com/tickets). Si no has iniciado sesión como agente, el sistema mostrará el acceso de agentes.
2. Ingresa el nombre que te identificará en el panel y la clave compartida configurada para el equipo. Después de validar el acceso, volverás a la página solicitada y podrás gestionar tickets.
3. Selecciona **Crear ticket**. Completa título, descripción, categoría, nombre del solicitante y, si corresponde, persona asignada. La fecha de creación se registra automáticamente.
4. Al guardar, el ticket abre su detalle y también aparece en el listado. Desde el listado puedes filtrar por estado y categoría. En el detalle puedes revisar la información y el historial.
5. Los estados avanzan en este orden: **Abierto → En Progreso → Resuelto → Cerrado**. Solo los tickets en estado **Cerrado** pueden eliminarse.

### Asistente de IA para tickets

1. En el formulario de creación, escribe el título y la descripción y selecciona **Generar sugerencias**.
2. Revisa la categoría y prioridad sugeridas, junto con las propuestas de redacción. Puedes aplicarlas al formulario o ignorarlas antes de guardar.
3. En el detalle de un ticket, consulta el análisis de sentimiento, el tono recomendado y una posible solución. También puedes enviar una pregunta sobre ese ticket.
4. Las respuestas se solicitan a Gemini desde el servidor. Se requiere configurar `GEMINI_API_KEY`; si el servicio falla, la aplicación informa el error sin generar una respuesta simulada.

### Chat de soporte

1. El usuario abre [el chat](https://edulabs-by4f.onrender.com/chat) y selecciona iniciar una conversación. El chat público no requiere iniciar sesión.
2. Si un agente está disponible, puede tomar y atender la conversación. Cuando no hay agente disponible, el sistema solicita atención automática a Gemini.
3. El agente entra al panel con su nombre visible y la clave compartida, abre una conversación y responde. Puede pedir a Gemini un borrador y revisarlo antes de enviarlo.
4. Al cerrar la conversación, los mensajes se conservan y no se aceptan nuevos envíos.
5. Los mensajes nuevos se consultan periódicamente mediante polling HTTP cada tres segundos; el chat no utiliza WebSockets.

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
- La aplicación está publicada en Render. Mantén `APP_DEBUG=false`, configura las credenciales exclusivamente en el entorno del servidor y conserva respaldos y monitoreo.

## Estado del proyecto

EduLabs está disponible en Render:
### Disponibilidad del plan gratuito

La aplicación utiliza el plan gratuito de Render. Tras aproximadamente 15 minutos de inactividad, Render puede suspender la instancia. Una solicitud posterior hace que el servicio vuelva a iniciarse, lo que puede producir una demora inicial de alrededor de 30 a 60 segundos o incluso más. Esta espera suele corresponder al comportamiento del alojamiento gratuito y no necesariamente indica un problema de EduLabs. Los tiempos son aproximados y pueden variar; no son una garantía exacta.

- Aplicación: [https://edulabs-by4f.onrender.com](https://edulabs-by4f.onrender.com)
- Chat: [https://edulabs-by4f.onrender.com/chat](https://edulabs-by4f.onrender.com/chat)
- Módulo de tickets: [https://edulabs-by4f.onrender.com/tickets](https://edulabs-by4f.onrender.com/tickets)

El acceso al módulo de tickets solicita autenticación de agente mediante el nombre visible y la clave compartida. El módulo está destinado al personal de soporte, no al público general.
