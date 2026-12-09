import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function runTest() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });

  const context = await browser.newContext({
    viewport: { width: 420, height: 880 },
    deviceScaleFactor: 2
  });

  const page = await context.newPage();

  const errors = [];
  page.on('console', msg => {
    if (msg.type() === 'error') errors.push(msg.text());
  });
  page.on('pageerror', err => errors.push(err.message));

  console.log('Navigating to http://localhost/test/beluga/public/ ...');
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle', timeout: 30000 });
  await page.waitForTimeout(1000);

  // 1. Initial Nav hidden state
  const initialNavHidden = await page.evaluate(() => {
    const nav = document.querySelector('.apple-nav-wrapper');
    return nav ? nav.classList.contains('nav-hidden') : null;
  });
  console.log('1. Initial Nav hidden state (expected false):', initialNavHidden);

  // 2. Scroll down 350px
  await page.evaluate(() => {
    window.scrollTo({ top: 350, behavior: 'smooth' });
  });
  await page.waitForTimeout(800);

  const scrolledDownNavHidden = await page.evaluate(() => {
    const nav = document.querySelector('.apple-nav-wrapper');
    return nav ? nav.classList.contains('nav-hidden') : null;
  });
  console.log('2. After scroll down, Nav hidden state (expected true):', scrolledDownNavHidden);

  // Take screenshot while scrolling down (header hidden)
  await page.screenshot({ path: 'test_scrolled_mobile.png', clip: { x: 0, y: 0, width: 420, height: 600 } });

  // 3. Scroll up 70px
  await page.evaluate(() => {
    window.scrollBy({ top: -70, behavior: 'smooth' });
  });
  await page.waitForTimeout(800);

  const scrolledUpNavHidden = await page.evaluate(() => {
    const nav = document.querySelector('.apple-nav-wrapper');
    return nav ? nav.classList.contains('nav-hidden') : null;
  });
  console.log('3. After scroll up, Nav hidden state (expected false):', scrolledUpNavHidden);

  // 4. Test Category Bento Cards (auto-cycler or video)
  const categoryBentoInfo = await page.evaluate(() => {
    const cards = document.querySelectorAll('.kingdom-card');
    const cyclers = document.querySelectorAll('.kingdom-card-cycler');
    const videos = document.querySelectorAll('.kingdom-card-media video');
    return {
      totalCards: cards.length,
      cyclerCount: cyclers.length,
      videoCount: videos.length
    };
  });
  console.log('4. Category Bento Cards info:', categoryBentoInfo);

  // 5. Scroll to Listing Cards section and test Auto-Slide
  await page.evaluate(() => {
    const firstListing = document.querySelector('.apple-listing-card');
    if (firstListing) {
      firstListing.scrollIntoView({ behavior: 'instant', block: 'center' });
    }
  });
  await page.waitForTimeout(1000);

  const listingCardsInitial = await page.evaluate(() => {
    const swipers = document.querySelectorAll('[data-thumb-swiper="true"]');
    return Array.from(swipers).slice(0, 4).map(s => s.getAttribute('data-current-idx'));
  });
  console.log('5. Visible Listing Cards Swipers initial indices:', listingCardsInitial);

  // Wait 4.8 seconds to observe auto-slide of listing cards
  console.log('Waiting 4.8 seconds for auto-slide while cards are in view...');
  await page.waitForTimeout(4800);

  const listingCardsAfter = await page.evaluate(() => {
    const swipers = document.querySelectorAll('[data-thumb-swiper="true"]');
    return Array.from(swipers).slice(0, 4).map(s => s.getAttribute('data-current-idx'));
  });
  console.log('Listing Cards indices after 4.8s auto-slide in view:', listingCardsAfter);

  console.log('Page errors:', errors);

  await browser.close();
  console.log('Test completed successfully!');
}

runTest().catch(console.error);
