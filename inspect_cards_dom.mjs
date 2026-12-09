import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function check() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage();
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const info = await page.evaluate(() => {
    return {
      title: document.title,
      bodyClasses: document.body.className,
      appleCards: document.querySelectorAll('.apple-card').length,
      listingCards: document.querySelectorAll('.listing-card').length,
      productCards: document.querySelectorAll('.product-card').length,
      mediaEls: document.querySelectorAll('.apple-card-media').length,
      anyCards: document.querySelectorAll('[class*="card"]').length,
      classesWithCard: Array.from(new Set(Array.from(document.querySelectorAll('*')).flatMap(el => Array.from(el.classList)).filter(c => c.toLowerCase().includes('card')))).slice(0, 30),
      cardImages: Array.from(document.querySelectorAll('.apple-card-media, .apple-card, [class*="card"]')).slice(0, 5).map(el => ({
        class: el.className,
        thumbSwiper: el.getAttribute('data-thumb-swiper'),
        galleryImages: el.getAttribute('data-gallery-images'),
        html: el.outerHTML.substring(0, 150)
      }))
    };
  });

  console.log('DOM info:', JSON.stringify(info, null, 2));
  await browser.close();
}

check().catch(console.error);
