<script setup>
import { ref, onMounted } from 'vue'
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { createPageFromTemplate, listTemplates, togglePageStatus } from './Pages/Services/canvas.service'

const { userPages } = usePage().props
const user = usePage().props.auth?.user

const pages = ref(userPages.map(p => ({ ...p })))

function navigateToCanvas() {
    router.visit('/canvas')
}

async function toggleStatus(page) {
    const prev = page.status
    page.status = !page.status
    try {
        await togglePageStatus(page.id)
    } catch {
        page.status = prev
    }
}

const templates = ref([])
const loadingTemplate = ref(null)
const templateError = ref('')

onMounted(async () => {
    try {
        templates.value = await listTemplates()
    } catch {
        templates.value = []
    }
})

async function useTemplate(template) {
    loadingTemplate.value = template.id
    templateError.value = ''
    try {
        const json = await createPageFromTemplate(template.id)
        if (json.page?.uuid) {
            router.visit('/canvas?uuid=' + json.page.uuid)
            return
        }
        templateError.value = 'No se pudo crear la página desde la plantilla.'
    } catch {
        templateError.value = 'No se pudo crear la página desde la plantilla.'
    } finally {
        loadingTemplate.value = null
    }
}
</script>

<template>
    <Head title="Home" />

    <div class="mx-auto max-w-4xl px-4 py-12">
        <div class="mb-10 text-center">
            <h1
                class="text-4xl font-bold"
                :style="{ color: 'var(--text)' }"
            >
                Welcome, {{ user?.name }} 👋
            </h1>
            <p class="mt-2" :style="{ color: 'var(--text-muted)' }">
                QRCanvasPlatform — Create and share beautiful pages
            </p>
        </div>

        <!-- Templates section (global, visible to all users) -->
        <div class="mb-12">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2
                        class="text-xl font-semibold"
                        :style="{ color: 'var(--text)' }"
                    >
                        Templates ✨
                    </h2>
                    <p class="mt-1 text-sm" :style="{ color: 'var(--text-muted)' }">
                        Empieza rápido con una composición prediseñada — edítala a tu gusto.
                    </p>
                </div>
            </div>

            <div v-if="templates.length > 0" class="grid gap-4 sm:grid-cols-2">
                <div
                    v-for="t in templates"
                    :key="t.id"
                    class="group rounded-xl border p-5 shadow-sm transition hover:shadow-md"
                    :style="{
                        backgroundColor: 'var(--surface)',
                        borderColor: 'var(--border)',
                    }"
                >
                    <div class="mb-3 flex items-start gap-3">
                        <div class="text-3xl">{{ t.emoji }}</div>
                        <div class="flex-1">
                            <h3
                                class="text-lg font-semibold"
                                :style="{ color: 'var(--text)' }"
                            >
                                {{ t.name }}
                            </h3>
                            <p class="mt-1 text-sm" :style="{ color: 'var(--text-muted)' }">
                                {{ t.description }}
                            </p>
                        </div>
                    </div>
                    <button
                        :disabled="loadingTemplate === t.id"
                        class="w-full rounded-lg px-4 py-2 text-sm font-semibold text-white shadow transition hover:opacity-90 active:scale-95 disabled:opacity-50"
                        :style="{ backgroundColor: 'var(--primary)' }"
                        @click="useTemplate(t)"
                    >
                        {{ loadingTemplate === t.id ? 'Creando...' : 'Use template' }}
                    </button>
                </div>
            </div>

            <p v-else class="text-sm italic" :style="{ color: 'var(--text-dim)' }">
                No templates available right now.
            </p>

            <p v-if="templateError" role="alert" class="mt-3 text-sm" :style="{ color: 'var(--danger)' }">
                {{ templateError }}
            </p>
        </div>

        <!-- Your pages section -->
        <div class="mb-8 flex items-center justify-between">
            <h2
                class="text-xl font-semibold"
                :style="{ color: 'var(--text)' }"
            >
                Your pages
            </h2>
            <Link
                href="/canvas"
                class="rounded-lg px-5 py-2.5 text-sm font-semibold text-white shadow transition hover:opacity-90 active:scale-95"
                :style="{ backgroundColor: 'var(--primary)' }"
            >
                + New blank page
            </Link>
        </div>

        <div
            v-if="pages.length === 0"
            class="rounded-2xl border-2 border-dashed p-16 text-center"
            :style="{
                borderColor: 'var(--border)',
                backgroundColor: 'var(--surface)',
            }"
        >
            <p class="text-lg" :style="{ color: 'var(--text-dim)' }">
                You don't have any pages yet
            </p>
            <button
                class="mt-4 inline-block rounded-lg px-6 py-3 text-sm font-semibold text-white shadow transition hover:opacity-90"
                :style="{ backgroundColor: 'var(--primary)' }"
                @click="navigateToCanvas"
            >
                Create your first page
            </button>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2">
            <div
                v-for="p in pages"
                :key="p.uuid"
                class="group rounded-xl border p-5 shadow-sm transition hover:shadow-md"
                :style="{
                    backgroundColor: 'var(--surface)',
                    borderColor: 'var(--border)',
                }"
            >
                <div class="mb-3 flex items-start justify-between">
                    <div>
                        <h3
                            class="truncate text-lg font-semibold"
                            :style="{ color: 'var(--text)' }"
                        >
                            {{ p.title }}
                        </h3>
                        <p class="text-xs" :style="{ color: 'var(--text-dim)' }">
                            {{ p.updated_at }}
                        </p>
                    </div>
                    <button
                        class="flex-shrink-0 ml-3 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider transition"
                        :style="{
                            backgroundColor: p.status ? 'rgba(34,197,94,0.15)' : 'rgba(239,68,68,0.15)',
                            color: p.status ? '#22c55e' : '#ef4444',
                        }"
                        @click="toggleStatus(p)"
                    >
                        {{ p.status ? 'Active' : 'Disabled' }}
                    </button>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="'/page?uuid=' + p.uuid"
                        class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                        :style="{
                            borderColor: 'var(--border)',
                            color: 'var(--text-muted)',
                        }"
                    >
                        View
                    </Link>
                    <Link
                        :href="'/canvas?uuid=' + p.uuid"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium text-white transition hover:opacity-90"
                        :style="{ backgroundColor: 'var(--primary)' }"
                    >
                        Edit
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
