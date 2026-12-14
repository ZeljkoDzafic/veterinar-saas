// Converts the screenshots used by /kako-radi to WebP (1280 px and 640 px wide) into
// platform/public/brand/how-it-works/. Usage (from the repo root, needs `npm i sharp`):
//   node scripts/how-it-works-optimize.mjs
// Edit SOURCES to add or replace a screenshot; see docs/HOW-IT-WORKS.md.
import sharp from 'sharp';
import { mkdirSync } from 'node:fs';

const SRC = 'docs/marketing/screenshots/';
const OUT = 'platform/public/brand/how-it-works/';
const SOURCES = {
    'practice-login': 'admin-login-1280-light.png',
    'practice-patient': 'admin-animal-form-1280-light.png',
    'practice-patients': 'admin-animals-1280-light.png',
    'practice-dashboard': 'admin-dashboard-1280-light.png',
    'owner-directory': 'public-directory-1280-light.png',
    'owner-login': 'portal-login-1280-light.png',
    'owner-pet': 'portal-pet-1280-light.png',
    'owner-booking': 'portal-booking-1280-light.png',
};

mkdirSync(OUT, { recursive: true });
for (const [name, file] of Object.entries(SOURCES)) {
    for (const width of [1280, 640]) {
        const info = await sharp(SRC + file)
            .resize({ width, withoutEnlargement: true })
            .webp({ quality: 80 })
            .toFile(`${OUT}${name}-${width}.webp`);
        console.log(`${name}-${width}.webp ${info.width}x${info.height} ${info.size}B`);
    }
}
