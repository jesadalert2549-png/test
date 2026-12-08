export default async function run(page, ui) {
  // 1. Open home page with ?auth=1
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1');
  await page.waitForTimeout(600);

  // 2. Fill login form
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 3. Navigate to /admin/issues
  const resp = await page.goto('http://127.0.0.1/test/beluga/public/admin/issues');
  const status = resp.status();

  // Wait for rows
  await page.waitForSelector('#issuesTable tbody tr td button', { timeout: 10000 });

  const pageTitle = await page.title();
  const headingText = (await page.$eval('h1', el => el.textContent)).trim();
  const moneyOpen = (await page.$eval('#metricMoneyOpen', el => el.textContent)).trim();
  const totalOpen = (await page.$eval('#metricTotalOpen', el => el.textContent)).trim();
  const urgentOpen = (await page.$eval('#metricUrgentOpen', el => el.textContent)).trim();
  const rowsCount = await page.$$eval('#issuesTable tbody tr', trs => trs.length);
  const subjects = await page.$$eval('#issuesTable tbody tr td:nth-child(3) div:first-child', els => els.map(e => e.textContent.trim()));

  // 4. Click first "จัดการเคส ›" button to open the Action Room modal
  await page.click('#issuesTable tbody tr:first-child button');
  await page.waitForTimeout(1500);

  const modalOpened = (await page.$('.popup-overlay, .popup-card')) !== null;
  const modalTitle = await page.$eval('.popup-title, h3', el => el.textContent.trim());

  // 5. Screenshot the live UI with modal opened
  await page.screenshot({ path: 'beluga/tests/admin_issues_live.png' });

  return {
    httpStatus: status,
    pageTitle,
    headingText,
    moneyOpen,
    totalOpen,
    urgentOpen,
    rowsCount,
    subjects,
    modalOpened,
    modalTitle,
  };
}
