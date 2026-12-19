const FRAME_PADDING = 4;
const MAX_PARALLEL_LOADS = 3;

export function initFrameSequence(section, { ScrollTrigger }) {
    const canvas = section.querySelector('[data-frame-canvas]');
    const fallback = section.querySelector('[data-frame-fallback]');
    const stage = section.querySelector('[data-frame-stage]');
    const playbackControl = section.querySelector('[data-frame-toggle]');
    const context = canvas?.getContext('2d', { alpha: true });

    if (!canvas || !fallback || !stage || !playbackControl || !context) {
        return;
    }

    const frameCount = Number(section.dataset.frameCount);
    const framePrefix = section.dataset.framePrefix;

    if (!Number.isInteger(frameCount) || frameCount < 1 || !framePrefix) {
        return;
    }

    const frames = Array.from({ length: frameCount }, () => ({
        image: null,
        status: 'idle',
        promise: null,
    }));
    const frameState = { index: 0 };
    let canvasReady = false;
    let isPaused = false;

    function resizeCanvas() {
        const bounds = stage.getBoundingClientRect();
        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);

        canvas.width = Math.round(bounds.width * pixelRatio);
        canvas.height = Math.round(bounds.height * pixelRatio);
        context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
        drawCurrentFrame();
    }

    function drawFrame(frameIndex) {
        if (!canvasReady) {
            return;
        }

        const frame = frames[frameIndex];
        if (!frame?.image || frame.status !== 'loaded') {
            return;
        }

        const width = stage.clientWidth;
        const height = stage.clientHeight;
        const scale = Math.min(width / frame.image.naturalWidth, height / frame.image.naturalHeight);
        const drawWidth = frame.image.naturalWidth * scale;
        const drawHeight = frame.image.naturalHeight * scale;
        const x = (width - drawWidth) / 2;
        const y = (height - drawHeight) / 2;

        context.clearRect(0, 0, width, height);
        context.drawImage(frame.image, x, y, drawWidth, drawHeight);
    }

    function findLoadedFrame(frameIndex) {
        for (let distance = 1; distance < frameCount; distance += 1) {
            const previousIndex = frameIndex - distance;
            const nextIndex = frameIndex + distance;

            if (previousIndex >= 0 && frames[previousIndex].status === 'loaded') {
                return previousIndex;
            }

            if (nextIndex < frameCount && frames[nextIndex].status === 'loaded') {
                return nextIndex;
            }
        }

        return 0;
    }

    function drawCurrentFrame() {
        if (!canvasReady) {
            return;
        }

        const requestedIndex = Math.round(frameState.index);
        const frame = frames[requestedIndex];

        if (frame.status === 'loaded') {
            drawFrame(requestedIndex);
            return;
        }

        drawFrame(findLoadedFrame(requestedIndex));
        loadFrame(requestedIndex).then((loaded) => {
            if (loaded && Math.round(frameState.index) === requestedIndex) {
                drawFrame(requestedIndex);
            }
        });
    }

    function loadFrame(frameIndex) {
        const frame = frames[frameIndex];

        if (frame.status === 'loaded') {
            return Promise.resolve(true);
        }

        if (frame.promise) {
            return frame.promise;
        }

        frame.status = 'loading';
        frame.promise = new Promise((resolve) => {
            const image = new Image();
            image.decoding = 'async';
            image.onload = () => {
                frame.image = image;
                frame.status = 'loaded';
                resolve(true);
            };
            image.onerror = () => {
                frame.status = 'failed';
                resolve(false);
            };
            image.src = `${framePrefix}${String(frameIndex + 1).padStart(FRAME_PADDING, '0')}.png`;
        });

        return frame.promise;
    }

    async function preloadRemainingFrames() {
        for (let firstIndex = 1; firstIndex < frameCount; firstIndex += MAX_PARALLEL_LOADS) {
            const batch = Array.from(
                { length: Math.min(MAX_PARALLEL_LOADS, frameCount - firstIndex) },
                (_, offset) => loadFrame(firstIndex + offset),
            );

            await Promise.all(batch);
        }
    }

    function startPreloading() {
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    observer.disconnect();
                    preloadRemainingFrames();
                }
            }, { rootMargin: '200px 0px' });

            observer.observe(section);
            return;
        }

        preloadRemainingFrames();
    }

    function enableCanvas() {
        canvasReady = true;
        canvas.hidden = false;
        fallback.hidden = true;
        playbackControl.hidden = false;
        resizeCanvas();

        ScrollTrigger.create({
            trigger: section,
            start: 'top top',
            end: 'bottom bottom',
            pin: stage,
            anticipatePin: 1,
            invalidateOnRefresh: true,
            onUpdate: (trigger) => {
                if (!isPaused) {
                    frameState.index = trigger.progress * (frameCount - 1);
                    drawCurrentFrame();
                }
            },
        });

        playbackControl.addEventListener('click', () => {
            isPaused = !isPaused;
            playbackControl.setAttribute('aria-pressed', String(isPaused));
            playbackControl.textContent = isPaused ? 'Reanudar secuencia' : 'Pausar secuencia';
        });

        startPreloading();
    }

    canvas.hidden = true;
    loadFrame(0).then((loaded) => {
        if (loaded) {
            enableCanvas();
        }
    });

    if ('ResizeObserver' in window) {
        new ResizeObserver(resizeCanvas).observe(stage);
    } else {
        window.addEventListener('resize', resizeCanvas, { passive: true });
    }

    ScrollTrigger.refresh();
}
