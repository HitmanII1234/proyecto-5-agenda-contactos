# Libreta · Agenda de Contactos (Full Stack)

Aplicación web de agenda de contactos con **Front-End Vue 3** desacoplado y **API PHP + MySQL/MariaDB**.
El Front-End lee la URL del API **exclusivamente** de `frontend/public/config.json`, así que puede
conectarse al Back-End de cualquier equipo que respete el contrato **sin recompilar**.

```
proyecto-5-agenda-contactos/
├── backend/     → API REST PHP 7.4+/8+ (PDO) + database.sql → AlwaysData / AwardSpace / Railway / Render
├── frontend/    → Vue 3 + Vite + Pinia + Vue Router           → GitHub Pages
└── README.md    → Documentación general del equipo
```

## Integrantes y Roles


| Integrante | Usuario de GitHub | Rol |
|---|---|---|
| *(Enrique Alejandro Alvarez Escobar)* | `@HitmanII1234` | *(data base/front end y back end)* |
| *(Jose Luis Goméz Gutierrez)* | `@kode` | *(Back end)* |
| *(Sergio Luna Anton)* | `@hownioni` | *(Front end)* |
- Instrucciones del API: [`backend/README.md`](backend/README.md)
- Instrucciones del Front-End: [`frontend/README.md`](frontend/README.md)

---

## 1. Arquitectura

```
 ┌────────────────────────┐   HTTPS + JSON / multipart    ┌──────────────────────────┐      PDO       ┌─────────────┐
 │ Front-End (GitHub Pages)│ ───────────────────────────▶ │ API PHP  /api/...         │ ─────────────▶ │ MySQL /     │
 │ Vue 3 · Pinia · Router  │  Authorization: Bearer TOKEN  │ auth/*  contactos/*       │  consultas     │ MariaDB     │
 │ lee /config.json        │ ◀─────────────────────────── │ config/ (cors, auth, db)  │  preparadas    │ usuarios    │
 └────────────────────────┘     { success, message, … }   │ uploads/usuarios|contactos│                │ contactos   │
                                                           └──────────────────────────┘                └─────────────┘
```

1. Al arrancar, el Front-End descarga `config.json` y obtiene `API_URL`.
2. Todas las peticiones pasan por un único servicio (`src/services/api.js`) que agrega
   `Authorization: Bearer TOKEN`, maneja JSON y `FormData` y traduce los errores.
3. El API valida el token (tabla `usuarios`, columnas `token` y `token_expiracion`), filtra **siempre**
   por el usuario autenticado y responde JSON con `success` y `message`.
4. Las fotos se guardan en `api/uploads/…` con nombre aleatorio; el API devuelve su **URL absoluta**.

Token propietario: `bin2hex(random_bytes(32))` (64 caracteres hexadecimales). **No JWT, no sesiones PHP.**

---

## 2. Contrato de comunicación

Base: `API_URL` (p. ej. `https://api-equipo1.alwaysdata.net/api`). Las rutas protegidas exigen `Authorization: Bearer TOKEN`.

| Método | Endpoint | Auth | Cuerpo | Respuesta exitosa (además de `success`, `message`) |
|---|---|---|---|---|
| POST | `auth/registrar.php` | — | multipart: `nombre_de_usuario`, `password`, `foto` (opcional) | `data` / `usuario` · **201** |
| POST | `auth/login.php` | — | JSON: `{ "nombre_de_usuario", "password" }` | `token`, `usuario { id, nombre_de_usuario, foto }` |
| GET | `auth/perfil.php` | ✔ | — | `data` / `usuario { id, nombre_de_usuario, foto, fecha_registro }` |
| POST | `auth/editar.php` | ✔ | multipart: `nombre_de_usuario`, `password` (opc), `foto` (opc) | `data` / `usuario` |
| POST | `auth/logout.php` | ✔ | `{}` (JSON) | — (el token queda invalidado) |
| GET | `contactos/listar.php` | ✔ | — | `data [ … ]`, `total`, `contactos [ … ]` |
| GET | `contactos/detalle.php?id=1` | ✔ | — | `data { … }` / `contacto { … }` |
| POST | `contactos/crear.php` | ✔ | multipart: `nombre`*, `apellido`, `telefono`*, `email`, `direccion`, `notas`, `foto`* | `data` / `contacto` · **201** |
| POST | `contactos/actualizar.php` | ✔ | multipart: `id`*, campos, `foto` (opcional: si no llega se conserva) | `data` / `contacto` |
| POST | `contactos/eliminar.php` | ✔ | JSON `{ "id": 1 }` (también acepta form-data o `?id=`) | `id` |

Objeto `contacto`: `id, usuario_id, nombre, apellido, telefono, email, direccion, notas, foto, fecha_creacion`.

Errores: `{ "success": false, "message": "Token inválido" }` con código HTTP apropiado
(400 datos inválidos · 401 token ausente/inválido/expirado · 404 no existe o es de otro usuario ·
405 método · 409 usuario duplicado · 413 imagen grande · 415 formato no permitido · 500 servidor).

### Tolerancia del Front-End con otros Back-Ends

Para conectarse a implementaciones de otros equipos, el Front-End:

- acepta la lista en `contactos`, `data` o `datos`, y el contacto en `contacto`, `data` o `datos`;
- acepta el usuario en `usuario`, `user` o `data`;
- acepta fotos como URL absoluta, ruta absoluta (`/api/uploads/…`) o relativa (`uploads/…`);
- trata como error cualquier respuesta con `success: false` o código HTTP ≥ 400 y muestra su `message`;
- envía el `id` de eliminación en el cuerpo JSON **y** en la URL.

---

## 3. Pruebas realizadas

| Prueba | Resultado |
|---|---|
| `backend/pruebas/pruebas_api.sh` (40 verificaciones: registro, login, token, perfil, CRUD, aislamiento entre usuarios, PHP disfrazado de JPG, CORS, logout) | 40/40 ✔ |
| Navegador sobre el *build* de producción: guardia de rutas, registro con foto, crear 4 contactos, búsqueda, recarga con sesión, editar conservando foto, eliminar con confirmación, perfil, móvil, logout | ✔ |
| Cambiar **sólo** `dist/config.json` a otro Back-End (otra base de datos) y recargar, sin recompilar | ✔ las peticiones y la foto fueron al nuevo servidor |

---

## 4. Lista de comprobación entre equipos

Úsala al conectar tu Front-End con el Back-End de otro equipo (o al revés). Puedes automatizar la
parte del API con `bash backend/pruebas/pruebas_api.sh https://api-equipo2.alwaysdata.net/api`.

**Configuración**
- [ ] `config.json` contiene `"API_URL"` sin `/` final y con `https://`.
- [ ] Al abrir `API_URL/auth/perfil.php` en el navegador responde JSON `401` (no HTML, no 404).
- [ ] El CORS del otro equipo permite el origen `https://TU-USUARIO.github.io` y el header `Authorization`.

**Autenticación**
- [ ] Registro con foto opcional → `success: true`.
- [ ] Login con JSON `{ nombre_de_usuario, password }` → `token` + `usuario`.
- [ ] El token es hexadecimal (no JWT) y se envía como `Authorization: Bearer …`.
- [ ] Perfil devuelve el usuario; sin token responde 401.
- [ ] Editar perfil cambia nombre/contraseña/foto.
- [ ] Logout → el mismo token después responde 401.

**Contactos**
- [ ] Listar devuelve sólo los contactos propios.
- [ ] Crear con `multipart/form-data` y foto → 201.
- [ ] Detalle con `?id=` devuelve el contacto.
- [ ] Actualizar sin foto conserva la anterior; con foto la reemplaza.
- [ ] Eliminar con confirmación.
- [ ] Con el token de otro usuario: detalle/editar/eliminar → 404.

**Imágenes**
- [ ] JPG, PNG y WEBP aceptados; otros formatos rechazados (415).
- [ ] La URL de la foto abre en el navegador.

**Front-End**
- [ ] Recargar `/agenda` mantiene la sesión.
- [ ] Rutas protegidas redirigen al login; tras token expirado aparece el aviso y vuelve al login.
- [ ] Se cambió de servidor editando sólo `config.json` y recargando.

---

## 5. Revisión final

- [x] Vue 3, `<script setup>`, Vue Router, Pinia, Fetch API.
- [x] Login, registro, token propietario guardado en Pinia (persistido en `localStorage`) y enviado en cada petición protegida.
- [x] Logout invalida el token en la base de datos.
- [x] Perfil y edición de perfil con foto.
- [x] CRUD completo; todas las consultas filtran por `usuario_id` del token.
- [x] Subida segura de imágenes (tipo real por contenido, 2 MB, nombre aleatorio, `uploads/` sin ejecución de PHP).
- [x] Validaciones en Front-End y Back-End.
- [x] CORS con preflight `OPTIONS`.
- [x] `public/config.json` como única fuente de la URL del API; cambio de servidor sin recompilar.
- [x] GitHub Pages: `base` de Vite, `404.html` para rutas SPA, `.nojekyll` y *workflow* de despliegue.
