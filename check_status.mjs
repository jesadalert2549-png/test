import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function check() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage();
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const res = await page.evaluate(() => {
    return {
      windowInit: typeof window.initAppleCardThumbSwipers,
      windowSlide: typeof window.slideAppleCard,
      cardsReady: document.querySelectorAll('[data-swiper-ready="1"]').length,
      sampleCard: (() => {
        const c = document.querySelector('[data-thumb-swiper="true"]');
        return c ? {
          idx: c.getAttribute('data-current-idx'),
          images: c.getAttribute('data-gallery-images'),
          imgSrc: c.querySelector('img')?.src,
          hasTimer: !!c._appleAutoTimer
        } : null;
      })()
    };
  });

  console.log('Result:', JSON.stringify(res, null, 2));

  // Wait 4.5 seconds and check if index or imgSrc changes
  await page.waitForTimeout(4500);

  const resAfter = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('[data-thumb-swiper="true"]')).slice(0, 4);
    return cards.map(c => ({
      idx: c.getAttribute('data-current-idx'),
      imgSrc: c.querySelector('img')?.src
    }));
  });

  console.log('After 4.5s:', JSON.stringify(resAfter, null, 2));

  // Wait another 3 seconds
  await page.waitForTimeout(3000);

  const resAfter2 = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('[data-thumb-swiper="true"]')).slice(0, 4);
    return cards.map(c => ({
      idx: c.getAttribute('data-current-idx'),
      imgSrc: c.querySelector('img')?.src
    }));
  });

  console.log('After 7.5s:', JSON.stringify(resAfter2, null, 2));

  await browser.close();
}

check().catch(console.error);
