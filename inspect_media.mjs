import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function check() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage();
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const info = await page.evaluate(() => {
    const mediaEls = Array.from(document.querySelectorAll('.apple-card-media'));
    return mediaEls.map(m => ({
      classes: m.className,
      thumbSwiper: m.getAttribute('data-thumb-swiper'),
      galleryImages: m.getAttribute('data-gallery-images'),
      currentIdx: m.getAttribute('data-current-idx'),
      swiperReady: m.getAttribute('data-swiper-ready'),
      parentClasses: m.parentElement?.className,
      imgSrc: m.querySelector('img')?.src,
      dotsCount: m.querySelectorAll('.apple-cycle-dot').length,
      htmlSnippet: m.outerHTML.substring(0, 200)
    }));
  });

  console.log('Media count:', info.length);
  console.log('First 4 media:', JSON.stringify(info.slice(0, 4), null, 2));
  await browser.close();
}

check().catch(console.error);
