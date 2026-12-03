<script setup>
import { nextTick, onMounted, ref, watch } from 'vue'
import {
    PhotoIcon,
    LinkIcon,
    CodeBracketIcon,
    EyeIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Tulis konten di sini...',
    },
    allowImageUpload: {
        type: Boolean,
        default: false,
    },
    uploadingImage: {
        type: Boolean,
        default: false,
    },
    minHeight: {
        type: String,
        default: '220px',
    },
})

const emit = defineEmits(['update:modelValue', 'upload-image'])

const mode = ref('visual') // 'visual' | 'html'
const editorRef = ref(null)
const showLinkBar = ref(false)
const linkUrl = ref('https://')

const sanitizePreviewHtml = html => {
    if (!html) return ''
    return String(html)
        .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
        .replace(/\son[a-z]+\s*=\s*(['"]).*?\1/gi, '')
}

const syncEditorFromModel = async () => {
    await nextTick()
    if (mode.value !== 'visual' || !editorRef.value) return
    const nextHtml = sanitizePreviewHtml(props.modelValue || '')
    if (editorRef.value.innerHTML !== nextHtml) {
        editorRef.value.innerHTML = nextHtml
    }
}

onMounted(() => {
    syncEditorFromModel()
})

watch(
    () => props.modelValue,
    () => {
        if (mode.value === 'visual' && editorRef.value && document.activeElement !== editorRef.value) {
            syncEditorFromModel()
        }
    }
)

watch(mode, nextMode => {
    if (nextMode === 'visual') {
        syncEditorFromModel()
    }
})

const onVisualInput = () => {
    if (!editorRef.value) return
    emit('update:modelValue', editorRef.value.innerHTML)
}

const exec = (command, value = null) => {
    if (mode.value !== 'visual' || !editorRef.value) return
    editorRef.value.focus()
    document.execCommand(command, false, value)
    onVisualInput()
}

const insertLink = () => {
    const trimmed = linkUrl.value.trim()
    if (!/^https?:\/\//i.test(trimmed)) {
        return
    }
    exec('createLink', trimmed)
    linkUrl.value = 'https://'
    showLinkBar.value = false
}

const onFileChange = event => {
    const file = event.target.files?.[0]
    if (!file) return
    emit('upload-image', file)
    event.target.value = ''
}

const toolBtnClass =
    'cursor-pointer rounded border border-(--card-border) bg-(--color-surface) px-2 py-1 text-xs font-medium text-(--color-text) transition-colors hover:bg-(--color-surface-muted)'
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-(--card-border) bg-(--color-surface)">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-1.5 border-b border-(--card-border) bg-(--color-surface-muted)/60 p-2">
            <template v-if="mode === 'visual'">
                <button type="button" :class="toolBtnClass" title="Tebal" @click="exec('bold')">
                    <strong>B</strong>
                </button>
                <button type="button" :class="toolBtnClass" title="Miring" @click="exec('italic')">
                    <em>I</em>
                </button>
                <button type="button" :class="toolBtnClass" title="Garis Bawah" @click="exec('underline')">
                    <u>U</u>
                </button>

                <span class="mx-0.5 h-4 w-px bg-(--card-border)" />

                <button type="button" :class="toolBtnClass" @click="exec('formatBlock', '<h2>')">
                    H2
                </button>
                <button type="button" :class="toolBtnClass" @click="exec('formatBlock', '<h3>')">
                    H3
                </button>
                <button type="button" :class="toolBtnClass" @click="exec('formatBlock', '<p>')">
                    P
                </button>

                <span class="mx-0.5 h-4 w-px bg-(--card-border)" />

                <button type="button" :class="toolBtnClass" @click="exec('insertUnorderedList')">
                    • List
                </button>
                <button type="button" :class="toolBtnClass" @click="exec('insertOrderedList')">
                    1. List
                </button>
                <button type="button" :class="toolBtnClass" @click="exec('formatBlock', '<blockquote>')">
                    Kutipan
                </button>
                <button
                    type="button"
                    :class="toolBtnClass"
                    class="inline-flex items-center gap-1"
                    @click="showLinkBar = !showLinkBar">
                    <LinkIcon class="h-3.5 w-3.5" />
                    Tautan
                </button>
                <button type="button" :class="toolBtnClass" @click="exec('removeFormat')">
                    Bersihkan
                </button>
            </template>

            <label
                v-if="allowImageUpload"
                :class="[toolBtnClass, 'inline-flex items-center gap-1']">
                <PhotoIcon class="h-3.5 w-3.5" />
                {{ uploadingImage ? 'Mengunggah...' : 'Gambar' }}
                <input
                    type="file"
                    class="hidden"
                    accept="image/jpeg,image/png,image/webp"
                    @change="onFileChange" />
            </label>

            <div class="ml-auto flex items-center gap-1">
                <button
                    type="button"
                    class="cursor-pointer inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium"
                    :class="
                        mode === 'visual'
                            ? 'bg-(--primary-color) text-white'
                            : 'text-(--color-text-muted) hover:bg-(--color-surface)'
                    "
                    @click="mode = 'visual'">
                    <EyeIcon class="h-3.5 w-3.5" />
                    Visual
                </button>
                <button
                    type="button"
                    class="cursor-pointer inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium"
                    :class="
                        mode === 'html'
                            ? 'bg-(--primary-color) text-white'
                            : 'text-(--color-text-muted) hover:bg-(--color-surface)'
                    "
                    @click="mode = 'html'">
                    <CodeBracketIcon class="h-3.5 w-3.5" />
                    HTML
                </button>
            </div>
        </div>

        <!-- Bar Sisip Tautan Aman (http/https only) -->
        <div
            v-if="showLinkBar && mode === 'visual'"
            class="flex flex-wrap items-center gap-2 border-b border-(--card-border) bg-(--color-surface-muted)/40 px-3 py-2">
            <input
                v-model="linkUrl"
                type="url"
                placeholder="https://banjarmasinkota.go.id"
                class="form-input flex-1 py-1 text-xs" />
            <button type="button" class="btn-primary px-2.5 py-1 text-xs" @click="insertLink">
                Sisipkan Tautan
            </button>
            <button type="button" class="btn-secondary px-2.5 py-1 text-xs" @click="showLinkBar = false">
                Tutup
            </button>
        </div>

        <!-- Area Editor -->
        <div
            v-if="mode === 'visual'"
            ref="editorRef"
            contenteditable="true"
            role="textbox"
            aria-multiline="true"
            :data-placeholder="placeholder"
            :style="{ minHeight }"
            class="prose prose-sm dark:prose-invert max-w-none px-3.5 py-2.5 text-sm text-(--color-text) focus:outline-none empty:before:pointer-events-none empty:before:text-(--color-text-muted) empty:before:content-[attr(data-placeholder)]"
            @input="onVisualInput" />

        <textarea
            v-else
            :value="modelValue"
            :placeholder="placeholder"
            :style="{ minHeight }"
            class="w-full resize-y bg-transparent px-3.5 py-2.5 font-mono text-xs text-(--color-text) focus:outline-none"
            @input="emit('update:modelValue', $event.target.value)" />
    </div>
</template>
