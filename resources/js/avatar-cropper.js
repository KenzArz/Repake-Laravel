/**
 * Crop avatar persegi sebelum diunggah.
 *
 * Alur:
 * - File dipilih dari input `#avatar-input`.
 * - Gambar didecode ke kanvas pratinjau (maks 2048 px) agar hemat memori.
 * - Pengguna menggeser/meng-zoom kanvas di dalam area persegi.
 * - Saat dikonfirmasi, area yang terlihat dirender ke kanvas output
 *   (maks 1024 px, tanpa upscale) lalu dipasang kembali ke input file
 *   melalui DataTransfer agar ikut terkirim saat form disubmit.
 */

const MAX_SOURCE_BYTES = 10 * 1024 * 1024;
const MAX_PREVIEW_SIDE = 2048;
const MAX_OUTPUT_SIDE = 1024;
const MIN_CROP_SOURCE_SIDE = 160;
const MAX_ZOOM = 4;
const ACCEPTED_TYPES = ["image/jpeg", "image/png", "image/webp"];
const ACCEPTED_EXTENSION = /\.(jpe?g|png|webp)$/i;

function clamp(value, min, max) {
    if (max < min) return max;
    return Math.min(Math.max(value, min), max);
}

function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), type, quality);
    });
}

function loadImageElement(src) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error("Gambar tidak bisa dibaca."));
        image.src = src;
    });
}

/**
 * Decode file menjadi kanvas. `createImageBitmap` dipakai lebih dulu agar
 * orientasi EXIF foto kamera langsung diterapkan; kalau tidak didukung,
 * fallback ke elemen <img> yang juga menghormati EXIF di browser modern.
 */
async function decodeToCanvas(file) {
    let source = null;

    if (typeof createImageBitmap === "function") {
        try {
            source = await createImageBitmap(file, {
                imageOrientation: "from-image",
            });
        } catch {
            source = null;
        }
    }

    if (!source) {
        const objectUrl = URL.createObjectURL(file);
        try {
            source = await loadImageElement(objectUrl);
        } finally {
            URL.revokeObjectURL(objectUrl);
        }
    }

    const width = source.width || source.naturalWidth || 0;
    const height = source.height || source.naturalHeight || 0;

    if (!width || !height) {
        if (typeof source.close === "function") source.close();
        throw new Error("Gambar tidak bisa dibaca.");
    }

    const scale = Math.min(1, MAX_PREVIEW_SIDE / Math.max(width, height));
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));

    const context = canvas.getContext("2d");
    if (!context) {
        if (typeof source.close === "function") source.close();
        throw new Error("Browser tidak mendukung pengolahan gambar.");
    }

    context.imageSmoothingQuality = "high";
    context.drawImage(source, 0, 0, canvas.width, canvas.height);

    if (typeof source.close === "function") source.close();

    return canvas;
}

export function initAvatarCropper() {
    const dialog = document.getElementById("avatar-cropper");
    if (!dialog) return;

    const input = document.getElementById("avatar-input");
    const preview = document.getElementById("avatar-preview");
    const removeInput = document.getElementById("remove-avatar-input");
    const removeButton = document.getElementById("btn-remove-avatar");
    const stage = dialog.querySelector("[data-crop-stage]");
    const canvas = dialog.querySelector("[data-crop-canvas]");
    const zoomInput = dialog.querySelector("[data-crop-zoom]");
    const zoomLabel = dialog.querySelector("[data-crop-zoom-label]");
    const confirmButton = dialog.querySelector("[data-crop-confirm]");
    const cancelButtons = [...dialog.querySelectorAll("[data-crop-cancel]")];
    const dialogError = dialog.querySelector("[data-crop-error]");
    const cardError = document.querySelector("[data-avatar-crop-error]");
    const defaultAvatar = dialog.dataset.defaultAvatar || preview?.src || "";

    if (!input || !preview || !stage || !canvas) return;

    const context = canvas.getContext("2d");
    if (!context) return;

    let sourceWidth = 0;
    let sourceHeight = 0;
    let stageWidth = 0;
    let stageHeight = 0;
    let baseScale = 1;
    let zoom = 1;
    let maxZoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let committedFile = null;
    let previewUrl = null;
    let busy = false;

    const pointers = new Map();
    let dragPoint = null;
    let pinchState = null;

    /* ------------------------------------------------------------ helpers */

    function pointerPoint(event) {
        const rect = stage.getBoundingClientRect();

        return {
            x: event.clientX - rect.left,
            y: event.clientY - rect.top,
        };
    }

    function setInputFiles(file) {
        if (typeof DataTransfer === "undefined") return;

        const transfer = new DataTransfer();
        if (file) transfer.items.add(file);
        input.files = transfer.files;
    }

    function restoreCommitted() {
        setInputFiles(committedFile);
    }

    function showError(message) {
        const target = dialog.open ? dialogError : cardError;
        if (!target) return;

        target.textContent = message;
        target.classList.remove("hidden");
    }

    function clearErrors() {
        [dialogError, cardError].forEach((node) => {
            if (!node) return;
            node.textContent = "";
            node.classList.add("hidden");
        });
    }

    function recalculate() {
        stageWidth = Math.max(1, stage.clientWidth);
        stageHeight = Math.max(1, stage.clientHeight);
        baseScale = Math.max(stageWidth / sourceWidth, stageHeight / sourceHeight);
        maxZoom = Math.max(
            1,
            Math.min(
                MAX_ZOOM,
                Math.min(sourceWidth, sourceHeight) / MIN_CROP_SOURCE_SIDE,
            ),
        );
        zoom = clamp(zoom, 1, maxZoom);
        zoomInput.min = "1";
        zoomInput.max = String(maxZoom);
        zoomInput.disabled = maxZoom <= 1.001;
    }

    function clampOffsets() {
        const scale = baseScale * zoom;
        offsetX = clamp(offsetX, stageWidth - sourceWidth * scale, 0);
        offsetY = clamp(offsetY, stageHeight - sourceHeight * scale, 0);
    }

    function render() {
        const scale = baseScale * zoom;
        canvas.style.width = `${sourceWidth}px`;
        canvas.style.height = `${sourceHeight}px`;
        canvas.style.transform = `translate3d(${offsetX}px, ${offsetY}px, 0) scale(${scale})`;
        zoomInput.value = String(zoom);
        zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
    }

    function resetView() {
        recalculate();
        zoom = 1;
        const scale = baseScale * zoom;
        offsetX = (stageWidth - sourceWidth * scale) / 2;
        offsetY = (stageHeight - sourceHeight * scale) / 2;
        clampOffsets();
        render();
    }

    function recenter() {
        const previousScale = baseScale * zoom;
        const centerX = (stageWidth / 2 - offsetX) / previousScale;
        const centerY = (stageHeight / 2 - offsetY) / previousScale;

        recalculate();

        const scale = baseScale * zoom;
        offsetX = stageWidth / 2 - centerX * scale;
        offsetY = stageHeight / 2 - centerY * scale;
        clampOffsets();
        render();
    }

    function zoomAt(nextZoom, focalX, focalY) {
        const previousScale = baseScale * zoom;
        const sourceX = (focalX - offsetX) / previousScale;
        const sourceY = (focalY - offsetY) / previousScale;

        zoom = clamp(nextZoom, 1, maxZoom);

        const scale = baseScale * zoom;
        offsetX = focalX - sourceX * scale;
        offsetY = focalY - sourceY * scale;
        clampOffsets();
        render();
    }

    function teardownSource() {
        sourceWidth = 0;
        sourceHeight = 0;
        canvas.width = 0;
        canvas.height = 0;
        canvas.style.transform = "";
        pointers.clear();
        dragPoint = null;
        pinchState = null;
    }

    function openDialog() {
        clearErrors();

        if (typeof dialog.showModal === "function") {
            dialog.showModal();
        } else {
            dialog.setAttribute("open", "");
        }

        requestAnimationFrame(() => {
            resetView();
            stage.focus({ preventScroll: true });
        });
    }

    function closeDialog() {
        if (typeof dialog.close === "function") {
            dialog.close();
        } else {
            dialog.removeAttribute("open");
        }

        restoreCommitted();
        clearErrors();
        teardownSource();
    }

    /* -------------------------------------------------------------- crop */

    async function loadFile(file) {
        const decoded = await decodeToCanvas(file);

        canvas.width = decoded.width;
        canvas.height = decoded.height;
        context.imageSmoothingQuality = "high";
        context.drawImage(decoded, 0, 0);

        sourceWidth = canvas.width;
        sourceHeight = canvas.height;
    }

    async function renderCrop() {
        const scale = baseScale * zoom;
        const sourceX = clamp((0 - offsetX) / scale, 0, sourceWidth);
        const sourceY = clamp((0 - offsetY) / scale, 0, sourceHeight);
        const sourceSide = Math.min(
            stageWidth / scale,
            sourceWidth - sourceX,
            sourceHeight - sourceY,
        );

        if (sourceSide <= 1) {
            throw new Error("Area crop terlalu kecil.");
        }

        const targetBytes = 1.9 * 1024 * 1024;
        const hardLimitBytes = 2 * 1024 * 1024;
        let outputSide = Math.max(
            1,
            Math.min(MAX_OUTPUT_SIDE, Math.round(sourceSide)),
        );

        // Ulangi dengan kanvas lebih kecil bila hasil masih melebihi batas
        // validasi backend (2 MB). Area crop tidak berubah, hanya resolusinya.
        while (true) {
            const output = document.createElement("canvas");
            output.width = outputSide;
            output.height = outputSide;

            const outputContext = output.getContext("2d");
            if (!outputContext) {
                throw new Error("Browser tidak mendukung pengolahan gambar.");
            }

            outputContext.imageSmoothingQuality = "high";
            outputContext.drawImage(
                canvas,
                sourceX,
                sourceY,
                sourceSide,
                sourceSide,
                0,
                0,
                outputSide,
                outputSide,
            );

            let quality = 0.9;
            let blob = await canvasToBlob(output, "image/webp", quality);

            if (blob) {
                while (blob.size > targetBytes && quality > 0.5) {
                    quality -= 0.1;
                    blob = await canvasToBlob(output, "image/webp", quality);
                }
            } else {
                // Browser tanpa dukungan WebP: pakai PNG.
                blob = await canvasToBlob(output, "image/png");
            }

            if (!blob) {
                throw new Error("Gagal membuat file foto.");
            }

            if (blob.size <= hardLimitBytes) {
                return blob;
            }

            const nextSide = Math.floor(outputSide * 0.85);
            if (nextSide < 64) {
                throw new Error(
                    "Hasil foto masih melebihi 2 MB. Coba pilih area yang lebih kecil.",
                );
            }

            outputSide = nextSide;
        }
    }

    async function handleFile(file) {
        clearErrors();

        if (!file) {
            restoreCommitted();
            return;
        }

        const accepted =
            ACCEPTED_TYPES.includes(file.type) ||
            ACCEPTED_EXTENSION.test(file.name);

        if (!accepted) {
            showError("Format foto harus JPG, PNG, atau WEBP.");
            restoreCommitted();
            return;
        }

        if (file.size > MAX_SOURCE_BYTES) {
            showError("Ukuran foto maksimal 10 MB.");
            restoreCommitted();
            return;
        }

        try {
            await loadFile(file);
            openDialog();
        } catch (error) {
            showError(error?.message || "Gambar tidak bisa dibaca.");
            restoreCommitted();
        }
    }

    async function confirmCrop() {
        if (busy || !sourceWidth || !sourceHeight) return;

        busy = true;
        confirmButton.disabled = true;
        const label = confirmButton.textContent;
        confirmButton.textContent = "Memproses...";

        try {
            const blob = await renderCrop();
            if (!blob) throw new Error("Gagal membuat file foto.");

            const extension = blob.type === "image/webp" ? "webp" : "png";
            const file = new File([blob], `avatar.${extension}`, {
                type: blob.type || "image/png",
                lastModified: Date.now(),
            });

            committedFile = file;
            setInputFiles(file);

            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(blob);
            preview.src = previewUrl;

            if (removeInput) removeInput.value = "0";

            if (typeof dialog.close === "function") {
                dialog.close();
            } else {
                dialog.removeAttribute("open");
            }

            clearErrors();
            teardownSource();
        } catch (error) {
            showError(error?.message || "Gagal memproses foto.");
        } finally {
            busy = false;
            confirmButton.disabled = false;
            confirmButton.textContent = label;
        }
    }

    /* ------------------------------------------------------------ events */

    input.addEventListener("change", () => {
        const file = input.files?.[0] ?? null;

        // Kosongkan value agar memilih file yang sama tetap memicu change.
        input.value = "";
        handleFile(file);
    });

    cancelButtons.forEach((button) => {
        button.addEventListener("click", closeDialog);
    });

    confirmButton?.addEventListener("click", confirmCrop);

    dialog.addEventListener("cancel", (event) => {
        event.preventDefault();
        closeDialog();
    });

    zoomInput.addEventListener("input", () => {
        const value = Number.parseFloat(zoomInput.value);
        if (Number.isFinite(value)) {
            zoomAt(value, stageWidth / 2, stageHeight / 2);
        }
    });

    stage.addEventListener("pointerdown", (event) => {
        if (!dialog.open || !sourceWidth) return;
        if (event.pointerType === "mouse" && event.button !== 0) return;

        stage.setPointerCapture?.(event.pointerId);
        pointers.set(event.pointerId, pointerPoint(event));

        if (pointers.size === 1) {
            dragPoint = pointerPoint(event);
            pinchState = null;
        } else if (pointers.size === 2) {
            const [first, second] = [...pointers.values()];
            const midpointX = (first.x + second.x) / 2;
            const midpointY = (first.y + second.y) / 2;
            const scale = baseScale * zoom;

            pinchState = {
                distance: Math.max(
                    1,
                    Math.hypot(first.x - second.x, first.y - second.y),
                ),
                zoom,
                sourceX: (midpointX - offsetX) / scale,
                sourceY: (midpointY - offsetY) / scale,
            };
            dragPoint = null;
        }
    });

    stage.addEventListener("pointermove", (event) => {
        if (!pointers.has(event.pointerId)) return;

        const point = pointerPoint(event);
        pointers.set(event.pointerId, point);

        if (pointers.size >= 2 && pinchState) {
            const [first, second] = [...pointers.values()];
            const midpointX = (first.x + second.x) / 2;
            const midpointY = (first.y + second.y) / 2;
            const distance = Math.max(
                1,
                Math.hypot(first.x - second.x, first.y - second.y),
            );
            const nextZoom = clamp(
                pinchState.zoom * (distance / pinchState.distance),
                1,
                maxZoom,
            );

            zoom = nextZoom;
            const scale = baseScale * zoom;
            offsetX = midpointX - pinchState.sourceX * scale;
            offsetY = midpointY - pinchState.sourceY * scale;
            clampOffsets();
            render();
            return;
        }

        if (dragPoint) {
            offsetX += point.x - dragPoint.x;
            offsetY += point.y - dragPoint.y;
            dragPoint = point;
            clampOffsets();
            render();
        }
    });

    function endPointer(event) {
        pointers.delete(event.pointerId);

        if (pointers.size === 1) {
            dragPoint = [...pointers.values()][0];
            pinchState = null;
        } else if (pointers.size === 0) {
            dragPoint = null;
            pinchState = null;
        }
    }

    stage.addEventListener("pointerup", endPointer);
    stage.addEventListener("pointercancel", endPointer);

    stage.addEventListener(
        "wheel",
        (event) => {
            if (!dialog.open || !sourceWidth) return;

            event.preventDefault();
            const point = pointerPoint(event);
            const factor = event.deltaY < 0 ? 1.12 : 1 / 1.12;
            zoomAt(zoom * factor, point.x, point.y);
        },
        { passive: false },
    );

    stage.addEventListener("keydown", (event) => {
        if (!dialog.open || !sourceWidth) return;

        const step = 24;

        switch (event.key) {
            case "ArrowLeft":
                offsetX += step;
                break;
            case "ArrowRight":
                offsetX -= step;
                break;
            case "ArrowUp":
                offsetY += step;
                break;
            case "ArrowDown":
                offsetY -= step;
                break;
            case "+":
            case "=":
                zoomAt(zoom * 1.1, stageWidth / 2, stageHeight / 2);
                event.preventDefault();
                return;
            case "-":
            case "_":
                zoomAt(zoom / 1.1, stageWidth / 2, stageHeight / 2);
                event.preventDefault();
                return;
            case "0":
                resetView();
                event.preventDefault();
                return;
            default:
                return;
        }

        event.preventDefault();
        clampOffsets();
        render();
    });

    stage.addEventListener("dblclick", () => {
        if (dialog.open && sourceWidth) resetView();
    });

    window.addEventListener("resize", () => {
        if (dialog.open && sourceWidth) recenter();
    });

    removeButton?.addEventListener("click", () => {
        committedFile = null;
        setInputFiles(null);

        if (removeInput) removeInput.value = "1";

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        if (defaultAvatar) preview.src = defaultAvatar;

        clearErrors();
    });
}
