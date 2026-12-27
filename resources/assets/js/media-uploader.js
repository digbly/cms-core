/**
 * Chunked upload queue used by the media library and the media picker.
 *
 * Fires `media-uploaded` on its root element once the queue has drained.
 */

const CONCURRENCY = 2;
const RETRIES = 3;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function uuid() {
    // crypto.randomUUID() only exists on secure origins.
    return '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) =>
        (Number(c) ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (Number(c) / 4)))).toString(16)
    );
}

const wait = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));

export function registerMediaUploader(Alpine) {
    Alpine.data('mediaUploader', (config) => {
        // File and AbortController objects must not be wrapped in Alpine proxies.
        const files = new Map();
        const controllers = new Map();
        let nextKey = 0;
        let uploaded = 0;

        return {
            queue: [],
            dragging: false,
            dragDepth: 0,

            get busy() {
                return this.queue.some((item) => ['queued', 'uploading', 'processing'].includes(item.status));
            },

            get accept() {
                return config.extensions.map((extension) => `.${extension}`).join(',');
            },

            init() {
                this.beforeUnload = (event) => {
                    if (this.busy) {
                        event.preventDefault();
                        event.returnValue = '';
                    }
                };

                window.addEventListener('beforeunload', this.beforeUnload);
            },

            destroy() {
                window.removeEventListener('beforeunload', this.beforeUnload);
            },

            hasFiles(event) {
                return Array.from(event.dataTransfer?.types ?? []).includes('Files');
            },

            dragEnter(event) {
                if (this.hasFiles(event)) {
                    event.preventDefault();
                    this.dragDepth += 1;
                    this.dragging = true;
                }
            },

            dragOver(event) {
                if (this.hasFiles(event)) {
                    event.preventDefault();
                }
            },

            dragLeave(event) {
                if (this.hasFiles(event)) {
                    this.dragDepth = Math.max(0, this.dragDepth - 1);
                    this.dragging = this.dragDepth > 0;
                }
            },

            drop(event) {
                if (!this.hasFiles(event)) {
                    return;
                }

                event.preventDefault();
                this.dragDepth = 0;
                this.dragging = false;
                this.addFiles(event.dataTransfer.files);
            },

            validate(file) {
                const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';

                if (!config.extensions.includes(extension)) {
                    return config.messages.badType;
                }

                if (file.size === 0) {
                    return config.messages.empty;
                }

                return file.size > config.maxSize ? config.messages.tooLarge : null;
            },

            addFiles(list) {
                Array.from(list ?? []).forEach((file) => {
                    const key = ++nextKey;
                    const error = this.validate(file);

                    files.set(key, file);
                    this.queue.push({
                        key,
                        name: file.name,
                        size: file.size,
                        uploadId: uuid(),
                        nextChunk: 0,
                        progress: 0,
                        status: error ? 'invalid' : 'queued',
                        error,
                    });
                });

                this.pump();
            },

            pump() {
                let active = this.queue.filter((item) => ['uploading', 'processing'].includes(item.status)).length;

                for (const item of this.queue) {
                    if (active >= CONCURRENCY) {
                        break;
                    }

                    if (item.status === 'queued') {
                        active += 1;
                        this.upload(item);
                    }
                }
            },

            async upload(item) {
                const file = files.get(item.key);
                const total = Math.ceil(file.size / config.chunkSize);
                const controller = new AbortController();
                let restarted = false;

                controllers.set(item.key, controller);
                item.status = 'uploading';
                item.error = null;

                try {
                    while (item.nextChunk < total) {
                        const index = item.nextChunk;

                        // The last request assembles the file and can no longer be cancelled.
                        if (index === total - 1) {
                            item.status = 'processing';
                        }

                        const response = await this.sendChunk(item, file, index, total, controller.signal);

                        // The server lost earlier chunks: start the file over, once.
                        if (response.status === 409 && !restarted) {
                            restarted = true;
                            item.status = 'uploading';
                            item.nextChunk = 0;
                            item.progress = 0;
                            continue;
                        }

                        if (!response.ok) {
                            throw new Error(await this.errorMessage(response));
                        }

                        const payload = await response.json();

                        item.nextChunk = index + 1;
                        item.progress = Math.round((item.nextChunk / total) * 100);

                        if (index === total - 1 && !payload.done) {
                            throw new Error(config.messages.failed);
                        }
                    }

                    item.status = 'done';
                    uploaded += 1;
                    files.delete(item.key);
                } catch (error) {
                    if (controller.signal.aborted) {
                        return;
                    }

                    console.error('Upload failed.', error);
                    item.status = 'error';
                    item.error = error instanceof TypeError ? config.messages.failed : error.message;
                } finally {
                    controllers.delete(item.key);
                    this.pump();
                    this.notifyWhenDrained();
                }
            },

            async sendChunk(item, file, index, total, signal) {
                const body = new FormData();

                body.append('upload_id', item.uploadId);
                body.append('chunk_index', String(index));
                body.append('total_chunks', String(total));
                body.append('file_name', file.name);
                body.append('file_size', String(file.size));
                body.append('chunk', file.slice(index * config.chunkSize, (index + 1) * config.chunkSize), file.name);

                // Network failures and server hiccups are retried; client errors are final.
                for (let attempt = 1; ; attempt += 1) {
                    try {
                        const response = await fetch(config.url, {
                            method: 'POST',
                            body,
                            signal,
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken(),
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });

                        if (attempt > RETRIES || (response.status < 500 && ![423, 429].includes(response.status))) {
                            return response;
                        }
                    } catch (error) {
                        if (signal.aborted || attempt > RETRIES) {
                            throw error;
                        }
                    }

                    await wait(attempt * 1000);

                    if (signal.aborted) {
                        throw new DOMException('Aborted', 'AbortError');
                    }
                }
            },

            async errorMessage(response) {
                if (response.status === 419 || response.status === 401) {
                    return config.messages.session;
                }

                if (response.status === 422) {
                    const payload = await response.json().catch(() => null);
                    const first = Object.values(payload?.errors ?? {})[0];

                    if (first) {
                        return first[0];
                    }
                }

                return `${config.messages.failed} (${response.status})`;
            },

            retry(item) {
                item.status = 'queued';
                item.error = null;
                this.pump();
            },

            remove(item) {
                controllers.get(item.key)?.abort();
                files.delete(item.key);

                if (item.status !== 'done' && item.status !== 'invalid') {
                    fetch(config.cancelUrl.replace('__UPLOAD__', item.uploadId), {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                    }).catch(() => {});
                }

                this.queue = this.queue.filter((queued) => queued.key !== item.key);
                this.pump();
                this.notifyWhenDrained();
            },

            clearFinished() {
                this.queue = this.queue.filter((item) => item.status !== 'done' && item.status !== 'invalid');
            },

            notifyWhenDrained() {
                if (this.busy || uploaded === 0) {
                    return;
                }

                uploaded = 0;
                this.$root.dispatchEvent(new CustomEvent('media-uploaded', { bubbles: true }));
            },
        };
    });
}
