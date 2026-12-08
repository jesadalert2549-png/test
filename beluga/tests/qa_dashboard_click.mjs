export default async function run(page, ui) {
  // 1. Open home page with ?auth=1 to login as founder
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1');
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Go to dashboard
  await page.goto('http://127.0.0.1/test/beluga/public/dashboard');
  await page.waitForSelector('#userDashboardShell', { timeout: 10000 });

  // 3. Click the drawer nav item for issues
  const issuesBtn = await page.$('button[data-dashboard-section="issues"]');
  if (!issuesBtn) return { error: 'Issues nav button not found' };

  await issuesBtn.click();
  await page.waitForTimeout(1500);

  // 4. Verify frame URL
  const frameSrc = await page.$eval('#dashboardContentFrame', el => el.src);
  const activeSection = await page.$eval('button[data-dashboard-section="issues"]', el => el.classList.contains('is-active'));
  const topbarTitle = await page.$eval('#dashboardTopbarTitle', el => el.textContent.trim());

  await page.screenshot({ path: 'beluga/tests/dashboard_issues_clicked_verified.png' });

  return {
    frameSrc,
    activeSection,
    topbarTitle
  };
}
