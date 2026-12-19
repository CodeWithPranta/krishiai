/**
 * Generate the Laravel location seeder dataset from the open-source
 * `bangladesh-location-data` package (MIT).
 *
 * The package ships Division -> District -> Upazila -> Union in English and
 * Bangla. This script pairs both languages by their official codes, applies
 * the government-standard English spellings, and writes the compact tree the
 * API seeder imports.
 *
 * Usage: npm run locations
 */
import { mkdirSync, writeFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const require = createRequire(import.meta.url)
const english = require('bangladesh-location-data/english.json')
const bangla = require('bangladesh-location-data/bangla.json')

const webRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
const outputPath = path.resolve(
  webRoot,
  '..',
  'krishiai-api',
  'database',
  'seeders',
  'data',
  'bangladesh-locations.json',
)

/**
 * English spellings officially updated by the Bangladesh government. The
 * dataset still carries some of the older transliterations.
 */
const RENAMES = [
  [/\bBarisal\b/g, 'Barishal'],
  [/\bBogra\b/g, 'Bogura'],
  [/\bChattagram\b/g, 'Chattogram'],
  [/\bChittagong\b/g, 'Chattogram'],
  [/\bComilla\b/g, 'Cumilla'],
  [/\bJessore\b/g, 'Jashore'],
  [/\bCoxsbazar\b/g, "Cox's Bazar"],
  [/\bJhalokati\b/g, 'Jhalakathi'],
]

const canonical = (value) => {
  let name = String(value)

  for (const [pattern, replacement] of RENAMES) {
    name = name.replace(pattern, replacement)
  }

  return name
}

const byCode = (list) =>
  new Map(list.map((entry) => [String(entry.value), entry.title]))

const banglaDivisions = byCode(bangla.divisions_bn)
const banglaDistricts = Object.fromEntries(
  Object.entries(bangla.districts_bn).map(([parent, list]) => [parent, byCode(list)]),
)
const banglaUpazilas = Object.fromEntries(
  Object.entries(bangla.upazilas_bn).map(([parent, list]) => [parent, byCode(list)]),
)
const banglaUnions = Object.fromEntries(
  Object.entries(bangla.unions_bn).map(([parent, list]) => [parent, byCode(list)]),
)

const banglaName = (lookup, parent, code) =>
  lookup?.[parent]?.get(String(code)) ?? null

const sorted = (list) =>
  [...list].sort((a, b) => canonical(a.title).localeCompare(canonical(b.title), 'en'))

/**
 * Convert a coded list into `{ en, bn }` entries, dropping exact duplicates.
 */
const entries = (list, lookup, parent) => {
  const seen = new Set()
  const result = []

  for (const item of sorted(list ?? [])) {
    const en = canonical(item.title)
    const bn = banglaName(lookup, parent, item.value) ?? en
    const key = `${en}\u0000${bn}`

    if (seen.has(key)) {
      continue
    }

    seen.add(key)
    result.push({ en, bn })
  }

  return result
}

const tree = []
const counts = { divisions: 0, districts: 0, upazilas: 0, unions: 0 }

for (const division of sorted(english.divisions_en)) {
  const districts = []

  for (const district of sorted(english.districts_en[division.value] ?? [])) {
    const upazilas = []

    for (const upazila of sorted(english.upazilas_en[district.value] ?? [])) {
      const unions = entries(english.unions_en[upazila.value], banglaUnions, upazila.value)

      counts.unions += unions.length
      upazilas.push({
        en: canonical(upazila.title),
        bn: banglaName(banglaUpazilas, district.value, upazila.value) ?? canonical(upazila.title),
        unions,
      })
      counts.upazilas++
    }

    districts.push({
      en: canonical(district.title),
      bn: banglaName(banglaDistricts, division.value, district.value) ?? canonical(district.title),
      upazilas,
    })
    counts.districts++
  }

  tree.push({
    en: canonical(division.title),
    bn: banglaDivisions.get(String(division.value)) ?? canonical(division.title),
    districts,
  })
  counts.divisions++
}

mkdirSync(path.dirname(outputPath), { recursive: true })
writeFileSync(outputPath, JSON.stringify(tree), 'utf8')

console.log(
  `Wrote ${counts.divisions} divisions, ${counts.districts} districts, ${counts.upazilas} upazilas and ${counts.unions} unions to ${outputPath}`,
)
