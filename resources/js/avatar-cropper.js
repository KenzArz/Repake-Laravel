/**
 * Crop avatar persegi sebelum diunggah.
 *
 * Alur:
 * - File dipilih dari input `#avatar-input`.
 * - Gambar didecode ke kanvas pratinjau (maks 2048 px) agar hemat memori.
 * - Seluruh foto ditampilkan (contain). Kotak crop persegi bisa digeser
 *   di atas foto, dan bagian di luar kotak diredupkan.
 * - Zoom memperbesar foto di bawah kotak tanpa mengubah ukuran kotak.
 * - Saat dikonfirmasi, area kotak dirender ke kanvas output (maks 1024 px,
 *   tanpa upscale) lalu dipasang kembali ke input file melalui DataTransfer.
 */

const MAX_SOURCE_BYTES = 10 * 1024 * 1024;
const MAX_PREVIEW_SIDE = 2048;
const MAX_OUTPUT_SIDE = 1024;
const MIN_CROP_SOURCE_SIDE = 160;
const MAX_ZOOM = 4;
const SCRIM_COLOR = "rgba(17, 24, 39, 0.45)";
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
    const viewport = dialog.querySelector("[data-crop-viewport]");
    const stage = dialog.querySelector("[data-crop-stage]");
    const canvas = dialog.querySelector("[data-crop-canvas]");
    const frame = dialog.querySelector("[data-crop-frame]");
    const zoomInput = dialog.querySelector("[data-crop-zoom]");
    const zoomLabel = dialog.querySelector("[data-crop-zoom-label]");
    const confirmButton = dialog.querySelector("[data-crop-confirm]");
    const cancelButtons = [...dialog.querySelectorAll("[data-crop-cancel]")];
    const dialogError = dialog.querySelector("[data-crop-error]");
    const cardError = document.querySelector("[data-avatar-crop-error]");
    const defaultAvatar = dialog.dataset.defaultAvatar || preview?.src || "";

    if (
        !input ||
        !preview ||
        !viewport ||
        !stage ||
        !canvas ||
        !frame ||
        !zoomInput ||
        !zoomLabel ||
        !confirmButton
    ) {
        return;
    }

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
    let frameSize = 0;
    let frameLeft = 0;
    let frameTop = 0;
    let committedFile = null;
    let previewUrl = null;
    let busy = false;
    let loadToken = 0;

    const pointers = new Map();
    let frameDrag = null;
    let pinchState = null;

    frame.style.boxShadow = `inset 0 0 0 2px rgba(255, 255, 255, 0.9), 0 0 0 9999px ${SCRIM_COLOR}`;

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

    /**
     * Panggung mengikuti rasio foto supaya seluruh gambar tampil. Tinggi
     * dibatasi agar dialog tetap muat di layar; kotak crop adalah persegi
     * sebesar sisi terpendek panggung.
     */
    function measureStage() {
        if (!sourceWidth || !sourceHeight) return;

        const aspect = sourceWidth / sourceHeight;
        const availableWidth = Math.max(
            160,
            viewport.clientWidth || stage.clientWidth || 320,
        );
        const maxHeight = clamp(
            Math.round(window.innerHeight * 0.5),
            180,
            420,
        );

        let width = availableWidth;
        let height = width / aspect;

        if (height > maxHeight) {
            height = maxHeight;
            width = height * aspect;
        }

        stageWidth = Math.max(1, Math.round(width));
        stageHeight = Math.max(1, Math.round(height));
        stage.style.width = `${stageWidth}px`;
        stage.style.height = `${stageHeight}px`;

        // `max` (bukan `min`) mencegah celah 1 px akibat pembulatan.
        baseScale = Math.max(
            stageWidth / sourceWidth,
            stageHeight / sourceHeight,
        );
        frameSize = Math.max(1, Math.round(Math.min(stageWidth, stageHeight)));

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

    function layoutFrame() {
        frame.style.width = `${frameSize}px`;
        frame.style.height = `${frameSize}px`;
        frame.style.left = `${frameLeft}px`;
        frame.style.top = `${frameTop}px`;
    }

    function clampImage() {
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
        layoutFrame();
    }

    function centerImage() {
        const scale = baseScale * zoom;
        offsetX = (stageWidth - sourceWidth * scale) / 2;
        offsetY = (stageHeight - sourceHeight * scale) / 2;
        clampImage();
    }

    function resetView() {
        zoom = 1;
        frameLeft = Math.round((stageWidth - frameSize) / 2);
        frameTop = Math.round((stageHeight - frameSize) / 2);
        centerImage();
        render();
    }

    /**
     * Zoom berpusat di tengah kotak crop supaya bagian yang sedang dipilih
     * tidak bergeser saat slider digerakkan.
     */
    function zoomAt(nextZoom) {
        const centerX = frameLeft + frameSize / 2;
        const centerY = frameTop + frameSize / 2;
        const previousScale = baseScale * zoom;
        const sourceX = (centerX - offsetX) / previousScale;
        const sourceY = (centerY - offsetY) / previousScale;

        zoom = clamp(nextZoom, 1, maxZoom);

        const scale = baseScale * zoom;
        offsetX = centerX - sourceX * scale;
        offsetY = centerY - sourceY * scale;
        clampImage();
        render();
    }

    function moveFrame(nextLeft, nextTop) {
        frameLeft = clamp(nextLeft, 0, stageWidth - frameSize);
        frameTop = clamp(nextTop, 0, stageHeight - frameSize);
        layoutFrame();
    }

    function recenter() {
        if (!sourceWidth || !sourceHeight) return;

        const scaleBefore = baseScale * zoom;
        const centerXBefore = frameLeft + frameSize / 2;
        const centerYBefore = frameTop + frameSize / 2;
        const sourceX = (centerXBefore - offsetX) / scaleBefore;
        const sourceY = (centerYBefore - offsetY) / scaleBefore;
        const relativeX = centerXBefore / Math.max(1, stageWidth);
        const relativeY = centerYBefore / Math.max(1, stageHeight);

        measureStage();

        const centerX = relativeX * stageWidth;
        const centerY = relativeY * stageHeight;
        frameLeft = clamp(
            Math.round(centerX - frameSize / 2),
            0,
            stageWidth - frameSize,
        );
        frameTop = clamp(
            Math.round(centerY - frameSize / 2),
            0,
            stageHeight - frameSize,
        );

        const scale = baseScale * zoom;
        offsetX = centerX - sourceX * scale;
        offsetY = centerY - sourceY * scale;
        clampImage();
        render();
    }

    function teardownSource() {
        sourceWidth = 0;
        sourceHeight = 0;
        canvas.width = 0;
        canvas.height = 0;
        canvas.style.transform = "";
        pointers.clear();
        frameDrag = null;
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
            measureStage();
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

    function applySource(decoded) {
        canvas.width = decoded.width;
        canvas.height = decoded.height;
        context.imageSmoothingQuality = "high";
        context.drawImage(decoded, 0, 0);

        sourceWidth = canvas.width;
        sourceHeight = canvas.height;
    }

    async function renderCrop() {
        const scale = baseScale * zoom;
        const sourceX = clamp(
            (frameLeft - offsetX) / scale,
            0,
            Math.max(0, sourceWidth - 1),
        );
        const sourceY = clamp(
            (frameTop - offsetY) / scale,
            0,
            Math.max(0, sourceHeight - 1),
        );
        const sourceSide = Math.min(
            frameSize / scale,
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

        const token = ++loadToken;

        try {
            const decoded = await decodeToCanvas(file);
            if (token !== loadToken) return;

            applySource(decoded);
            openDialog();
        } catch (error) {
            if (token !== loadToken) return;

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

    confirmButton.addEventListener("click", confirmCrop);

    dialog.addEventListener("cancel", (event) => {
        event.preventDefault();
        closeDialog();
    });

    zoomInput.addEventListener("input", () => {
        const value = Number.parseFloat(zoomInput.value);
        if (Number.isFinite(value)) zoomAt(value);
    });

    stage.addEventListener("pointerdown", (event) => {
        if (!dialog.open || !sourceWidth) return;
        if (event.pointerType === "mouse" && event.button !== 0) return;

        try {
            stage.setPointerCapture?.(event.pointerId);
        } catch {
            // Pointer sintetis / sudah lepas: abaikan, drag tetap jalan.
        }

        const point = pointerPoint(event);
        pointers.set(event.pointerId, point);

        if (pointers.size === 1) {
            frameDrag = {
                id: event.pointerId,
                startX: point.x,
                startY: point.y,
                left: frameLeft,
                top: frameTop,
            };
            pinchState = null;
        } else if (pointers.size === 2) {
            const [first, second] = [...pointers.values()];
            pinchState = {
                distance: Math.max(
                    1,
                    Math.hypot(first.x - second.x, first.y - second.y),
                ),
                zoom,
            };
            frameDrag = null;
        }
    });

    stage.addEventListener("pointermove", (event) => {
        if (!pointers.has(event.pointerId)) return;

        const point = pointerPoint(event);
        pointers.set(event.pointerId, point);

        if (pointers.size >= 2 && pinchState) {
            const [first, second] = [...pointers.values()];
            const distance = Math.max(
                1,
                Math.hypot(first.x - second.x, first.y - second.y),
            );

            zoomAt(pinchState.zoom * (distance / pinchState.distance));
            return;
        }

        if (frameDrag && frameDrag.id === event.pointerId) {
            moveFrame(
                frameDrag.left + (point.x - frameDrag.startX),
                frameDrag.top + (point.y - frameDrag.startY),
            );
        }
    });

    function endPointer(event) {
        pointers.delete(event.pointerId);

        if (pointers.size === 1) {
            const [id, point] = [...pointers.entries()][0];
            frameDrag = {
                id,
                startX: point.x,
                startY: point.y,
                left: frameLeft,
                top: frameTop,
            };
            pinchState = null;
        } else if (pointers.size === 0) {
            frameDrag = null;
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
            const factor = event.deltaY < 0 ? 1.12 : 1 / 1.12;
            zoomAt(zoom * factor);
        },
        { passive: false },
    );

    stage.addEventListener("keydown", (event) => {
        if (!dialog.open || !sourceWidth) return;

        const step = event.shiftKey ? 48 : 16;

        switch (event.key) {
            case "ArrowLeft":
                moveFrame(frameLeft - step, frameTop);
                break;
            case "ArrowRight":
                moveFrame(frameLeft + step, frameTop);
                break;
            case "ArrowUp":
                moveFrame(frameLeft, frameTop - step);
                break;
            case "ArrowDown":
                moveFrame(frameLeft, frameTop + step);
                break;
            case "+":
            case "=":
                zoomAt(zoom * 1.1);
                break;
            case "-":
            case "_":
                zoomAt(zoom / 1.1);
                break;
            case "0":
                resetView();
                break;
            default:
                return;
        }

        event.preventDefault();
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
