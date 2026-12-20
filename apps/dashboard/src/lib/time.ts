/** Saisie d'heure tolérante, toujours en 24 h : « 9 », « 930 », « 9h30 », « 09:30 » → « 09:30 ». */
export function parseTime(v: string): string | null {
  const parts = v.trim().split(/[:hH.\s]+/).filter(Boolean)
  let h: number, m: number
  if (parts.length >= 2) [h, m] = [Number(parts[0]), Number(parts[1])]
  else if (/^\d{1,2}$/.test(parts[0] ?? '')) [h, m] = [Number(parts[0]), 0]
  else if (/^\d{3,4}$/.test(parts[0] ?? '')) [h, m] = [Number(parts[0].slice(0, -2)), Number(parts[0].slice(-2))]
  else return null
  if (!(h >= 0 && h <= 23 && m >= 0 && m <= 59)) return null
  return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`
}
