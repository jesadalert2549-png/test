import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function testAutoSlide() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  // Scroll to kingdom-trending
  await page.evaluate(() => {
    const el = document.querySelector('.kingdom-trending');
    if (el) el.scrollIntoView();
  });

  await page.waitForTimeout(500);

  const initial = await page.evaluate(() => {
    return Array.from(document.querySelectorAll('.kingdom-trending .apple-card-media')).map((c, i) => ({
      i,
      idx: c.getAttribute('data-current-idx'),
      badge: c.querySelector('.apple-card-swipe-badge')?.textContent,
      src: c.querySelector('.apple-card-swiper-img')?.src?.slice(-35),
      hasTimer: !!c._appleAutoTimer
    }));
  });
  console.log('Initial cards:', JSON.stringify(initial, null, 2));

  console.log('Waiting 6 seconds...');
  await page.waitForTimeout(6000);

  const after6s = await page.evaluate(() => {
    return Array.from(document.querySelectorAll('.kingdom-trending .apple-card-media')).map((c, i) => ({
      i,
      idx: c.getAttribute('data-current-idx'),
      badge: c.querySelector('.apple-card-swipe-badge')?.textContent,
      src: c.querySelector('.apple-card-swiper-img')?.src?.slice(-35),
      hasTimer: !!c._appleAutoTimer
    }));
  });
  console.log('After 6s cards:', JSON.stringify(after6s, null, 2));

  await browser.close();
}

testAutoSlide().catch(console.error);
