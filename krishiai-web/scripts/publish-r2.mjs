import { createHash, createHmac } from 'node:crypto'
import { existsSync, readFileSync, readdirSync, writeFileSync } from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { brotliCompress, constants as zlibConstants } from 'node:zlib'
import { promisify } from 'node:util'

const webRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
const distDir = path.join(webRoot, 'dist')
const assetsDir = path.join(distDir, 'assets')
const indexPath = path.join(distDir, 'index.html')
const swPath = path.join(distDir, 'sw.js')
const apiEnvPath = path.resolve(webRoot, '..', 'krishiai-api', '.env')

const parseEnvFile = (file) => {
  if (!existsSync(file)) {
    return {}
  }

  const values = {}

  for (const rawLine of readFileSync(file, 'utf8').split(/\r?\n/)) {
    const line = rawLine.trim()

    if (!line || line.startsWith('#')) {
      continue
    }

    const eq = line.indexOf('=')

    if (eq === -1) {
      continue
    }

    const key = line.slice(0, eq).trim()
    let value = line.slice(eq + 1).trim()

    if (
      (value.startsWith('"') && value.endsWith('"')) ||
      (value.startsWith("'") && value.endsWith("'"))
    ) {
      value = value.slice(1, -1)
    }

    values[key] = value
  }

  return values
}

const env = { ...parseEnvFile(apiEnvPath), ...process.env }
const endpointUrl = new URL(
  (env.R2_ENDPOINT || env.AWS_ENDPOINT || '').replace(/\/+$/, ''),
)
const bucket = env.R2_BUCKET || env.AWS_BUCKET
const accessKeyId = env.R2_ACCESS_KEY_ID || env.AWS_ACCESS_KEY_ID
const secretAccessKey = env.R2_SECRET_ACCESS_KEY || env.AWS_SECRET_ACCESS_KEY
const region = env.AWS_DEFAULT_REGION || 'auto'
const publicBase = (env.R2_PUBLIC_BASE || env.AWS_URL || '').replace(/\/+$/, '')

if (
  !endpointUrl.host ||
  !bucket ||
  !accessKeyId ||
  !secretAccessKey ||
  !publicBase
) {
  throw new Error(
    'R2 configuration is missing. Set AWS_ENDPOINT, AWS_BUCKET, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY and AWS_URL (or R2_* equivalents).',
  )
}

const assetPrefix = 'web/assets'
const assetBaseUrl = `${publicBase}/${assetPrefix}`

const sha256Hex = (data) => createHash('sha256').update(data).digest('hex')
const hmac = (key, data) => createHmac('sha256', key).update(data).digest()
const rfc3986 = (value) =>
  encodeURIComponent(value).replace(
    /[!'()*]/g,
    (character) =>
      `%${character.charCodeAt(0).toString(16).toUpperCase()}`,
  )

const brotli = promisify(brotliCompress)
const compressBr = (buffer, quality) =>
  brotli(buffer, {
    params: {
      [zlibConstants.BROTLI_PARAM_QUALITY]: quality,
      [zlibConstants.BROTLI_PARAM_SIZE_HINT]: buffer.length,
    },
  })

const putObject = async (key, body, headers) => {
  const canonicalUri =
    '/' +
    [bucket, ...key.split('/')].map(rfc3986).join('/')
  const now = new Date()
  const amzDate = now.toISOString().replace(/[:-]|\.\d{3}/g, '')
  const dateStamp = amzDate.slice(0, 8)
  const signedHeaderMap = {
    'cache-control': headers['Cache-Control'],
    'content-type': headers['Content-Type'],
    host: endpointUrl.host,
    'x-amz-content-sha256': sha256Hex(body),
    'x-amz-date': amzDate,
  }

  if (headers['Content-Encoding']) {
    signedHeaderMap['content-encoding'] = headers['Content-Encoding']
  }

  const headerNames = Object.keys(signedHeaderMap).sort()
  const canonicalHeaders = headerNames
    .map(
      (name) =>
        `${name}:${String(signedHeaderMap[name]).trim().replace(/\s+/g, ' ')}\n`,
    )
    .join('')
  const signedHeaders = headerNames.join(';')
  const canonicalRequest = [
    'PUT',
    canonicalUri,
    '',
    canonicalHeaders,
    signedHeaders,
    signedHeaderMap['x-amz-content-sha256'],
  ].join('\n')
  const scope = `${dateStamp}/${region}/s3/aws4_request`
  const stringToSign = [
    'AWS4-HMAC-SHA256',
    amzDate,
    scope,
    sha256Hex(canonicalRequest),
  ].join('\n')
  const signingKey = hmac(
    hmac(
      hmac(hmac(`AWS4${secretAccessKey}`, dateStamp), region),
      's3',
    ),
    'aws4_request',
  )
  const signature = createHmac('sha256', signingKey)
    .update(stringToSign)
    .digest('hex')
  const authorization = `AWS4-HMAC-SHA256 Credential=${accessKeyId}/${scope}, SignedHeaders=${signedHeaders}, Signature=${signature}`
  const url = `${endpointUrl.origin}/${bucket}/${key
    .split('/')
    .map(rfc3986)
    .join('/')}`
  const response = await fetch(url, {
    method: 'PUT',
    headers: {
      ...headers,
      'x-amz-content-sha256': signedHeaderMap['x-amz-content-sha256'],
      'x-amz-date': amzDate,
      Authorization: authorization,
    },
    body,
  })

  if (!response.ok) {
    const text = await response.text().catch(() => '')

    throw new Error(
      `R2 PUT ${key} failed (${response.status}): ${text.slice(0, 300)}`,
    )
  }
}

const remoteExists = async (key) => {
  try {
    const response = await fetch(`${publicBase}/${key}`, { method: 'HEAD' })

    return response.ok
  } catch {
    return false
  }
}

const rewriteAssetRefs = (text) =>
  text.split('/assets/').join(`${assetBaseUrl}/`)

const contentTypes = {
  '.js': 'application/javascript; charset=utf-8',
  '.wasm': 'application/wasm',
}

const html = readFileSync(indexPath, 'utf8')
const scriptTagPattern =
  /<script\b[^>]*\btype="module"[^>]*\bsrc="\/assets\/([^"]+\.js)"[^>]*><\/script>/
const styleTagPattern =
  /<link\b[^>]*\brel="stylesheet"[^>]*\bhref="\/assets\/([^"]+\.css)"[^>]*>/
const scriptMatch = html.match(scriptTagPattern)
const styleMatch = html.match(styleTagPattern)

if (!scriptMatch || !styleMatch) {
  throw new Error('Could not find the built app script and stylesheet in dist/index.html')
}

const appFile = scriptMatch[1]
const cssFile = styleMatch[1]
const cssPath = path.join(assetsDir, cssFile)

if (!existsSync(cssPath)) {
  throw new Error(`Built stylesheet not found: ${cssFile}`)
}

const css = rewriteAssetRefs(readFileSync(cssPath, 'utf8'))

const uploaded = []

for (const fileName of readdirSync(assetsDir).sort()) {
  if (fileName.endsWith('.css')) {
    continue
  }

  const filePath = path.join(assetsDir, fileName)
  const extension = path.extname(fileName).toLowerCase()

  if (!contentTypes[extension]) {
    continue
  }

  const key = `${assetPrefix}/${fileName}`

  if (await remoteExists(key)) {
    uploaded.push(`${fileName} (already on R2)`)
    continue
  }

  let source = readFileSync(filePath)

  if (extension === '.js') {
    source = Buffer.from(rewriteAssetRefs(source.toString('utf8')), 'utf8')
  }

  const quality = extension === '.js' ? 11 : 10
  const compressed = await compressBr(source, quality)
  const body = compressed.length < source.length ? compressed : source
  const encoding = body === source ? undefined : 'br'
  const headers = {
    'Cache-Control': 'public, max-age=31536000, immutable',
    'Content-Type': contentTypes[extension],
  }

  if (encoding) {
    headers['Content-Encoding'] = encoding
  }

  await putObject(key, body, headers)

  uploaded.push(
    `${fileName} ${Math.round(source.length / 1024)} KiB -> ${Math.round(body.length / 1024)} KiB${encoding ? ` (${encoding})` : ''}`,
  )
}

const assetInjection = [
  `<link rel="preconnect" href="${publicBase}" />`,
  `<script defer src="${assetBaseUrl}/${appFile}"></script>`,
].join('\n    ')

let outputHtml = html
  .replace(scriptTagPattern, '')
  .replace(styleTagPattern, () => `<style>${css}</style>`)
  .replace('<!-- krishiai:assets -->', assetInjection)

outputHtml = outputHtml.replace(
  /<link\b[^>]*\brel="modulepreload"[^>]*>/g,
  '',
)

if (/(?:src|href)="\/assets\/|url\(\/assets\//.test(outputHtml)) {
  throw new Error('dist/index.html still references /assets/ after publishing')
}

writeFileSync(indexPath, outputHtml, 'utf8')

const revision = createHash('md5').update(outputHtml).digest('hex')
const sw = readFileSync(swPath, 'utf8')
const patchedSw = sw.replace(
  /(\{url:"index\.html",revision:")[^"]+("\})/,
  `$1${revision}$2`,
)

if (patchedSw === sw) {
  throw new Error(
    'Could not update the index.html precache revision in dist/sw.js',
  )
}

writeFileSync(swPath, patchedSw, 'utf8')

console.log(`Published ${uploaded.length} asset(s) to ${assetBaseUrl}:`)
uploaded.forEach((entry) => console.log(`  - ${entry}`))
console.log(`Inlined CSS (${Math.round(css.length / 1024)} KiB) into dist/index.html`)
console.log(`Home script: ${assetBaseUrl}/${appFile}`)
