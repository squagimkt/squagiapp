// Reusable phone formatter for display
export function formatPhone(value: string | null | undefined): string {
  if (!value) return ''
  const digits = String(value).replace(/\D/g, '')
  if (!digits) return ''

  // Area code
  if (digits.length <= 2) {
    return `(${digits}`
  }

  const area = digits.slice(0, 2)
  // If 11 digits -> (99) 99999-9999
  if (digits.length === 11) {
    const part1 = digits.slice(2, 7) // 5
    const part2 = digits.slice(7) // 4
    return `(${area}) ${part1}-${part2}`
  }

  // Default: format as (99) 9999-9999 (handles 10 digits and shorter)
  const rest = digits.slice(2)
  if (rest.length <= 4) return `(${area}) ${rest}`
  const part1 = rest.slice(0, 4)
  const part2 = rest.slice(4)
  return `(${area}) ${part1}-${part2}`
}

// Convenience: exported default for older imports
export default formatPhone
