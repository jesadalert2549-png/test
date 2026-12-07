export default async function run(page) {
  const trigger = page.locator('[data-dropdown-trigger]');
  const menu = page.locator('[data-dropdown-menu]');
  const ribbon = page.locator('.apple-category-ribbon');
  await trigger.click();
  await page.waitForTimeout(300);
  const opened = await page.locator('[data-dropdown].is-open').count();
  const layout = await page.evaluate(() => {
    const menu = document.querySelector('[data-dropdown-menu]');
    const ribbon = document.querySelector('.apple-category-ribbon');
    const nav = document.querySelector('.apple-nav-wrapper');
    const form = document.querySelector('.apple-search-pill');
    const rect = el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, width: r.width, height: r.height, bottom: r.bottom }; };
    return { menu: rect(menu), ribbon: rect(ribbon), form: rect(form), navClass: nav.className, shift: getComputedStyle(ribbon).marginTop };
  });
  await page.locator('body').click({ position: { x: 10, y: 250 } });
  const closedOutside = await page.locator('[data-dropdown].is-open').count() === 0;
  await trigger.click();
  await page.keyboard.press('Escape');
  const closedEscape = await page.locator('[data-dropdown].is-open').count() === 0;
  return { opened, layout, closedOutside, closedEscape, triggerCount: await trigger.count(), menuCount: await menu.count(), ribbonCount: await ribbon.count() };
}
