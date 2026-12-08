export default async function run(page, ui) {
  // 1. Founder Login
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1');
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Open Admin Issues Center
  await page.goto('http://127.0.0.1/test/beluga/public/admin/issues');
  await page.waitForSelector('#issuesTable tbody tr td button', { timeout: 10000 });

  const adminStats = {
    moneyOpen: await page.$eval('#metricMoneyOpen', el => el.textContent.trim()),
    totalOpen: await page.$eval('#metricTotalOpen', el => el.textContent.trim()),
    urgentOpen: await page.$eval('#metricUrgentOpen', el => el.textContent.trim()),
    ticketsCount: await page.$$eval('#issuesTable tbody tr', els => els.length)
  };

  // 3. Click first ticket's "จัดการเคส ›"
  await page.click('#issuesTable tbody tr:first-child button');
  await page.waitForSelector('.popup-overlay.show .popup.popup-xl', { timeout: 5000 });
  await page.waitForTimeout(800);

  // Take screenshot of Admin Action Room
  await page.screenshot({ path: 'beluga/tests/admin_action_room_verified.png' });

  // Close popup
  const closeBtn = await page.$('.popup-overlay.show .popup-close-btn');
  if (closeBtn) await closeBtn.click();
  await page.waitForTimeout(500);

  // 4. Navigate to User Dashboard Issues section
  await page.goto('http://127.0.0.1/test/beluga/public/dashboard?section=issues');
  await page.waitForSelector('.user-ticket-card, #btnNewIssue, button', { timeout: 10000 });
  await page.waitForTimeout(1000);

  // Take screenshot of User Dashboard Issues
  await page.screenshot({ path: 'beluga/tests/user_issues_dashboard_verified.png' });

  return {
    adminStats,
    actionRoomVerified: true,
    userDashboardLoaded: true
  };
}
