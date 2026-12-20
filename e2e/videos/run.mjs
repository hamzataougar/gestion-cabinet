// Usage : node videos/run.mjs [numéros…]   ex. node videos/run.mjs 01 03
import { readdirSync } from 'node:fs'
const dir = new URL('.', import.meta.url).pathname
const only = process.argv.slice(2)
const files = readdirSync(dir).filter((f) => /^\d\d-.*\.mjs$/.test(f) && (!only.length || only.some((o) => f.startsWith(o)))).sort()
let ok = true
for (const f of files) ok = (await (await import(dir + f)).default()) && ok
process.exit(ok ? 0 : 1)
