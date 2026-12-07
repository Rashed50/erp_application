// Whole-taka amount in words, Bangladeshi grouping (lakh, crore).
// Shared by the bill/invoice prints and the quotation print.

const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
    'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen']
const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety']

const belowThousand = (n) => {
    const words = []
    if (n >= 100) {
        words.push(`${ONES[Math.floor(n / 100)]} Hundred`)
        n %= 100
    }
    if (n >= 20) {
        words.push(TENS[Math.floor(n / 10)] + (n % 10 ? ` ${ONES[n % 10]}` : ''))
    } else if (n > 0) {
        words.push(ONES[n])
    }
    return words.join(' ')
}

export function amountInWords(value) {
    const amount = Math.round((Number(value) || 0) * 100) / 100
    let taka = Math.floor(amount)
    const paisa = Math.round((amount - taka) * 100)
    if (taka === 0 && paisa === 0) return 'Zero Taka Only'

    const parts = []
    for (const [size, name] of [[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']]) {
        if (taka >= size) {
            parts.push(`${belowThousand(Math.floor(taka / size))} ${name}`)
            taka %= size
        }
    }
    if (taka > 0) parts.push(belowThousand(taka))

    const takaWords = parts.length ? `${parts.join(' ')} Taka` : ''
    const paisaWords = paisa ? `${belowThousand(paisa)} Paisa` : ''
    return `${[takaWords, paisaWords].filter(Boolean).join(' and ')} Only`
}
