import { createHash } from 'node:crypto'
import { existsSync, readFileSync, writeFileSync } from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

/**
 * Post-build step:
 * - inline the single built stylesheet into dist/index.html so CSS no longer
 *   blocks the first render;
 * - update the service worker precache revision for index.html so the new
 *   shell is picked up on the next visit.
 *
 * Run automatically by `npm run build`.
 */
const webRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
const distDir = path.join(webRoot, 'dist')
const indexPath = path.join(distDir, 'index.html')
const swPath = path.join(distDir, 'sw.js')

if (!existsSync(indexPath)) {
  throw new Error('dist/index.html not found. Run vite build first.')
}

const styleTagPattern =
  /<link\b[^>]*\brel="stylesheet"[^>]*\bhref="\/assets\/([^"]+\.css)"[^>]*>\s*/i

const originalHtml = readFileSync(indexPath, 'utf8')
const styleMatch = originalHtml.match(styleTagPattern)
let outputHtml = originalHtml

if (styleMatch) {
  const cssPath = path.join(distDir, 'assets', styleMatch[1])

  if (!existsSync(cssPath)) {
    throw new Error(`Built stylesheet not found: ${styleMatch[1]}`)
  }

  const css = readFileSync(cssPath, 'utf8')

  if (/<\/style/i.test(css)) {
    throw new Error('Built stylesheet contains a closing style tag')
  }

  outputHtml = originalHtml.replace(
    styleTagPattern,
    () => `<style>${css}</style>\n    `,
  )
  writeFileSync(indexPath, outputHtml, 'utf8')
  console.log(`Inlined CSS (${Math.round(css.length / 1024)} KiB) into dist/index.html`)
} else if (
  /<link\b[^>]*\brel="stylesheet"[^>]*\bhref="\/assets\/[^"]+\.css"[^>]*>/i.test(
    originalHtml,
  )
) {
  throw new Error(
    'A built stylesheet was found in dist/index.html but could not be inlined',
  )
} else {
  console.log('No external stylesheet found in dist/index.html; skipping CSS inline')
}

if (existsSync(swPath)) {
  const revision = createHash('md5').update(outputHtml).digest('hex')
  const sw = readFileSync(swPath, 'utf8')
  const patchedSw = sw.replace(
    /(\{url:"index\.html",revision:")[^"]+("\})/,
    `$1${revision}$2`,
  )

  if (patchedSw === sw && !sw.includes(`{url:"index.html",revision:"${revision}"}`)) {
    throw new Error('Could not update the index.html precache revision in dist/sw.js')
  }

  if (patchedSw !== sw) {
    writeFileSync(swPath, patchedSw, 'utf8')
    console.log(`Updated Service Worker precache revision (${revision})`)
  }
}
