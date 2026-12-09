import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function main() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  page.on('console', msg => console.log('LOG:', msg.text()));

  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const result = await page.evaluate(() => {
    const swipers = Array.from(document.querySelectorAll('[data-thumb-swiper="true"]'));
    return swipers.map((s, idx) => {
      return {
        idx,
        ready: s.getAttribute('data-swiper-ready'),
        timer: s._appleAutoTimer,
        gallery: s.getAttribute('data-gallery-images')
      };
    });
  });

  console.log('Swipers count:', result.length);
  result.forEach(r => console.log(r.idx, 'ready:', r.ready, 'timer:', r.timer));

  await browser.close();
}

main().catch(console.error);
