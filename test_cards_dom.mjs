import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function main() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const info = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('.apple-listing-card'));
    return cards.map((c, idx) => {
      const media = c.querySelector('.apple-card-media');
      return {
        idx,
        title: c.querySelector('.apple-card-title')?.textContent?.trim(),
        hasMedia: !!media,
        dataThumbSwiper: media?.getAttribute('data-thumb-swiper'),
        dataSwiperReady: media?.getAttribute('data-swiper-ready'),
        galleryAttr: media?.getAttribute('data-gallery-images'),
        hasTimer: media ? !!media._appleAutoTimer : false
      };
    });
  });

  console.log('Cards info:', JSON.stringify(info, null, 2));

  await browser.close();
}

main().catch(console.error);
