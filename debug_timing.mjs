import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function main() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  page.on('console', msg => console.log('PAGE LOG:', msg.text()));



  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'domcontentloaded' });

  const result = await page.evaluate(() => {
    const swipers = Array.from(document.querySelectorAll('[data-thumb-swiper="true"]'));
    return swipers.map((el, i) => {
      let imagesList = [];
      try {
        imagesList = JSON.parse(el.getAttribute('data-gallery-images') || '[]');
      } catch (e) { imagesList = []; }
      return {
        i,
        ready: el.getAttribute('data-swiper-ready'),
        imagesLength: imagesList.length,
        hasTimer: !!el._appleAutoTimer
      };
    });
  });

  console.log('Result at DOMContentLoaded:', result);

  await browser.close();
}

main().catch(console.error);
