import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function check() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  // Scroll first card into view
  await page.evaluate(() => {
    const card = document.querySelector('.apple-card-media');
    if (card) card.scrollIntoView({ behavior: 'instant', block: 'center' });
  });

  await page.waitForTimeout(500);

  const initial = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('.apple-card-media')).slice(0, 4);
    return cards.map(c => ({
      idx: c.getAttribute('data-current-idx'),
      img: c.querySelector('.apple-card-swiper-img')?.src || c.querySelector('img')?.src,
      dots: Array.from(c.querySelectorAll('.apple-cycle-dot')).map(d => d.classList.contains('active'))
    }));
  });

  console.log('Immediately after scroll into view:', JSON.stringify(initial, null, 2));

  // Wait 4.5 seconds
  await page.waitForTimeout(4500);

  const after45 = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('.apple-card-media')).slice(0, 4);
    return cards.map(c => ({
      idx: c.getAttribute('data-current-idx'),
      img: c.querySelector('.apple-card-swiper-img')?.src || c.querySelector('img')?.src,
      dots: Array.from(c.querySelectorAll('.apple-cycle-dot')).map(d => d.classList.contains('active'))
    }));
  });

  console.log('After 4.5 seconds:', JSON.stringify(after45, null, 2));

  // Wait another 3 seconds
  await page.waitForTimeout(3000);

  const after75 = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('.apple-card-media')).slice(0, 4);
    return cards.map(c => ({
      idx: c.getAttribute('data-current-idx'),
      img: c.querySelector('.apple-card-swiper-img')?.src || c.querySelector('img')?.src,
      dots: Array.from(c.querySelectorAll('.apple-cycle-dot')).map(d => d.classList.contains('active'))
    }));
  });

  console.log('After 7.5 seconds:', JSON.stringify(after75, null, 2));

  await browser.close();
}

check().catch(console.error);
