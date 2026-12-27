const BASE_QR_URL = 'https://quickchart.io/qr'

// TODO(F3-14): replace quickchart.io with client-side QR generation.
export function getQRUrl(text, size = 200) {
    const params = new URLSearchParams({ text, size: String(size) })
    return `${BASE_QR_URL}?${params.toString()}`
}
