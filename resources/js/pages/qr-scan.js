import jsQR from 'jsqr';

// Camera QR scanner for the checkpoint. USB scanners type into the textarea
// and press Enter, which submits the form.
const form = document.querySelector('[data-scan-form]');
const textarea = form.querySelector('textarea');
const video = document.querySelector('[data-scan-video]');
const idle = document.querySelector('[data-scan-idle]');
const button = document.querySelector('[data-scan-start]');
const status = document.querySelector('[data-scan-status]');
const canvas = document.createElement('canvas');
const ctx = canvas.getContext('2d', { willReadFrequently: true });
let stream = null;

textarea.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey && textarea.value.trim() !== '') {
        event.preventDefault();
        form.requestSubmit();
    }
});

function stop() {
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    idle.classList.remove('hidden');
    button.querySelector('span').textContent = 'Open camera scanner';
}

function tick() {
    if (!stream) return;
    if (video.readyState === video.HAVE_ENOUGH_DATA) {
        const scale = Math.min(1, 640 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const image = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' });
        if (code?.data) {
            if (code.data.startsWith('BP1.')) {
                textarea.value = code.data;
                status.textContent = 'Pass read. Verifying…';
                stop();
                form.requestSubmit();
                return;
            }
            status.textContent = 'That QR code is not a BantayPass pass.';
        }
    }
    requestAnimationFrame(tick);
}

button.addEventListener('click', async () => {
    if (stream) return stop();
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
        video.srcObject = stream;
        await video.play();
        idle.classList.add('hidden');
        button.querySelector('span').textContent = 'Close camera';
        status.textContent = 'Hold the pass inside the frame.';
        requestAnimationFrame(tick);
    } catch (error) {
        status.textContent = 'Camera unavailable. Use the USB scanner or paste the code.';
        stop();
    }
});
