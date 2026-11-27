// Copies only the three face-api models BantayPass uses into public/models.
import { cpSync, mkdirSync } from 'node:fs';

const from = 'node_modules/@vladmandic/face-api/model';
const to = 'public/models';
mkdirSync(to, { recursive: true });

for (const name of ['tiny_face_detector_model', 'face_landmark_68_model', 'face_recognition_model']) {
    for (const ext of ['-weights_manifest.json', '.bin']) {
        cpSync(`${from}/${name}${ext}`, `${to}/${name}${ext}`);
    }
}
console.log('Face models copied to public/models');
