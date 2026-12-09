export default async function run(page, ui) {
  const consoleLogs = [];
  const pageErrors = [];
  page.on('console', msg => consoleLogs.push(`[${msg.type()}] ${msg.text()}`));
  page.on('pageerror', err => pageErrors.push(`[PAGE_ERR] ${err.message} :: ${err.stack}`));

  // 1. Login
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1', { waitUntil: 'networkidle' });
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
    page.click('#modalLoginBtn')
  ]);
  await page.waitForTimeout(1000);

  // 2. Go to chat
  await page.goto('http://127.0.0.1/test/beluga/public/chat?thread=6', { waitUntil: 'networkidle' });
  await page.waitForTimeout(2000);

  return {
    consoleLogs,
    pageErrors
  };
}
