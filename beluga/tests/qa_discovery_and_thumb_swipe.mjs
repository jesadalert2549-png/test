export default async function run(page) {
  const results = {};

  // 1. Desktop Test (1440x900)
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('http://127.0.0.1/test/beluga/public/', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(1000);

  // Check cta_banner is gone
  const ctaBanner = page.locator('.kingdom-cta');
  results.ctaBannerCount = await ctaBanner.count();

  // Check Discovery Showcase exists
  const discoveryRealm = page.locator('#belugaDiscoveryRealm');
  results.discoveryRealmExists = (await discoveryRealm.count()) > 0;

  // Scroll to Discovery Realm
  if (results.discoveryRealmExists) {
    await discoveryRealm.scrollIntoViewIfNeeded();
    await page.waitForTimeout(600);
    await page.screenshot({ path: 'beluga/tests/qa_discovery_desktop.png' });

    // Check price color & styling
    const firstPrice = page.locator('#belugaDiscoveryRealm .apple-card-price').first();
    results.priceColor = await firstPrice.evaluate(el => window.getComputedStyle(el).color);
    results.priceFontSize = await firstPrice.evaluate(el => window.getComputedStyle(el).fontSize);
    results.priceFontWeight = await firstPrice.evaluate(el => window.getComputedStyle(el).fontWeight);

    // Test Card Thumb Swiping: Click next arrow on first card with multiple images
    const cardMediaWithArrows = page.locator('#discoveryTrack [data-thumb-swiper="true"]').first();
    if (await cardMediaWithArrows.count() > 0) {
      const nextBtn = cardMediaWithArrows.locator('.apple-card-thumb-arrow.next');
      if (await nextBtn.count() > 0) {
        const imgBefore = await cardMediaWithArrows.locator('.apple-card-swiper-img').getAttribute('src');
        // Hover to show arrow and click
        await cardMediaWithArrows.hover();
        await page.waitForTimeout(200);
        await nextBtn.click({ force: true });
        await page.waitForTimeout(400);
        const imgAfter = await cardMediaWithArrows.locator('.apple-card-swiper-img').getAttribute('src');
        results.cardImageFlipped = (imgBefore !== imgAfter);
        results.imgBefore = imgBefore;
        results.imgAfter = imgAfter;
      }
    }

    // Test Fast Filter Pill: Click 'motors' pill
    const motorsPill = page.locator('button[data-discovery-filter="motors"]');
    if (await motorsPill.count() > 0) {
      await motorsPill.click();
      await page.waitForTimeout(400);
      const visibleSlides = await page.locator('#discoveryTrack .discovery-slide-item:visible').count();
      results.motorsFilterSlideCount = visibleSlides;
      await page.screenshot({ path: 'beluga/tests/qa_discovery_filtered_motors.png' });
    }
  }

  // 2. Mobile Viewport Test (390x844 iPhone 14 style)
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://127.0.0.1/test/beluga/public/', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(1000);

  const mobDiscovery = page.locator('#belugaDiscoveryRealm');
  if (await mobDiscovery.count() > 0) {
    await mobDiscovery.scrollIntoViewIfNeeded();
    await page.waitForTimeout(600);
    await page.screenshot({ path: 'beluga/tests/qa_discovery_mobile.png' });
  }

  // 3. Test Listing Detail Page Hero Swiper (1280x800)
  await page.setViewportSize({ width: 1280, height: 850 });
  // Find an active listing ID
  const firstListingLink = await page.locator('#discoveryTrack .apple-card-title-link').first().getAttribute('href');
  if (firstListingLink) {
    await page.goto('http://127.0.0.1' + firstListingLink, { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);

    const heroPrice = page.locator('.apple-hero-price');
    if (await heroPrice.count() > 0) {
      results.heroPriceColor = await heroPrice.evaluate(el => window.getComputedStyle(el).color);
      results.heroPriceFontSize = await heroPrice.evaluate(el => window.getComputedStyle(el).fontSize);
    }

    const heroViewer = page.locator('#mediaViewerImage');
    if (await heroViewer.count() > 0) {
      const heroNextArrow = heroViewer.locator('.apple-hero-gallery-arrow.next');
      if (await heroNextArrow.count() > 0) {
        const heroImgBefore = await page.locator('#mainDisplayImage').getAttribute('src');
        await heroNextArrow.click();
        await page.waitForTimeout(400);
        const heroImgAfter = await page.locator('#mainDisplayImage').getAttribute('src');
        results.heroImageFlipped = (heroImgBefore !== heroImgAfter);
      }
      await page.screenshot({ path: 'beluga/tests/qa_listing_detail_swiper.png' });
    }
  }

  return results;
}
