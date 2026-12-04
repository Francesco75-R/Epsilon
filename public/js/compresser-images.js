(function () {
    'use strict';

    const MAX_FILE_BYTES = 10 * 1024 * 1024;
    const MAX_TOTAL_BYTES = 30 * 1024 * 1024;
    const MAX_DIMENSION = 2560;
    const TOTAL_SIZE_MESSAGE = 'La taille totale des photos dépasse 30 Mo.';
    const FILE_SIZE_MESSAGE = "Une des photos n'a pas pu être réduite et dépasse 10 Mo.";

    function translate(message) {
        return typeof window.t === 'function' ? window.t(message) : message;
    }

    function notify(message) {
        const translated = translate(message);

        if (typeof window.showToast === 'function') {
            if (window.showToast.length >= 3) {
                window.showToast('error', translated, '');
            } else {
                window.showToast(translated, 'error');
            }
            return;
        }

        window.alert(translated);
    }

    function compressImage(file) {
        if (!file.type.startsWith('image/')) {
            return Promise.resolve(file);
        }

        return new Promise((resolve, reject) => {
            const image = new Image();
            const url = URL.createObjectURL(file);

            image.onload = function () {
                URL.revokeObjectURL(url);

                const scale = Math.min(1, MAX_DIMENSION / Math.max(image.naturalWidth, image.naturalHeight));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(image.naturalWidth * scale);
                canvas.height = Math.round(image.naturalHeight * scale);

                const context = canvas.getContext('2d');
                if (!context) {
                    reject(new Error('Image compression failed.'));
                    return;
                }

                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                canvas.toBlob((blob) => {
                    if (!blob) {
                        reject(new Error('Image compression failed.'));
                        return;
                    }

                    if (blob.size >= file.size) {
                        resolve(file);
                        return;
                    }

                    const name = file.name.replace(/\.[^.]+$/, '.jpg');
                    resolve(new File([blob], name, { type: 'image/jpeg', lastModified: file.lastModified }));
                }, 'image/jpeg', 0.82);
            };

            image.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('Image compression failed.'));
            };

            image.src = url;
        });
    }

    async function compressImages(files, existingFiles) {
        const compressed = [];

        try {
            for (const file of files) {
                const result = await compressImage(file);
                if (result.size > MAX_FILE_BYTES) {
                    notify(FILE_SIZE_MESSAGE);
                    return null;
                }
                compressed.push(result);
            }
        } catch (error) {
            notify(FILE_SIZE_MESSAGE);
            return null;
        }

        const existingSize = (existingFiles || []).reduce((total, file) => total + file.size, 0);
        const selectedSize = compressed.reduce((total, file) => total + file.size, 0);
        if (existingSize + selectedSize > MAX_TOTAL_BYTES) {
            notify(TOTAL_SIZE_MESSAGE);
            return null;
        }

        return compressed;
    }

    window.compressImages = compressImages;

    document.addEventListener('change', async function (event) {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || input.id === 'picker-file-input') {
            return;
        }

        const files = Array.from(input.files || []);
        if (files.length === 0) {
            return;
        }

        const compressed = await compressImages(files);
        if (!compressed) {
            input.value = '';
            return;
        }

        const transfer = new DataTransfer();
        compressed.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
    });
})();
