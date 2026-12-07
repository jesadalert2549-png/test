export default async function run(page, ui) {
  const trigger = page.locator('[data-dropdown-trigger]');
  const menu = page.locator('[data-dropdown-menu]');
  const before = { triggerCount: await trigger.count(), menuCount: await menu.count(), triggerVisible: await trigger.isVisible().catch(() => false) };
  if (before.triggerCount) await trigger.click();
  await page.waitForTimeout(350);
  const opened = {
    expanded: await trigger.getAttribute('aria-expanded').catch(() => null),
    isOpen: await page.locator('[data-dropdown].is-open').count(),
    menuVisible: await menu.isVisible().catch(() => false),
    menuOpacity: await menu.evaluate(el => getComputedStyle(el).opacity).catch(() => null),
    menuRect: await menu.evaluate(el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, width: r.width, height: r.height }; }).catch(() => null),
    navZ: await page.locator('.apple-nav-wrapper').evaluate(el => getComputedStyle(el).zIndex).catch(() => null)
  };
  await page.locator('body').click({ position: { x: 8, y: 180 } }).catch(() => { });
  await page.waitForTimeout(100);
  opened.closedOnOutside = await trigger.getAttribute('aria-expanded').catch(() => null) === 'false';
  return { before, opened };
}
