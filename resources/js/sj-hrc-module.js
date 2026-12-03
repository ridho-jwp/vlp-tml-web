const moduleForm = document.querySelector('[data-sj-hrc-form]');

if (moduleForm) {
    const imageInput = moduleForm.querySelector('#sj-hrc-images');
    const status = moduleForm.querySelector('[data-scan-status]');
    const previews = moduleForm.querySelector('[data-scan-previews]');
    const emptyPreview = moduleForm.querySelector('[data-scan-empty]');
    const processedFiles = [];
    const previewObjectUrls = [];
    const existingPageCount = Number(moduleForm.dataset.existingImageCount || 0);
    const photoSourceDialog = document.querySelector('[data-photo-source-dialog]');
    const cameraDialog = document.querySelector('[data-camera-dialog]');
    const cameraVideo = cameraDialog.querySelector('[data-camera-video]');
    const cameraPlaceholder = cameraDialog.querySelector('[data-camera-placeholder]');
    const cameraError = cameraDialog.querySelector('[data-camera-error]');
    const cameraCapture = cameraDialog.querySelector('[data-camera-capture]');
    const cropPreviewDialog = document.getElementById('sj-hrc-crop-preview-dialog');
    const cropResultPreview = cropPreviewDialog.querySelector('[data-crop-result-preview]');
    const cropResultZoom = cropPreviewDialog.querySelector('[data-crop-result-zoom]');
    let cameraStream = null;
    let cvPromise;

    function loadOpenCv() {
        if (!cvPromise) {
            let timeoutId;
            const loading = import('@techstark/opencv-js').then(async ({ default: cvModule }) => {
                if (cvModule instanceof Promise) return cvModule;
                if (cvModule.Mat) return cvModule;

                await new Promise((resolve, reject) => {
                    cvModule.onRuntimeInitialized = resolve;
                    cvModule.onAbort = reject;
                });

                return cvModule;
            });
            const timeout = new Promise((_, reject) => {
                timeoutId = window.setTimeout(
                    () => reject(new Error('Peningkatan otomatis terlalu lama. Lanjutkan dengan crop manual.')),
                    15000
                );
            });

            cvPromise = Promise.race([loading, timeout])
                .finally(() => window.clearTimeout(timeoutId))
                .catch(error => {
                    cvPromise = undefined;
                    throw error;
                });
        }

        return cvPromise;
    }

    function loadImage(file) {
        return new Promise((resolve, reject) => {
            const image = new Image();
            const url = URL.createObjectURL(file);
            image.onload = () => {
                resolve({ image, url });
            };
            image.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('Gambar tidak dapat dibuka.'));
            };
            image.src = url;
        });
    }

    function distance(first, second) {
        return Math.hypot(first.x - second.x, first.y - second.y);
    }

    function orderCorners(points) {
        const sum = point => point.x + point.y;
        const difference = point => point.y - point.x;

        return [
            points.reduce((best, point) => sum(point) < sum(best) ? point : best),
            points.reduce((best, point) => difference(point) < difference(best) ? point : best),
            points.reduce((best, point) => sum(point) > sum(best) ? point : best),
            points.reduce((best, point) => difference(point) > difference(best) ? point : best),
        ];
    }

    function autoCrop(image, cv) {
        const source = cv.imread(image);
        const width = Math.min(source.cols, 1600);
        const scale = width / source.cols;
        const working = new cv.Mat();
        const gray = new cv.Mat();
        const blurred = new cv.Mat();
        const edges = new cv.Mat();
        const contours = new cv.MatVector();
        const hierarchy = new cv.Mat();
        let bestPoints = null;
        let bestArea = 0;

        try {
            cv.resize(source, working, new cv.Size(width, Math.round(source.rows * scale)), 0, 0, cv.INTER_AREA);
            cv.cvtColor(working, gray, cv.COLOR_RGBA2GRAY);
            cv.GaussianBlur(gray, blurred, new cv.Size(5, 5), 0);
            cv.Canny(blurred, edges, 50, 150);
            cv.findContours(edges, contours, hierarchy, cv.RETR_LIST, cv.CHAIN_APPROX_SIMPLE);

            for (let index = 0; index < contours.size(); index += 1) {
                const contour = contours.get(index);
                const approximation = new cv.Mat();

                try {
                    cv.approxPolyDP(contour, approximation, cv.arcLength(contour, true) * 0.02, true);
                    if (approximation.rows !== 4 || !cv.isContourConvex(approximation)) continue;

                    const area = cv.contourArea(approximation);
                    if (area <= bestArea || area < working.cols * working.rows * 0.12) continue;

                    const coordinates = approximation.data32S;
                    bestPoints = [
                        { x: coordinates[0], y: coordinates[1] },
                        { x: coordinates[2], y: coordinates[3] },
                        { x: coordinates[4], y: coordinates[5] },
                        { x: coordinates[6], y: coordinates[7] },
                    ];
                    bestArea = area;
                } finally {
                    contour.delete();
                    approximation.delete();
                }
            }

            if (!bestPoints) return null;

            const [topLeft, topRight, bottomRight, bottomLeft] = orderCorners(bestPoints);
            const outputWidth = Math.round(Math.max(
                distance(topLeft, topRight),
                distance(bottomLeft, bottomRight)
            ));
            const outputHeight = Math.round(Math.max(
                distance(topLeft, bottomLeft),
                distance(topRight, bottomRight)
            ));

            if (outputWidth < 32 || outputHeight < 32) return null;

            const sourceCorners = cv.matFromArray(4, 1, cv.CV_32FC2, [
                topLeft.x, topLeft.y,
                topRight.x, topRight.y,
                bottomRight.x, bottomRight.y,
                bottomLeft.x, bottomLeft.y,
            ]);
            const targetCorners = cv.matFromArray(4, 1, cv.CV_32FC2, [
                0, 0,
                outputWidth - 1, 0,
                outputWidth - 1, outputHeight - 1,
                0, outputHeight - 1,
            ]);
            const transform = cv.getPerspectiveTransform(sourceCorners, targetCorners);
            const warped = new cv.Mat();
            const enhanced = new cv.Mat();
            const canvas = document.createElement('canvas');

            try {
                cv.warpPerspective(working, warped, transform, new cv.Size(outputWidth, outputHeight));
                cv.convertScaleAbs(warped, enhanced, 1.05, 2);
                cv.imshow(canvas, enhanced);
            } finally {
                sourceCorners.delete();
                targetCorners.delete();
                transform.delete();
                warped.delete();
                enhanced.delete();
            }

            return canvas;
        } finally {
            source.delete();
            working.delete();
            gray.delete();
            blurred.delete();
            edges.delete();
            contours.delete();
            hierarchy.delete();
        }
    }

    function canvasToFile(canvas, pageNumber) {
        const maxDimension = 2400;
        const scale = Math.min(1, maxDimension / Math.max(canvas.width, canvas.height));
        const output = document.createElement('canvas');
        output.width = Math.max(1, Math.round(canvas.width * scale));
        output.height = Math.max(1, Math.round(canvas.height * scale));
        output.getContext('2d').drawImage(canvas, 0, 0, output.width, output.height);

        return new Promise((resolve, reject) => {
            output.toBlob(blob => {
                if (!blob) {
                    reject(new Error('Gagal menghasilkan gambar scan.'));
                    return;
                }

                resolve(new File([blob], `sj-hrc-page-${pageNumber}.jpg`, {
                    type: 'image/jpeg',
                    lastModified: Date.now(),
                }));
            }, 'image/jpeg', 0.92);
        });
    }

    function manualCrop(image, sourceUrl) {
        const dialog = document.getElementById('sj-hrc-manual-crop-dialog');
        const stage = dialog.querySelector('[data-crop-stage]');
        const preview = dialog.querySelector('[data-crop-image]');
        const selection = dialog.querySelector('[data-crop-selection]');
        const error = dialog.querySelector('[data-crop-error]');

        return new Promise(resolve => {
            let gesture = null;
            let cropBounds = null;
            let settled = false;

            const finish = file => {
                if (settled) return;
                settled = true;
                dialog.removeEventListener('close', onClose);
                stage.removeEventListener('pointerdown', onPointerDown);
                stage.removeEventListener('pointermove', onPointerMove);
                stage.removeEventListener('pointerup', onPointerUp);
                stage.removeEventListener('pointercancel', onPointerCancel);
                dialog.close();
                resolve(file);
            };

            const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
            const imageArea = () => {
                const imageBounds = preview.getBoundingClientRect();
                const stageBounds = stage.getBoundingClientRect();
                return {
                    left: imageBounds.left - stageBounds.left,
                    top: imageBounds.top - stageBounds.top,
                    width: imageBounds.width,
                    height: imageBounds.height,
                };
            };
            const localPoint = event => {
                const bounds = preview.getBoundingClientRect();
                const area = imageArea();
                return {
                    x: area.left + clamp(event.clientX - bounds.left, 0, bounds.width),
                    y: area.top + clamp(event.clientY - bounds.top, 0, bounds.height),
                };
            };

            const showBounds = (first, second) => {
                const left = Math.min(first.x, second.x);
                const top = Math.min(first.y, second.y);
                const width = Math.abs(first.x - second.x);
                const height = Math.abs(first.y - second.y);
                selection.style.left = `${left}px`;
                selection.style.top = `${top}px`;
                selection.style.width = `${width}px`;
                selection.style.height = `${height}px`;
                selection.classList.toggle('hidden', width < 2 || height < 2);
                cropBounds = { left, top, width, height };
            };

            const resizeBounds = (bounds, handle, point) => {
                const area = imageArea();
                let left = bounds.left;
                let right = bounds.left + bounds.width;
                let top = bounds.top;
                let bottom = bounds.top + bounds.height;

                if (handle.includes('w')) left = clamp(point.x, area.left, right - 20);
                if (handle.includes('e')) right = clamp(point.x, left + 20, area.left + area.width);
                if (handle.includes('n')) top = clamp(point.y, area.top, bottom - 20);
                if (handle.includes('s')) bottom = clamp(point.y, top + 20, area.top + area.height);

                return { left, top, width: right - left, height: bottom - top };
            };

            const onPointerDown = event => {
                if (event.button !== 0) return;
                event.preventDefault();
                const point = localPoint(event);
                const originalBounds = cropBounds ? { ...cropBounds } : null;
                const handle = event.target.closest('[data-crop-handle]')?.dataset.cropHandle;
                const isInsideSelection = cropBounds
                    && point.x >= cropBounds.left
                    && point.x <= cropBounds.left + cropBounds.width
                    && point.y >= cropBounds.top
                    && point.y <= cropBounds.top + cropBounds.height;

                if (handle && cropBounds) {
                    gesture = { type: 'resize', handle, bounds: { ...cropBounds }, originalBounds };
                } else if (isInsideSelection) {
                    gesture = {
                        type: 'move',
                        bounds: { ...cropBounds },
                        offsetX: point.x - cropBounds.left,
                        offsetY: point.y - cropBounds.top,
                        originalBounds,
                    };
                } else {
                    gesture = { type: 'draw', origin: point, originalBounds };
                    cropBounds = null;
                    showBounds(point, point);
                }

                stage.setPointerCapture(event.pointerId);
                error.classList.add('hidden');
            };
            const onPointerMove = event => {
                if (!gesture) return;
                const point = localPoint(event);

                if (gesture.type === 'draw') {
                    showBounds(gesture.origin, point);
                } else if (gesture.type === 'move') {
                    const area = imageArea();
                    const left = clamp(point.x - gesture.offsetX, area.left, area.left + area.width - gesture.bounds.width);
                    const top = clamp(point.y - gesture.offsetY, area.top, area.top + area.height - gesture.bounds.height);
                    showBounds(
                        { x: left, y: top },
                        { x: left + gesture.bounds.width, y: top + gesture.bounds.height }
                    );
                } else {
                    const resized = resizeBounds(gesture.bounds, gesture.handle, point);
                    showBounds(
                        { x: resized.left, y: resized.top },
                        { x: resized.left + resized.width, y: resized.top + resized.height }
                    );
                }
            };
            const onPointerUp = event => {
                if (!gesture) return;
                onPointerMove(event);
                if (gesture.type === 'draw' && (!cropBounds || cropBounds.width < 20 || cropBounds.height < 20)) {
                    cropBounds = null;
                    selection.classList.add('hidden');
                }
                gesture = null;
                if (stage.hasPointerCapture(event.pointerId)) stage.releasePointerCapture(event.pointerId);
            };
            const onPointerCancel = () => {
                if (!gesture) return;
                const previousBounds = gesture.originalBounds;
                gesture = null;
                if (previousBounds) {
                    showBounds(
                        { x: previousBounds.left, y: previousBounds.top },
                        { x: previousBounds.left + previousBounds.width, y: previousBounds.top + previousBounds.height }
                    );
                } else {
                    cropBounds = null;
                    selection.classList.add('hidden');
                }
            };
            const onClose = () => finish(null);

            stage.addEventListener('pointerdown', onPointerDown);
            stage.addEventListener('pointermove', onPointerMove);
            stage.addEventListener('pointerup', onPointerUp);
            stage.addEventListener('pointercancel', onPointerCancel);
            dialog.addEventListener('close', onClose);
            preview.src = sourceUrl;
            preview.onload = () => {
                selection.classList.add('hidden');
                stage.style.width = `${preview.clientWidth}px`;
                error.classList.add('hidden');
            };

            dialog.querySelector('[data-crop-cancel]').onclick = () => finish(null);
            dialog.querySelector('[data-crop-apply]').onclick = async () => {
                if (!cropBounds || cropBounds.width < 20 || cropBounds.height < 20) {
                    error.textContent = 'Tarik pada gambar untuk memilih area dokumen.';
                    error.classList.remove('hidden');
                    return;
                }

                const bounds = preview.getBoundingClientRect();
                const stageBounds = stage.getBoundingClientRect();
                const scaleX = image.naturalWidth / bounds.width;
                const scaleY = image.naturalHeight / bounds.height;
                const cropLeft = cropBounds.left - (bounds.left - stageBounds.left);
                const cropTop = cropBounds.top - (bounds.top - stageBounds.top);
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(cropBounds.width * scaleX);
                canvas.height = Math.round(cropBounds.height * scaleY);
                const context = canvas.getContext('2d');
                context.filter = 'contrast(105%) saturate(102%)';
                context.drawImage(
                    image,
                    Math.round(cropLeft * scaleX),
                    Math.round(cropTop * scaleY),
                    canvas.width,
                    canvas.height,
                    0,
                    0,
                    canvas.width,
                    canvas.height
                );

                try {
                    finish(await canvasToFile(canvas, processedFiles.length + 1));
                } catch (cropError) {
                    error.textContent = cropError.message;
                    error.classList.remove('hidden');
                }
            };

            dialog.showModal();
        });
    }

    function reviewCroppedFile(file) {
        const previewUrl = URL.createObjectURL(file);
        cropResultPreview.src = previewUrl;
        cropResultZoom.dataset.imageUrl = previewUrl;

        return new Promise(resolve => {
            let settled = false;
            const finish = choice => {
                if (settled) return;
                settled = true;
                cropPreviewDialog.removeEventListener('close', onClose);
                cropPreviewDialog.close();
                cropResultPreview.removeAttribute('src');
                cropResultZoom.removeAttribute('data-image-url');
                URL.revokeObjectURL(previewUrl);
                resolve(choice);
            };
            const onClose = () => finish('cancel');

            cropPreviewDialog.addEventListener('close', onClose);
            cropPreviewDialog.querySelector('[data-preview-use]').onclick = () => finish('use');
            cropPreviewDialog.querySelector('[data-preview-recrop]').onclick = () => finish('recrop');
            cropPreviewDialog.querySelector('[data-preview-cancel]').onclick = () => finish('cancel');
            cropPreviewDialog.showModal();
        });
    }

    function updateFileInput() {
        const transfer = new DataTransfer();
        processedFiles.forEach(file => transfer.items.add(file));
        imageInput.files = transfer.files;
    }

    function renderPreviews() {
        previewObjectUrls.forEach(url => URL.revokeObjectURL(url));
        previewObjectUrls.length = 0;
        previews.replaceChildren();
        emptyPreview.classList.toggle('hidden', processedFiles.length > 0);

        processedFiles.forEach((file, index) => {
            const card = document.createElement('div');
            card.className = 'overflow-hidden rounded-xl border border-border bg-background';

            const image = document.createElement('img');
            const previewUrl = URL.createObjectURL(file);
            previewObjectUrls.push(previewUrl);
            image.src = previewUrl;
            image.alt = `Hasil scan halaman ${index + 1}`;
            image.className = 'h-48 w-full rounded-lg object-contain transition group-hover:opacity-90';

            const zoom = document.createElement('button');
            zoom.type = 'button';
            zoom.dataset.imageZoom = '';
            zoom.dataset.imageUrl = previewUrl;
            zoom.dataset.imageAlt = image.alt;
            zoom.className = 'group block w-full bg-muted/30 p-2 text-start';
            zoom.append(image);

            const zoomHint = document.createElement('span');
            zoomHint.className = 'mt-2 block text-xs text-muted-foreground';
            zoomHint.textContent = 'Klik untuk memperbesar';
            zoom.append(zoomHint);

            const footer = document.createElement('div');
            footer.className = 'flex items-center justify-between border-t border-border px-3 py-2 text-sm';
            const label = document.createElement('span');
            label.className = 'font-medium';
            label.textContent = `Halaman ${existingPageCount + index + 1}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-ghost btn-sm text-destructive';
            remove.textContent = 'Hapus';
            remove.addEventListener('click', () => {
                processedFiles.splice(index, 1);
                updateFileInput();
                renderPreviews();
                status.textContent = `${processedFiles.length} halaman siap diunggah.`;
            });

            footer.append(label, remove);
            card.append(zoom, footer);
            previews.append(card);
        });
    }

    async function processIncomingFiles(incomingFiles) {
        if (!incomingFiles.length) return;

        if (existingPageCount + processedFiles.length + incomingFiles.length > 10) {
            status.textContent = 'Maksimal 10 halaman scan.';
            return;
        }

        const submitButton = moduleForm.querySelector('button[type="submit"]');
        if (submitButton) submitButton.disabled = true;
        imageInput.disabled = true;

        try {
            for (const file of incomingFiles) {
                if (file.size > 25 * 1024 * 1024) {
                    status.textContent = `${file.name}: ukuran gambar asli maksimal 25 MB.`;
                    continue;
                }

                status.textContent = `Memproses ${file.name} di perangkat ini...`;
                let loadedImage = null;

                try {
                    loadedImage = await loadImage(file);
                    const image = loadedImage.image;
                    let canvas = null;

                    try {
                        canvas = autoCrop(image, await loadOpenCv());
                    } catch (scanError) {
                        status.textContent = `Deteksi otomatis tidak berhasil: ${scanError.message}. Silakan crop manual.`;
                    }

                    let processedFile;
                    if (canvas) {
                        processedFile = await canvasToFile(canvas, processedFiles.length + 1);
                    } else {
                        const manualFile = await manualCrop(image, loadedImage.url);
                        if (!manualFile) {
                            status.textContent = `${file.name} dilewati. Pilih ulang jika ingin mencoba lagi.`;
                            continue;
                        }
                        processedFile = manualFile;
                    }

                    while (processedFile) {
                        status.textContent = 'Periksa hasil potongan sebelum menambahkan halaman.';
                        const review = await reviewCroppedFile(processedFile);
                        if (review === 'use') break;
                        if (review === 'cancel') {
                            processedFile = null;
                            break;
                        }

                        processedFile = await manualCrop(image, loadedImage.url);
                    }

                    if (!processedFile) {
                        status.textContent = `${file.name} dilewati.`;
                        continue;
                    }

                    processedFiles.push(processedFile);
                    updateFileInput();
                    renderPreviews();
                    status.textContent = `${existingPageCount + processedFiles.length} dari maksimal 10 halaman siap disimpan.`;
                } catch (processingError) {
                    status.textContent = `Gagal memproses ${file.name}: ${processingError.message}`;
                } finally {
                    if (loadedImage) URL.revokeObjectURL(loadedImage.url);
                }
            }
        } finally {
            if (submitButton) submitButton.disabled = false;
            imageInput.disabled = false;
        }
    }

    imageInput.addEventListener('change', async () => {
        const incomingFiles = Array.from(imageInput.files || []);
        if (incomingFiles.length) {
            status.textContent = `${incomingFiles.length} file dipilih. Menyiapkan pemrosesan...`;
        }
        imageInput.value = '';
        await processIncomingFiles(incomingFiles);
    });

    function stopCamera() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
            cameraStream = null;
        }
        cameraVideo.srcObject = null;
    }

    cameraDialog.addEventListener('close', () => {
        stopCamera();
        cameraVideo.classList.add('hidden');
        cameraPlaceholder.classList.remove('hidden');
        cameraCapture.disabled = true;
    });

    cameraDialog.querySelector('[data-camera-close]').addEventListener('click', () => cameraDialog.close());
    cameraDialog.addEventListener('click', event => {
        if (event.target === cameraDialog) cameraDialog.close();
    });

    function openPhotoSourceDialog() {
        if (existingPageCount + processedFiles.length >= 10) {
            status.textContent = 'Maksimal 10 halaman scan sudah tercapai.';
            return;
        }

        photoSourceDialog.showModal();
    }

    photoSourceDialog.querySelector('[data-photo-source-cancel]').addEventListener('click', () => photoSourceDialog.close());
    photoSourceDialog.addEventListener('click', event => {
        if (event.target === photoSourceDialog) photoSourceDialog.close();
    });

    moduleForm.querySelector('[data-photo-source-open]').addEventListener('click', openPhotoSourceDialog);
    photoSourceDialog.querySelector('[data-photo-source-file]').addEventListener('click', () => {
        photoSourceDialog.close();
        imageInput.value = '';
        imageInput.click();
    });

    async function openCamera() {
        if (existingPageCount + processedFiles.length >= 10) {
            status.textContent = 'Maksimal 10 halaman scan sudah tercapai.';
            return;
        }

        cameraError.classList.add('hidden');
        cameraError.textContent = '';
        cameraPlaceholder.textContent = 'Meminta izin untuk membuka kamera...';
        cameraPlaceholder.classList.remove('hidden');
        cameraVideo.classList.add('hidden');
        cameraDialog.showModal();

        try {
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                throw new Error('Kamera memerlukan HTTPS atau localhost pada browser yang mendukung kamera.');
            }

            const stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' } },
            });

            if (!cameraDialog.open) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }

            cameraStream = stream;
            cameraVideo.srcObject = stream;
            await cameraVideo.play();
            cameraPlaceholder.classList.add('hidden');
            cameraVideo.classList.remove('hidden');
            cameraCapture.disabled = false;
        } catch (cameraOpenError) {
            stopCamera();
            cameraPlaceholder.textContent = 'Kamera belum aktif.';
            cameraError.textContent = cameraOpenError.name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Izinkan kamera di browser atau pilih gambar dari perangkat.'
                : cameraOpenError.name === 'NotFoundError'
                    ? 'Kamera tidak ditemukan. Pilih gambar dari perangkat sebagai alternatif.'
                    : `Kamera tidak dapat dibuka: ${cameraOpenError.message}`;
            cameraError.classList.remove('hidden');
            status.textContent = cameraError.textContent;
        }
    }

    photoSourceDialog.querySelector('[data-photo-source-camera]').addEventListener('click', async () => {
        photoSourceDialog.close();
        await openCamera();
    });

    cameraCapture.addEventListener('click', async () => {
        if (!cameraVideo.videoWidth || !cameraVideo.videoHeight) {
            cameraError.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
            cameraError.classList.remove('hidden');
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = cameraVideo.videoWidth;
        canvas.height = cameraVideo.videoHeight;
        canvas.getContext('2d').drawImage(cameraVideo, 0, 0, canvas.width, canvas.height);

        try {
            const blob = await new Promise((resolve, reject) => {
                canvas.toBlob(result => {
                    if (!result) {
                        reject(new Error('Foto kamera tidak dapat diproses.'));
                        return;
                    }
                    resolve(result);
                }, 'image/jpeg', 0.94);
            });
            const photo = new File([blob], `sj-hrc-camera-${Date.now()}.jpg`, {
                type: 'image/jpeg',
                lastModified: Date.now(),
            });

            stopCamera();
            cameraDialog.close();
            await processIncomingFiles([photo]);
        } catch (cameraCaptureError) {
            cameraError.textContent = cameraCaptureError.message;
            cameraError.classList.remove('hidden');
        }
    });

    moduleForm.addEventListener('submit', event => {
        if (existingPageCount + processedFiles.length > 0) return;

        event.preventDefault();
        status.textContent = 'Tambahkan minimal satu foto surat jalan sebelum menyimpan.';
        moduleForm.querySelector('[data-photo-source-open]').focus();
    });

    window.addEventListener('pagehide', stopCamera, { once: true });

    renderPreviews();

    moduleForm.querySelector('[data-add-item]').addEventListener('click', () => {
        const template = document.getElementById('sj-hrc-item-template');
        const rows = moduleForm.querySelector('[data-item-rows]');
        const index = rows.querySelectorAll('[data-item-row]').length;
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach(input => {
            input.name = input.name.replaceAll('__INDEX__', String(index));
        });
        rows.append(fragment);
        renumberRows();
    });

    function renumberRows() {
        moduleForm.querySelectorAll('[data-item-row]').forEach((row, index) => {
            row.querySelector('[data-row-number]').textContent = String(index + 1);
            row.querySelector('[data-row-title]').textContent = `Batch ${index + 1}`;
            row.querySelector('[data-remove-item]').setAttribute('aria-label', `Hapus batch ${index + 1}`);
            row.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/items\[\d+\]/, `items[${index}]`);
            });
            row.querySelectorAll('[data-row-input]').forEach(input => {
                input.setAttribute('aria-label', `${input.dataset.rowInput} batch ${index + 1}`);
            });
        });
    }

    moduleForm.addEventListener('click', event => {
        const removeButton = event.target.closest('[data-remove-item]');
        if (!removeButton) return;

        const rows = moduleForm.querySelector('[data-item-rows]');
        if (rows.querySelectorAll('[data-item-row]').length === 1) {
            window.toast?.('Minimal harus ada satu baris item.');
            return;
        }

        removeButton.closest('[data-item-row]').remove();
        renumberRows();
    });
}

const imageViewer = document.querySelector('[data-image-viewer]');

if (imageViewer) {
    const viewerImage = imageViewer.querySelector('[data-image-viewer-image]');
    const viewerTitle = imageViewer.querySelector('[data-image-viewer-title]');

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-image-zoom]');
        if (trigger) {
            viewerImage.src = trigger.dataset.imageUrl;
            viewerImage.alt = trigger.dataset.imageAlt || 'Pratinjau gambar surat jalan';
            viewerTitle.textContent = viewerImage.alt;
            imageViewer.showModal();
            return;
        }

        if (event.target === imageViewer) imageViewer.close();
    });

    imageViewer.querySelector('[data-image-viewer-close]').addEventListener('click', () => imageViewer.close());
    imageViewer.addEventListener('close', () => {
        viewerImage.removeAttribute('src');
        viewerImage.alt = '';
    });
}

const reportEditDialog = document.querySelector('[data-report-edit-dialog]');

if (reportEditDialog) {
    const reportEditForm = reportEditDialog.querySelector('[data-report-edit-form]');

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-report-item-edit]');
        if (trigger) {
            reportEditForm.action = trigger.dataset.updateUrl;
            reportEditForm.elements.namedItem('batch').value = trigger.dataset.batch;
            reportEditForm.elements.namedItem('size_a').value = trigger.dataset.sizeA;
            reportEditForm.elements.namedItem('size_b').value = trigger.dataset.sizeB;
            reportEditForm.elements.namedItem('weight').value = trigger.dataset.weight;
            reportEditDialog.showModal();
            return;
        }

        if (event.target === reportEditDialog) reportEditDialog.close();
    });

    reportEditDialog.querySelectorAll('[data-dialog-close]').forEach(button => {
        button.addEventListener('click', () => reportEditDialog.close());
    });
}
