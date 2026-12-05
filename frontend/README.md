# Libreta — Front-End (Vue 3)

SPA en **Vue 3** (Composition API + `<script setup>`), **Vue Router**, **Pinia** y **Fetch API**,
con CSS propio organizado por secciones. Toda la información viene del API PHP; la URL del API se lee
**sólo** de `public/config.json`.

## Estructura

```
frontend/
├── public/
│   ├── config.json            ← ÚNICO lugar con la URL del API
│   ├── favicon.ico / favicon.svg
├── scripts/postbuild.js       genera dist/404.html y dist/.nojekyll para GitHub Pages
├── .github/workflows/deploy.yml   despliegue automático a GitHub Pages
├── src/
│   ├── assets/css/            main · components · layout · home · auth · dashboard · contacts · profile
│   ├── components/            Navbar · Sidebar · ContactCard · ContactForm · ConfirmDialog · LoadingSpinner
│   │                          NotificationToast · ImagePicker · UserAvatar · AppIcon
│   ├── config/api.js          getApiUrl(): lee config.json (con caché) · resolveAssetUrl()
│   ├── router/index.js        rutas + protección
│   ├── services/              api.js (HTTP centralizado) · authService.js · contactService.js
│   ├── stores/                auth.js · contacts.js · notifications.js
│   ├── utils/                 format.js · storage.js · validators.js
│   ├── views/                 Home · Login · Register · Contacts · ContactDetail · CreateContact · EditContact · Profile
│   ├── App.vue
│   └── main.js
├── index.html · package.json · vite.config.js
```

## Rutas

| Ruta | Vista | Acceso |
|---|---|---|
| `/` | Página principal | pública |
| `/login` | Inicio de sesión | sólo sin sesión |
| `/registro` | Registro | sólo sin sesión |
| `/agenda` | Lista de contactos + estadísticas | protegida |
| `/agenda/crear` | Crear contacto | protegida |
| `/agenda/:id` | Detalle del contacto | protegida |
| `/agenda/:id/editar` | Editar contacto | protegida |
| `/perfil` | Perfil | protegida |

Sin sesión, una ruta protegida redirige a `/login?redirect=…`. Si el API responde 401 (token
inválido/expirado) se cierra la sesión local, aparece un aviso y se vuelve al login.

---

## 1. Requisitos

- Node.js 18 o superior (recomendado 20+) y npm.
- Un Back-End compatible con el contrato (el de `../backend` o el de otro equipo).

## 2. Instalación y comandos

```bash
cd frontend
npm install
npm run dev       # desarrollo en http://localhost:5173
npm run build     # genera dist/ (incluye 404.html y .nojekyll)
npm run preview   # sirve dist/ en http://localhost:4173/proyecto-5-agenda-contactos/
```

## 3. Configurar `config.json`

`public/config.json`:

```json
{
    "API_URL": "https://hitman.alwaysdata.net/api"
}
```

> **Entrega:** debe apuntar a tu hosting público (HTTPS). Para probar en tu PC con el API local
> pon temporalmente `"http://localhost:8080/api"` y **vuelve a cambiarlo antes de hacer commit**.

- Sin `/` final (si lo pones se elimina automáticamente).
- Para producción usa la URL HTTPS del hosting, p. ej. `"https://hitman.alwaysdata.net/api"`.
- Se descarga con `cache: 'no-store'`, así que al recargar siempre se usa la versión actual.

## 4. Ejecución local completa

```bash
# terminal 1: API
cd backend && php -S localhost:8080

# terminal 2: Front-End
cd frontend && npm run dev
```

Abre http://localhost:5173 e inicia sesión con **admin / 123456** o crea una cuenta.

## 5. Cambiar de Back-End **sin recompilar**

1. Edita **sólo** `config.json`:
   - en desarrollo: `public/config.json`;
   - en un build: `dist/config.json`;
   - en GitHub Pages: edita `config.json` en la rama/carpeta publicada (o `public/config.json` y deja
     que el *workflow* publique; el archivo se copia tal cual, el código no cambia).
2. Recarga el navegador. Si tenías sesión en el servidor anterior, cierra sesión e inicia en el nuevo
   (los tokens de un servidor no sirven en otro).

No se usan variables de entorno de compilación ni la URL aparece en ningún componente o servicio.

## 6. Publicar en GitHub Pages

### a) Ajusta la ruta base

En `vite.config.js`, `GITHUB_PAGES_BASE` debe coincidir con el nombre del repositorio:

```js
const GITHUB_PAGES_BASE = '/proyecto-5-agenda-contactos/'   // repo "proyecto-5-agenda-contactos"
// Si el repo se llama TU-USUARIO.github.io usa '/'
```

### b) Opción recomendada: GitHub Actions (automático)

1. Crea el repositorio y sube **el contenido de `frontend/`** a la raíz del repo (rama `main`).
   ```bash
   cd frontend
   git init && git add . && git commit -m "Agenda de contactos"
   git branch -M main
   git remote add origin https://github.com/HitmanII1234/proyecto-5-agenda-contactos.git
   git push -u origin main
   ```
2. En GitHub: **Settings → Pages → Build and deployment → Source: GitHub Actions**.
3. Cada `push` a `main` ejecuta `.github/workflows/deploy.yml` y publica en
   `https://hitmanii1234.github.io/proyecto-5-agenda-contactos/`.

### c) Opción manual (rama `gh-pages`)

```bash
npm run build
npx gh-pages -d dist --dotfiles     # publica dist/ en la rama gh-pages
```

Luego **Settings → Pages → Source: Deploy from a branch → `gh-pages` / root**.

### d) Rutas SPA y config.json en producción

- `postbuild.js` copia `index.html` a `404.html`: abrir o recargar `/proyecto-5-agenda-contactos/perfil` funciona.
- `config.json` se lee desde `import.meta.env.BASE_URL`, es decir
  `https://hitmanii1234.github.io/proyecto-5-agenda-contactos/config.json`. Ábrelo en el navegador para verificar
  que se publicó.
- Recuerda agregar `https://hitmanii1234.github.io` al CORS del Back-End (`backend/api/config/cors.php`).

## 7. Detalles de implementación

- **Servicio HTTP** (`services/api.js`): una sola función `request()` para GET/POST; agrega
  `Authorization: Bearer`, envía JSON con `Content-Type: application/json` y `FormData` **sin**
  Content-Type manual (Fetch genera el *boundary*), detecta errores HTTP y `success: false`, tolera BOM
  o espacios antes del JSON y traduce los errores a mensajes en español.
- **Pinia** (`stores/auth.js`): token, usuario, `isAuthenticated`, login, registro, logout, perfil,
  edición; persiste en `localStorage` y valida el token al recargar.
- **Validaciones** locales en todos los formularios (errores junto al campo); el API vuelve a validar.
- **Estados**: skeletons de carga, error con reintento, agenda vacía, sin resultados, éxito con
  notificaciones (toasts) y aviso de sesión expirada. Sin `alert()`/`confirm()` nativos.
- **Diseño**: responsive (escritorio, tableta y móvil), índice alfabético tipo agenda, vista en
  tarjetas o lista, búsqueda, orden y filtros.
