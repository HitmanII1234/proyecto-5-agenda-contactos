/**
 * Prepara dist/ para GitHub Pages:
 *  - 404.html = copia de index.html → las rutas como /agenda o /perfil
 *    funcionan al recargar o al abrirlas directamente.
 *  - .nojekyll → GitHub Pages sirve los archivos tal cual.
 */
import { copyFileSync, existsSync, writeFileSync } from 'node:fs'
import { resolve } from 'node:path'

const dist = resolve(process.cwd(), 'dist')
const index = resolve(dist, 'index.html')

if (!existsSync(index)) {
  console.error('No se encontró dist/index.html. Ejecuta primero "vite build".')
  process.exit(1)
}

copyFileSync(index, resolve(dist, '404.html'))
writeFileSync(resolve(dist, '.nojekyll'), '')

if (!existsSync(resolve(dist, 'config.json'))) {
  console.warn('Advertencia: dist/config.json no existe. Revisa public/config.json.')
}

console.log('✔ dist/404.html y dist/.nojekyll generados para GitHub Pages')
