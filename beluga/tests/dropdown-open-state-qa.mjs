export default async function run(page) {
  const trigger = page.locator('[data-dropdown-trigger]');
  await trigger.click();
  await page.waitForTimeout(320);
  return {
    open: await page.locator('[data-dropdown].is-open').count(),
    expanded: await trigger.getAttribute('aria-expanded'),
    menuOpacity: await page.locator('[data-dropdown-menu]').evaluate(el => getComputedStyle(el).opacity),
    menuRect: await page.locator('[data-dropdown-menu]').evaluate(el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, width: r.width, height: r.height }; })
  };
}
