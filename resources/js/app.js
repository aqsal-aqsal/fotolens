const MAX_FILE_SIZE_BYTES = 10 * 1024 * 1024;
const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

const VERDICT_STYLES = {
    LIKELY_AUTHENTIC: {
        panel: 'border-l-emerald-600 dark:border-l-emerald-400',
        badge: 'border-emerald-700/30 bg-emerald-600/10 text-emerald-900 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-200',
    },
    LIKELY_EDITED: {
        panel: 'border-l-amber-600 dark:border-l-amber-400',
        badge: 'border-amber-700/35 bg-amber-500/12 text-amber-950 dark:border-amber-400/35 dark:bg-amber-500/15 dark:text-amber-200',
    },
    LIKELY_AI_GENERATED: {
        panel: 'border-l-rose-600 dark:border-l-rose-400',
        badge: 'border-rose-700/35 bg-rose-600/10 text-rose-900 dark:border-rose-400/35 dark:bg-rose-500/15 dark:text-rose-200',
    },
    INCONCLUSIVE: {
        panel: 'border-l-zinc-500 dark:border-l-zinc-400',
        badge: 'border-zinc-500/35 bg-zinc-500/10 text-zinc-800 dark:border-zinc-400/30 dark:bg-zinc-400/15 dark:text-zinc-200',
    },
};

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
            // Ignore private mode storage restriction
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

function initSpecimenLayerAndLoupe() {
    const mainImg = document.getElementById('specimen-main-image');
    const layerBtns = document.querySelectorAll('[data-specimen-layer]');
    const elaCaption = document.getElementById('ela-caption-bar');

    if (mainImg && layerBtns.length > 0) {
        layerBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextSrc = btn.getAttribute('data-layer-src');
                const mode = btn.getAttribute('data-specimen-layer');
                if (nextSrc) {
                    mainImg.src = nextSrc;
                }
                elaCaption?.classList.toggle('hidden', mode !== 'ela');

                layerBtns.forEach((item) => {
                    const active = item === btn;
                    item.setAttribute('aria-pressed', active ? 'true' : 'false');
                    item.className = active
                        ? mode === 'ela'
                            ? 'rounded-sm bg-[var(--accent)] px-2 py-0.5 text-white transition'
                            : 'rounded-sm bg-[var(--text-primary)] px-2 py-0.5 text-[var(--bg-surface)] transition'
                        : 'rounded-sm px-2 py-0.5 text-[var(--text-muted)] transition hover:text-[var(--text-primary)]';
                });
            });
        });
    }

    document.querySelectorAll('[data-loupe-container]').forEach((container) => {
        const img = container.querySelector('[data-loupe-target]');
        const canvas = container.querySelector('[data-loupe-canvas]');
        if (!img || !canvas) {
            return;
        }

        const containerId = container.getAttribute('id');
        const toggleBtn = containerId
            ? document.querySelector(`[data-toggle-loupe][data-loupe-scope="${containerId}"]`) ||
              (containerId === 'specimen-stage'
                  ? document.querySelector('[data-toggle-loupe]:not([data-loupe-scope])')
                  : null)
            : document.querySelector('[data-toggle-loupe]');

        let loupeEnabled = false;
        let rafId = 0;

        function clearLoupe() {
            const ctx = canvas.getContext('2d');
            if (ctx) {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            }
        }

        toggleBtn?.addEventListener('click', () => {
            loupeEnabled = !loupeEnabled;
            toggleBtn.setAttribute('aria-pressed', loupeEnabled ? 'true' : 'false');
            toggleBtn.classList.toggle('border-[var(--accent)]', loupeEnabled);
            toggleBtn.classList.toggle('text-[var(--accent)]', loupeEnabled);
            container.classList.toggle('cursor-crosshair', loupeEnabled);
            canvas.classList.toggle('hidden', !loupeEnabled);
            if (!loupeEnabled) {
                clearLoupe();
            }
        });

        container.addEventListener('pointerleave', () => {
            if (loupeEnabled) {
                clearLoupe();
            }
        });

        container.addEventListener('pointermove', (event) => {
            if (!loupeEnabled || !img.complete || img.naturalWidth === 0) {
                return;
            }

            if (rafId) {
                cancelAnimationFrame(rafId);
            }

            rafId = requestAnimationFrame(() => {
                const stageRect = container.getBoundingClientRect();
                const imgRect = img.getBoundingClientRect();
                const dpr = window.devicePixelRatio || 1;
                const cw = Math.round(stageRect.width * dpr);
                const ch = Math.round(stageRect.height * dpr);

                if (canvas.width !== cw || canvas.height !== ch) {
                    canvas.width = cw;
                    canvas.height = ch;
                }

                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    return;
                }

                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                ctx.clearRect(0, 0, stageRect.width, stageRect.height);

                if (
                    event.clientX < imgRect.left ||
                    event.clientX > imgRect.right ||
                    event.clientY < imgRect.top ||
                    event.clientY > imgRect.bottom
                ) {
                    return;
                }

                const relX = (event.clientX - imgRect.left) / imgRect.width;
                const relY = (event.clientY - imgRect.top) / imgRect.height;

                const cx = event.clientX - stageRect.left;
                const cy = event.clientY - stageRect.top;
                const radius = 72;
                const zoom = 3;

                const sampleW = (radius * 2) / zoom * (img.naturalWidth / imgRect.width);
                const sampleH = (radius * 2) / zoom * (img.naturalHeight / imgRect.height);
                const sx = relX * img.naturalWidth - sampleW / 2;
                const sy = relY * img.naturalHeight - sampleH / 2;

                ctx.save();
                ctx.beginPath();
                ctx.arc(cx, cy, radius, 0, Math.PI * 2);
                ctx.clip();

                ctx.fillStyle = '#0b0c0e';
                ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
                ctx.imageSmoothingEnabled = false;
                ctx.drawImage(
                    img,
                    sx,
                    sy,
                    sampleW,
                    sampleH,
                    cx - radius,
                    cy - radius,
                    radius * 2,
                    radius * 2,
                );
                ctx.restore();

                ctx.save();
                ctx.strokeStyle = '#e05630';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.arc(cx, cy, radius, 0, Math.PI * 2);
                ctx.stroke();

                ctx.strokeStyle = 'rgba(224, 86, 48, 0.55)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(cx - 10, cy);
                ctx.lineTo(cx + 10, cy);
                ctx.moveTo(cx, cy - 10);
                ctx.lineTo(cx, cy + 10);
                ctx.stroke();
                ctx.restore();
            });
        });
    });
}

function initReportActions() {
    document.querySelectorAll('[data-copy-url]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-copy-url') || window.location.href;
            const labelEl = btn.querySelector('[data-copy-label]');
            const originalText = labelEl ? labelEl.textContent : 'Salin Tautan';

            try {
                await navigator.clipboard.writeText(url);
                if (labelEl) {
                    labelEl.textContent = 'Tautan Tersalin';
                    setTimeout(() => {
                        labelEl.textContent = originalText;
                    }, 2000);
                }
            } catch {
                window.prompt('Salin tautan laporan ini:', url);
            }
        });
    });

    document.querySelectorAll('[data-print-report]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.print();
        });
    });
}

function createExifRow(term, value, mono = false) {
    const row = document.createElement('div');
    row.className = 'flex items-start justify-between gap-4 py-2';

    const dt = document.createElement('dt');
    dt.className = 'text-[var(--text-muted)]';
    dt.textContent = term;

    const dd = document.createElement('dd');
    dd.className = `text-right text-[var(--text-primary)] ${mono ? 'font-mono tabular-nums' : 'font-medium'}`;
    dd.textContent = value;

    row.append(dt, dd);
    return row;
}

function renderInlineReport(scan, redirectUrl, fromCache = false) {
    const section = document.getElementById('inline-result-section');
    if (!section || !scan) {
        return false;
    }

    const reportUrl = scan.report_url || redirectUrl || window.location.href;
    const styleSet = VERDICT_STYLES[scan.verdict] || VERDICT_STYLES.INCONCLUSIVE;

    const codeEl = document.getElementById('inline-report-code');
    if (codeEl) {
        codeEl.textContent = `Laporan ${scan.report_code || ''}`;
    }

    const cacheBadge = document.getElementById('inline-cache-badge');
    cacheBadge?.classList.toggle('hidden', !fromCache);

    const copyBtn = document.getElementById('inline-copy-link-btn');
    copyBtn?.setAttribute('data-copy-url', reportUrl);

    const permalink = document.getElementById('inline-permalink-anchor');
    permalink?.setAttribute('href', reportUrl);

    const verdictPanel = document.getElementById('inline-verdict-panel');
    if (verdictPanel) {
        verdictPanel.className = `mb-8 rounded-lg border border-[var(--border-hairline)] border-l-4 bg-[var(--bg-surface)] p-5 sm:p-7 ${styleSet.panel}`;
    }

    const verdictBadge = document.getElementById('inline-verdict-badge');
    if (verdictBadge) {
        verdictBadge.className = `inline-block rounded-md border px-2.5 py-0.5 text-xs font-semibold ${styleSet.badge}`;
        verdictBadge.textContent = scan.verdict_label || scan.verdict;
    }

    const verdictCode = document.getElementById('inline-verdict-code');
    if (verdictCode) {
        verdictCode.textContent = scan.verdict;
    }

    const verdictHeading = document.getElementById('inline-verdict-heading');
    if (verdictHeading) {
        verdictHeading.textContent = scan.verdict_label || scan.verdict;
    }

    const verdictSummary = document.getElementById('inline-verdict-summary');
    if (verdictSummary) {
        verdictSummary.textContent = scan.verdict_summary || '';
    }

    const aiScore = Math.max(0, Math.min(100, Number(scan.ai_probability_score || 0)));
    const editScore = Math.max(0, Math.min(100, Number(scan.edit_probability_score || 0)));

    const aiScoreEl = document.getElementById('inline-ai-score');
    if (aiScoreEl) {
        aiScoreEl.textContent = String(aiScore);
    }
    const aiBar = document.getElementById('inline-ai-bar');
    if (aiBar) {
        aiBar.setAttribute('width', String(aiScore));
        aiBar.setAttribute(
            'class',
            aiScore >= 70
                ? 'fill-rose-600 dark:fill-rose-400'
                : aiScore >= 35
                  ? 'fill-amber-500'
                  : 'fill-emerald-600 dark:fill-emerald-400',
        );
    }

    const editScoreEl = document.getElementById('inline-edit-score');
    if (editScoreEl) {
        editScoreEl.textContent = String(editScore);
    }
    const editBar = document.getElementById('inline-edit-bar');
    if (editBar) {
        editBar.setAttribute('width', String(editScore));
        editBar.setAttribute(
            'class',
            editScore >= 70
                ? 'fill-amber-600 dark:fill-amber-400'
                : editScore >= 35
                  ? 'fill-amber-500'
                  : 'fill-emerald-600 dark:fill-emerald-400',
        );
    }

    const filenameEl = document.getElementById('inline-filename');
    if (filenameEl) {
        filenameEl.textContent = scan.original_filename || '';
    }

    const filemetaEl = document.getElementById('inline-filemeta');
    if (filemetaEl) {
        const shortMime = String(scan.mime_type || '').replace('image/', '').toUpperCase();
        filemetaEl.textContent = [shortMime, scan.dimensions_label, scan.formatted_file_size].filter(Boolean).join(' · ');
    }

    const resultImg = document.getElementById('inline-result-image');
    if (resultImg && scan.image_url) {
        resultImg.src = scan.image_url;
        resultImg.dataset.originalSrc = scan.image_url;
        if (scan.ela_image_url) {
            resultImg.dataset.elaSrc = scan.ela_image_url;
        } else {
            delete resultImg.dataset.elaSrc;
        }
    }

    const elaMount = document.getElementById('inline-ela-toggle-mount');
    const inlineElaCaption = document.getElementById('inline-ela-caption');
    inlineElaCaption?.classList.add('hidden');
    if (elaMount) {
        elaMount.replaceChildren();
        if (scan.ela_image_url && resultImg) {
            const origBtn = document.createElement('button');
            origBtn.type = 'button';
            origBtn.textContent = 'Asli';
            origBtn.className = 'rounded-sm border border-[var(--border-hairline)] bg-[var(--text-primary)] px-2 py-0.5 text-[11px] font-medium text-[var(--bg-surface)]';

            const elaBtn = document.createElement('button');
            elaBtn.type = 'button';
            elaBtn.textContent = 'ELA';
            elaBtn.className = 'rounded-sm border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-2 py-0.5 text-[11px] font-medium text-[var(--text-muted)]';

            origBtn.addEventListener('click', () => {
                resultImg.src = scan.image_url;
                inlineElaCaption?.classList.add('hidden');
                origBtn.className = 'rounded-sm border border-[var(--border-hairline)] bg-[var(--text-primary)] px-2 py-0.5 text-[11px] font-medium text-[var(--bg-surface)]';
                elaBtn.className = 'rounded-sm border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-2 py-0.5 text-[11px] font-medium text-[var(--text-muted)]';
            });
            elaBtn.addEventListener('click', () => {
                resultImg.src = scan.ela_image_url;
                inlineElaCaption?.classList.remove('hidden');
                elaBtn.className = 'rounded-sm border border-[var(--border-hairline)] bg-[var(--accent)] px-2 py-0.5 text-[11px] font-medium text-white';
                origBtn.className = 'rounded-sm border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-2 py-0.5 text-[11px] font-medium text-[var(--text-muted)]';
            });

            elaMount.append(origBtn, elaBtn);
        }
    }

    const exif = scan.exif_data || {};
    const exifFlag = document.getElementById('inline-exif-flag');
    if (exifFlag) {
        exifFlag.textContent = exif.has_exif ? 'EXIF TERBACA' : 'TANPA EXIF';
    }

    const exifList = document.getElementById('inline-exif-list');
    if (exifList) {
        exifList.replaceChildren();
        const camera = [exif.camera_make, exif.camera_model].filter(Boolean).join(' ').trim();
        const exposure = [
            exif.aperture,
            exif.exposure_time,
            exif.iso ? `ISO ${exif.iso}` : null,
            exif.focal_length,
        ].filter(Boolean).join(' / ');

        exifList.append(
            createExifRow('Perangkat Kamera', camera || 'Tidak tercatat'),
            createExifRow('Software Pemroses', exif.software || 'Tidak tercatat'),
            createExifRow('Parameter Eksposur', exposure || 'Tidak tercatat', true),
        );

        if (exif.c2pa_detected || exif.ai_metadata_tag) {
            exifList.append(
                createExifRow(
                    'Sinyal C2PA / IPTC',
                    exif.ai_metadata_tag || (exif.c2pa_detected ? 'Manifest C2PA Terdeteksi' : 'Tidak ada'),
                ),
            );
        }

        exifList.append(
            createExifRow('Model Pemeriksa', scan.model_used || '-', true),
            createExifRow('Waktu Pemindaian', scan.scanned_at_formatted || '-', true),
        );
    }

    const rubricsGrid = document.getElementById('inline-rubrics-grid');
    if (rubricsGrid) {
        rubricsGrid.replaceChildren();
        const labels = scan.rubric_labels || {};
        const breakdown = scan.rubric_breakdown || {};
        Object.keys(labels).forEach((key) => {
            const card = document.createElement('article');
            card.className = 'flex flex-col bg-[var(--bg-surface)] p-4';

            const title = document.createElement('h4');
            title.className = 'font-display text-sm font-semibold text-[var(--text-primary)]';
            title.textContent = labels[key]?.title || key;

            const body = document.createElement('p');
            body.className = 'mt-2 text-xs leading-relaxed text-[var(--text-secondary)]';
            body.textContent = breakdown[key] || '-';

            card.append(title, body);
            rubricsGrid.append(card);
        });
    }

    const anomalies = Array.isArray(scan.detected_anomalies) ? scan.detected_anomalies : [];
    const countEl = document.getElementById('inline-anomaly-count');
    if (countEl) {
        countEl.textContent = `${anomalies.length} catatan`;
    }

    const anomaliesBody = document.getElementById('inline-anomalies-body');
    if (anomaliesBody) {
        anomaliesBody.replaceChildren();
        if (anomalies.length === 0) {
            const okBox = document.createElement('div');
            okBox.className = 'rounded-md border border-emerald-700/30 bg-emerald-600/10 px-4 py-3 text-xs text-emerald-950 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-100';
            okBox.textContent = 'Tidak ada kejanggalan mencolok pada bayangan, tekstur permukaan, maupun batas tepi objek di foto ini.';
            anomaliesBody.append(okBox);
        } else {
            const ol = document.createElement('ol');
            ol.className = 'divide-y divide-[var(--border-hairline)] border-b border-[var(--border-hairline)]';
            anomalies.forEach((item, idx) => {
                const li = document.createElement('li');
                li.className = 'flex items-start gap-3 py-3 text-xs leading-relaxed text-[var(--text-primary)]';

                const num = document.createElement('span');
                num.className = 'font-mono text-[11px] font-semibold text-[var(--accent)] tabular-nums';
                num.textContent = String(idx + 1).padStart(2, '0');

                const text = document.createElement('span');
                text.textContent = item;

                li.append(num, text);
                ol.append(li);
            });
            anomaliesBody.append(ol);
        }
    }

    const confidenceEl = document.getElementById('inline-confidence-note');
    if (confidenceEl) {
        confidenceEl.textContent = scan.confidence_note || '';
    }

    section.classList.remove('hidden');
    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    return true;
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeSwitch();
    initSpecimenBackdropControls();
    initSpecimenLayerAndLoupe();
    initReportActions();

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
    const scanAnotherBtn = document.getElementById('inline-scan-another-btn');

    let activeObjectUrl = null;
    let isSubmitting = false;

    function setSubmittingUi(submitting) {
        isSubmitting = submitting;
        if (submitButton) {
            submitButton.disabled = submitting || !(fileInput.files && fileInput.files[0]);
        }
        submitIdleIcon?.classList.toggle('hidden', submitting);
        submitSpinner?.classList.toggle('hidden', !submitting);
        if (submitLabel) {
            submitLabel.textContent = submitting ? 'Memeriksa Foto...' : 'Periksa Foto';
        }
        loadingPanel?.classList.toggle('hidden', !submitting);
    }

    function showClientError(message) {
        if (!clientErrorBanner || !clientErrorText) {
            return;
        }
        clientErrorText.textContent = message;
        clientErrorBanner.classList.remove('hidden');
    }

    function hideClientError() {
        clientErrorBanner?.classList.add('hidden');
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
        previewImage?.removeAttribute('src');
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

    scanAnotherBtn?.addEventListener('click', () => {
        hideClientError();
        resetSelection();
        document.getElementById('workbench-upload-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (isSubmitting) {
            return;
        }

        const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
        if (!file) {
            showClientError('Silakan pilih atau seret sebuah file foto terlebih dahulu.');
            return;
        }

        hideClientError();
        setSubmittingUi(true);

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const formData = new FormData(form);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const payload = await response.json().catch(() => null);

            if (!response.ok || !payload || !payload.data) {
                const firstValidationError = payload?.errors
                    ? Object.values(payload.errors).flat()[0]
                    : null;
                showClientError(
                    firstValidationError ||
                        payload?.message ||
                        'Analisis tidak dapat diselesaikan saat ini. Silakan coba kembali.',
                );
                setSubmittingUi(false);
                return;
            }

            setSubmittingUi(false);
            renderInlineReport(payload.data, payload.redirect_url, Boolean(payload.cached));
        } catch {
            setSubmittingUi(false);
            showClientError('Koneksi ke server terputus saat mengirim gambar. Periksa jaringan Anda lalu coba lagi.');
        }
    });
});
