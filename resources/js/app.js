const MAX_FILE_SIZE_BYTES = 10 * 1024 * 1024;
const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

function formatBytes(bytes) {
    if (bytes >= 1048576) {
        return `${(bytes / 1048576).toFixed(2).replace('.', ',')} MB`;
    }

    if (bytes >= 1024) {
        return `${(bytes / 1024).toFixed(1).replace('.', ',')} KB`;
    }

    return `${bytes} B`;
}

function initThemeSwitch() {
    const toggleBtn = document.getElementById('theme-toggle-button');
    const toggleLabel = document.getElementById('theme-toggle-label');
    const moonIcon = document.getElementById('theme-icon-moon');
    const sunIcon = document.getElementById('theme-icon-sun');

    function syncThemeUi() {
        const isDark = document.documentElement.classList.contains('dark');
        if (toggleLabel) {
            toggleLabel.textContent = isDark ? 'Terang' : 'Gelap';
        }
        moonIcon?.classList.toggle('hidden', isDark);
        sunIcon?.classList.toggle('hidden', !isDark);
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }
    }

    syncThemeUi();

    toggleBtn?.addEventListener('click', () => {
        const nextDark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', nextDark);
        try {
            localStorage.setItem('fotolens-theme', nextDark ? 'dark' : 'light');
        } catch {
            // Ignore storage blocks in private mode
        }
        syncThemeUi();
    });
}

function initSpecimenBackdropControls() {
    const stage = document.getElementById('specimen-stage');
    const buttons = document.querySelectorAll('[data-set-backdrop]');

    if (!stage || buttons.length === 0) {
        return;
    }

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const mode = button.getAttribute('data-set-backdrop') || 'grid';
            stage.setAttribute('data-backdrop', mode);

            buttons.forEach((btn) => {
                const active = btn === button;
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                btn.classList.toggle('bg-[var(--text-primary)]', active);
                btn.classList.toggle('text-[var(--bg-surface)]', active);
                btn.classList.toggle('text-[var(--text-muted)]', !active);
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeSwitch();
    initSpecimenBackdropControls();

    const form = document.getElementById('forensic-upload-form');
    const fileInput = document.getElementById('photo-input');
    const dropzone = document.getElementById('dropzone-area');

    if (!form || !fileInput || !dropzone) {
        return;
    }

    const emptyState = document.getElementById('dropzone-empty-state');
    const previewState = document.getElementById('dropzone-preview-state');
    const previewImage = document.getElementById('preview-image');
    const previewFilename = document.getElementById('preview-filename');
    const previewFormat = document.getElementById('preview-format');
    const previewSize = document.getElementById('preview-size');
    const previewDimensionsWrapper = document.getElementById('preview-dimensions-wrapper');
    const previewDimensions = document.getElementById('preview-dimensions');
    const clearButton = document.getElementById('clear-photo-button');
    const submitButton = document.getElementById('analyze-submit-button');
    const submitIdleIcon = document.getElementById('submit-idle-icon');
    const submitSpinner = document.getElementById('submit-loading-spinner');
    const submitLabel = document.getElementById('submit-button-label');
    const loadingPanel = document.getElementById('loading-progress-panel');
    const clientErrorBanner = document.getElementById('client-error-banner');
    const clientErrorText = document.getElementById('client-error-text');

    let activeObjectUrl = null;
    let isSubmitting = false;

    function showClientError(message) {
        if (!clientErrorBanner || !clientErrorText) {
            return;
        }
        clientErrorText.textContent = message;
        clientErrorBanner.classList.remove('hidden');
    }

    function hideClientError() {
        if (clientErrorBanner) {
            clientErrorBanner.classList.add('hidden');
        }
    }

    function revokePreviewUrl() {
        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = null;
        }
    }

    function resetSelection() {
        revokePreviewUrl();
        fileInput.value = '';
        if (previewImage) {
            previewImage.removeAttribute('src');
        }
        emptyState?.classList.remove('hidden');
        previewState?.classList.add('hidden');
        previewDimensionsWrapper?.classList.add('hidden');
        previewDimensionsWrapper?.classList.remove('inline-flex');
        if (submitButton) {
            submitButton.disabled = true;
        }
    }

    function validateAndRenderFile(file) {
        hideClientError();

        if (!file) {
            resetSelection();
            return false;
        }

        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const validMime = ALLOWED_MIME_TYPES.includes(file.type);
        const validExt = ALLOWED_EXTENSIONS.includes(ext);

        if (!validMime && !validExt) {
            resetSelection();
            showClientError('Format file tidak didukung. Gunakan foto berformat JPG, PNG, atau WEBP.');
            return false;
        }

        if (file.size > MAX_FILE_SIZE_BYTES) {
            resetSelection();
            showClientError(`Ukuran foto (${formatBytes(file.size)}) melebihi batas maksimum 10 MB.`);
            return false;
        }

        revokePreviewUrl();
        activeObjectUrl = URL.createObjectURL(file);

        if (previewImage) {
            previewImage.onload = () => {
                if (previewDimensions && previewDimensionsWrapper) {
                    previewDimensions.textContent = `${previewImage.naturalWidth} × ${previewImage.naturalHeight} px`;
                    previewDimensionsWrapper.classList.remove('hidden');
                    previewDimensionsWrapper.classList.add('inline-flex');
                }
            };
            previewImage.src = activeObjectUrl;
        }

        if (previewFilename) {
            previewFilename.textContent = file.name;
        }
        if (previewFormat) {
            previewFormat.textContent = (ext || file.type.replace('image/', '') || 'IMG').toUpperCase();
        }
        if (previewSize) {
            previewSize.textContent = formatBytes(file.size);
        }

        emptyState?.classList.add('hidden');
        previewState?.classList.remove('hidden');

        if (submitButton) {
            submitButton.disabled = false;
        }

        return true;
    }

    dropzone.addEventListener('click', (event) => {
        if (isSubmitting) {
            return;
        }
        if (clearButton && clearButton.contains(event.target)) {
            return;
        }
        fileInput.click();
    });

    dropzone.addEventListener('keydown', (event) => {
        if (isSubmitting) {
            return;
        }
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            fileInput.click();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !isSubmitting && activeObjectUrl) {
            hideClientError();
            resetSelection();
        }
    });

    clearButton?.addEventListener('click', (event) => {
        event.stopPropagation();
        if (isSubmitting) {
            return;
        }
        hideClientError();
        resetSelection();
    });

    fileInput.addEventListener('change', () => {
        const selected = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
        validateAndRenderFile(selected);
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (!isSubmitting) {
                dropzone.setAttribute('data-dragover', 'true');
            }
        });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            dropzone.removeAttribute('data-dragover');
        });
    });

    dropzone.addEventListener('drop', (event) => {
        if (isSubmitting) {
            return;
        }

        const droppedFiles = event.dataTransfer?.files;
        if (!droppedFiles || droppedFiles.length === 0) {
            return;
        }

        const file = droppedFiles[0];
        if (!validateAndRenderFile(file)) {
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;
    });

    form.addEventListener('submit', (event) => {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
        if (!file) {
            event.preventDefault();
            showClientError('Silakan pilih atau seret sebuah file foto terlebih dahulu.');
            return;
        }

        isSubmitting = true;
        if (submitButton) {
            submitButton.disabled = true;
        }
        submitIdleIcon?.classList.add('hidden');
        submitSpinner?.classList.remove('hidden');
        if (submitLabel) {
            submitLabel.textContent = 'Memeriksa Citra...';
        }
        loadingPanel?.classList.remove('hidden');
    });
});
