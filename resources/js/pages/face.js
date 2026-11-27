import * as faceapi from '@vladmandic/face-api';

/*
 * Opt-in, one-to-one face check (BantayPass M4), running in the browser.
 *  1. Find exactly one face (tiny face detector + 68 landmarks).
 *  2. Liveness: wait for a blink, measured with the eye aspect ratio (EAR).
 *     A printed photo cannot blink.
 *  3. Read a 128-number face descriptor and send only those numbers to the
 *     server. No image is uploaded or stored.
 */

const root = document.querySelector('[data-face-app]');
const mode = root.dataset.mode; // "enroll" | "verify"
const video = root.querySelector('[data-face-video]');
const overlay = root.querySelector('[data-face-overlay]');
const idle = root.querySelector('[data-face-idle]');
const statusEl = root.querySelector('[data-face-status]');
const startBtn = root.querySelector('[data-face-start]');
const submitBtn = root.querySelector('[data-face-submit]');
const resultEl = root.querySelector('[data-face-result]');
const consents = [...root.querySelectorAll('[data-consent]')];
const csrf = document.querySelector('meta[name="csrf-token"]').content;

const detector = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
const BLINK_TIMEOUT_MS = 15000;

let modelsReady = false;
let stream = null;
let descriptor = null;
let state = null;

const say = (text) => (statusEl.textContent = text);

function step(name, done) {
    const el = root.querySelector(`[data-step="${name}"]`);
    el.classList.toggle('bg-brand-600', done);
    el.classList.toggle('text-white', done);
    el.classList.toggle('bg-slate-100', !done);
    el.classList.toggle('text-slate-500', !done);
}

function consentGiven() {
    return consents.every((c) => c.checked);
}

function refreshButtons() {
    if (mode === 'enroll') {
        startBtn.disabled = !consentGiven() || !!stream;
        submitBtn.disabled = !(consentGiven() && descriptor);
    }
}

consents.forEach((c) => c.addEventListener('change', refreshButtons));

async function loadModels() {
    if (modelsReady) return;
    say('Loading face models (first time only)…');
    try {
        await faceapi.tf.setBackend('webgl');
    } catch {
        await faceapi.tf.setBackend('cpu');
    }
    await faceapi.tf.ready();
    const url = root.dataset.models;
    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(url),
        faceapi.nets.faceLandmark68Net.loadFromUri(url),
        faceapi.nets.faceRecognitionNet.loadFromUri(url),
    ]);
    modelsReady = true;
}

const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
const ear = (eye) => (dist(eye[1], eye[5]) + dist(eye[2], eye[4])) / (2 * dist(eye[0], eye[3]));

function draw(detections) {
    overlay.width = video.videoWidth;
    overlay.height = video.videoHeight;
    const ctx = overlay.getContext('2d');
    ctx.clearRect(0, 0, overlay.width, overlay.height);
    detections.forEach(({ detection }) => {
        const { x, y, width, height } = detection.box;
        ctx.strokeStyle = detections.length === 1 ? '#12b886' : '#f43f5e';
        ctx.lineWidth = 3;
        ctx.strokeRect(x, y, width, height);
    });
}

function stopCamera() {
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    idle.classList.remove('hidden');
    refreshButtons();
}

async function loop() {
    if (!stream) return;

    if (Date.now() - state.startedAt > BLINK_TIMEOUT_MS && !state.blinked) {
        say('No blink detected. Try again, or use the ID sighting instead.');
        stopCamera();
        startBtn.disabled = mode === 'enroll' ? !consentGiven() : false;
        return;
    }

    const detections = await faceapi.detectAllFaces(video, detector).withFaceLandmarks();
    draw(detections);

    if (detections.length !== 1) {
        step('face', false);
        say(detections.length === 0 ? 'Looking for a face… center it in good light.' : 'Only one person in front of the camera, please.');
        return setTimeout(loop, 120);
    }

    step('face', true);
    const lm = detections[0].landmarks;
    const value = (ear(lm.getLeftEye()) + ear(lm.getRightEye())) / 2;

    if (state.samples < 6) {
        state.open = Math.max(state.open, value);
        state.samples++;
        say('Face found. Hold still…');
        return setTimeout(loop, 80);
    }

    state.open = Math.max(state.open * 0.995, value);

    if (!state.blinked) {
        say('Now blink once.');
        if (value < state.open * 0.72) state.closed = true;
        if (state.closed && value > state.open * 0.88) {
            state.blinked = true;
            step('blink', true);
            say('Blink detected. Reading face template…');
        }
        return setTimeout(loop, 60);
    }

    // Eyes open again: read the descriptor from this frame.
    const full = await faceapi.detectSingleFace(video, detector).withFaceLandmarks().withFaceDescriptor();
    if (!full) return setTimeout(loop, 80);

    descriptor = Array.from(full.descriptor, (n) => Math.round(n * 1e6) / 1e6);
    step('read', true);
    stopCamera();

    if (mode === 'enroll') {
        say('Template read. Press "Save face template".');
        refreshButtons();
    } else {
        say('Comparing with the enrolled template…');
        send({ descriptor, liveness: true });
    }
}

async function start() {
    descriptor = null;
    ['face', 'blink', 'read'].forEach((s) => step(s, false));
    resultEl?.classList.add('hidden');
    startBtn.disabled = true;
    try {
        await loadModels();
        stream = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480, facingMode: 'user' }, audio: false });
        video.srcObject = stream;
        await video.play();
        idle.classList.add('hidden');
        state = { startedAt: Date.now(), open: 0, samples: 0, closed: false, blinked: false };
        loop();
    } catch (error) {
        say('Camera or models unavailable. Use the ID sighting instead.');
        stopCamera();
        startBtn.disabled = false;
    }
}

async function send(body) {
    const response = await fetch(root.dataset.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const first = data.errors ? Object.values(data.errors)[0][0] : data.message;
        say(first || 'The server rejected the request.');
        startBtn.disabled = false;
        return;
    }

    if (mode === 'enroll') {
        window.location.assign(data.redirect);
        return;
    }

    resultEl.classList.remove('hidden');
    resultEl.className = `mt-5 rounded-xl p-4 text-sm ${data.match ? 'bg-brand-50 text-brand-700 ring-1 ring-brand-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'}`;
    resultEl.innerHTML = '';
    const title = document.createElement('div');
    title.className = 'font-semibold';
    title.textContent = data.match ? 'Match' : 'No match';
    const detail = document.createElement('div');
    detail.className = 'mt-1';
    detail.textContent = `${data.message} (distance ${data.distance}, threshold ${data.threshold})`;
    resultEl.append(title, detail);
    say('');
    startBtn.disabled = false;
}

startBtn.addEventListener('click', start);
submitBtn?.addEventListener('click', () => {
    submitBtn.disabled = true;
    say('Saving encrypted template…');
    send({ descriptor, liveness: true, consent: consentGiven(), adult: consentGiven() });
});
refreshButtons();
