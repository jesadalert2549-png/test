export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });

  const consoleLogs = [];
  const pageErrors = [];
  const networkEvents = [];
  page.on('console', msg => consoleLogs.push(`[${msg.type()}] ${msg.text()}`));
  page.on('pageerror', err => pageErrors.push(`[PAGE_ERR] ${err.message}`));
  page.on('request', req => {
    if (req.url().includes('.js')) networkEvents.push(`REQ: ${req.url()}`);
  });
  page.on('response', resp => {
    if (resp.url().includes('.js')) networkEvents.push(`RESP ${resp.status()}: ${resp.url()}`);
  });
  page.on('requestfailed', req => {
    if (req.url().includes('.js')) networkEvents.push(`FAILED: ${req.url()} - ${req.failure()?.errorText}`);
  });

  // 1. Login
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Now go to chat
  await page.goto('http://127.0.0.1/test/beluga/public/chat?thread=6', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(2000);

  const scriptCheck = await page.evaluate(() => {
    return {
      windowKeys: Object.keys(window).filter(k => k.toLowerCase().includes('beluga')),
      hasBelugaAPI: typeof window.BelugaAPI !== 'undefined',
      BelugaCart: typeof window.BelugaCart !== 'undefined',
      BelugaToast: typeof window.BelugaToast !== 'undefined',
      BelugaPopup: typeof window.BelugaPopup !== 'undefined'
    };
  });

  return {
    consoleLogs,
    pageErrors,
    networkEvents,
    scriptCheck
  };
}
