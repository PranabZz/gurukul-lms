<?php
/**
 * Drag-and-drop course thumbnail uploader with live preview.
 * Props: currentUrl (?string), idPrefix (string), alt (string)
 */
$idPrefix = preg_replace('/[^a-z0-9_-]/i', '', (string) ($idPrefix ?? 'thumb')) ?: 'thumb';
$currentUrl = \App\Models\LmsCourse::sanitizeThumbnail($currentUrl ?? null);
$alt = (string) ($alt ?? 'Course thumbnail preview');
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div data-thumb-uploader="<?= $e($idPrefix) ?>" class="space-y-2">
    <label for="<?= $e($idPrefix) ?>_file" class="label">Course thumbnail (drag &amp; drop or click)</label>

    <!-- Preserves existing thumbnail on save unless a new file is uploaded or cleared -->
    <input type="hidden" name="thumbnail_url" data-existing-url value="<?= $e($currentUrl ?? '') ?>">

    <!-- Dropzone -->
    <div
        data-dropzone
        tabindex="0"
        role="button"
        aria-label="Upload course thumbnail image"
        class="relative rounded-control border-2 border-dashed border-line bg-subtle/60 hover:border-brand/60 hover:bg-subtle transition-colors p-4 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand/50"
    >
        <input
            id="<?= $e($idPrefix) ?>_file"
            name="thumbnail_file"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            data-file-input
            class="sr-only"
        >

        <div class="flex flex-col sm:flex-row items-center gap-4">
            <!-- Live 16:9 preview -->
            <div data-preview-box class="w-full sm:w-44 aspect-video rounded-lg overflow-hidden bg-surface border border-line shrink-0 flex items-center justify-center">
                <img
                    data-preview-img
                    src="<?= $e($currentUrl ?? '') ?>"
                    alt="<?= $e($alt) ?>"
                    class="w-full h-full object-cover <?= $currentUrl ? '' : 'hidden' ?>"
                >
                <div data-preview-placeholder class="flex flex-col items-center gap-1 text-muted p-3 text-center <?= $currentUrl ? 'hidden' : '' ?>">
                    <?= component('ui/icon', ['name' => 'file', 'class' => 'w-5 h-5']) ?>
                    <span class="text-[11px]">16:9 image</span>
                </div>
            </div>

            <!-- Prompt & status -->
            <div class="flex-1 min-w-0 text-center sm:text-left space-y-1">
                <p class="text-[13px] font-semibold text-ink">
                    Drop an image here, or <span class="text-brand underline">browse</span>
                </p>
                <p data-file-meta class="text-xs text-muted truncate">
                    JPG, PNG, or WebP up to 5 MB
                </p>
                <button
                    type="button"
                    data-clear-file
                    class="<?= $currentUrl ? '' : 'hidden' ?> text-xs font-semibold text-danger hover:underline cursor-pointer mt-1"
                >
                    Remove thumbnail
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__gurukulThumbUploaderInit) return;
        window.__gurukulThumbUploaderInit = true;

        const init = (root) => {
            const dropzone = root.querySelector('[data-dropzone]');
            const fileInput = root.querySelector('[data-file-input]');
            const existingInput = root.querySelector('[data-existing-url]');
            const previewImg = root.querySelector('[data-preview-img]');
            const placeholder = root.querySelector('[data-preview-placeholder]');
            const meta = root.querySelector('[data-file-meta]');
            const clearBtn = root.querySelector('[data-clear-file]');
            if (!dropzone || !fileInput) return;

            const defaultMeta = meta ? meta.innerHTML : '';
            let objectUrl = null;

            const showPreview = (src) => {
                if (src) {
                    previewImg.src = src;
                    previewImg.classList.remove('hidden');
                    placeholder?.classList.add('hidden');
                    clearBtn?.classList.remove('hidden');
                } else {
                    previewImg.removeAttribute('src');
                    previewImg.classList.add('hidden');
                    placeholder?.classList.remove('hidden');
                    clearBtn?.classList.add('hidden');
                }
            };

            const setFile = (file) => {
                if (!file) return;
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    if (meta) meta.textContent = 'Please choose a JPG, PNG, or WebP image.';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    if (meta) meta.textContent = 'Image must be 5 MB or smaller.';
                    return;
                }
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = URL.createObjectURL(file);
                showPreview(objectUrl);
                if (meta) {
                    const kb = Math.max(1, Math.round(file.size / 1024));
                    meta.textContent = `Selected: ${file.name} (${kb} KB)`;
                }
            };

            dropzone.addEventListener('click', (ev) => {
                if (ev.target.closest('[data-clear-file]')) return;
                fileInput.click();
            });
            dropzone.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    fileInput.click();
                }
            });

            ['dragenter', 'dragover'].forEach((type) => {
                dropzone.addEventListener(type, (ev) => {
                    ev.preventDefault();
                    ev.stopPropagation();
                    dropzone.classList.add('border-brand', 'bg-brand/5');
                });
            });
            ['dragleave', 'drop'].forEach((type) => {
                dropzone.addEventListener(type, (ev) => {
                    ev.preventDefault();
                    ev.stopPropagation();
                    dropzone.classList.remove('border-brand', 'bg-brand/5');
                });
            });

            dropzone.addEventListener('drop', (ev) => {
                const file = ev.dataTransfer?.files?.[0];
                if (!file) return;
                try {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    fileInput.files = dt.files;
                } catch (_) {
                    // Older browsers fallback
                }
                setFile(file);
            });

            fileInput.addEventListener('change', () => {
                if (fileInput.files?.[0]) setFile(fileInput.files[0]);
            });

            clearBtn?.addEventListener('click', (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                fileInput.value = '';
                if (existingInput) existingInput.value = '';
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
                if (meta) meta.innerHTML = defaultMeta;
                showPreview('');
            });
        };

        document.querySelectorAll('[data-thumb-uploader]').forEach(init);
    })();
</script>
