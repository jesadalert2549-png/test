import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function main() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const cardDetails = await page.evaluate(() => {
    const cards = document.querySelectorAll('.kingdom-trending .apple-listing-card');
    return Array.from(cards).map((card, idx) => {
      const swiper = card.querySelector('[data-thumb-swiper="true"]');
      const gallery = swiper ? swiper.getAttribute('data-gallery-images') : null;
      let parsed = [];
      try { parsed = JSON.parse(gallery || '[]'); } catch (e) { parsed = []; }
      if (!Array.isArray(parsed)) parsed = [];
      return {
        idx,
        title: card.querySelector('.apple-card-title')?.textContent?.trim(),
        hasSwiper: !!swiper,
        galleryRaw: gallery,
        galleryCount: parsed.length,
        hasCycler: swiper ? swiper.getAttribute('data-has-cycler') : null,
        hasAutoTimer: swiper ? !!swiper._appleAutoTimer : false
      };
    });
  });

  console.log('Cards detail:', JSON.stringify(cardDetails, null, 2));

  await browser.close();
}

main().catch(console.error);
