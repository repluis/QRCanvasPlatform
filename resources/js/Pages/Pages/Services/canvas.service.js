import axios from 'axios'

// axios sends the X-XSRF-TOKEN header automatically from the XSRF-TOKEN cookie (same origin).

export async function savePage(data) {
    const response = await axios.post('/pages', data)
    return response.data
}

export async function togglePageStatus(id) {
    const response = await axios.post('/pages/toggle-status', { id })
    return response.data
}

export async function listTemplates() {
    const response = await axios.get('/templates')
    return response.data.templates ?? []
}

export async function createPageFromTemplate(templateId) {
    const response = await axios.post(`/pages/from-template/${encodeURIComponent(templateId)}`)
    return response.data
}
