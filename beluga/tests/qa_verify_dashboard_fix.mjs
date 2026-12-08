export default async function run(page, ui) {
  // 1. Login as founder
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1');
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Go to Dashboard overview
  await page.goto('http://127.0.0.1/test/beluga/public/dashboard');
  await page.waitForSelector('#userDashboardShell', { timeout: 10000 });
  await page.waitForTimeout(1500);

  // 3. Count floating buttons in entire DOM (including inside iframes)
  const topFabsCount = await page.$$eval('#btnQuickReportFab', els => els.length);

  // Count inside frame if any
  const frameFabsCount = await page.evaluate(() => {
    let count = 0;
    const iframes = document.querySelectorAll('iframe');
    iframes.forEach(f => {
      try {
        const doc = f.contentDocument || f.contentWindow?.document;
        if (doc && doc.getElementById('btnQuickReportFab')) count++;
      } catch (_) { }
    });
    return count;
  });

  // Screenshot dashboard overview (to verify single floating button)
  await page.screenshot({ path: 'beluga/tests/dashboard_single_fab_verified.png' });

  // 4. Click left drawer button "แจ้งปัญหา & ข้อพิพาท"
  const issuesNavBtn = await page.$('[data-dashboard-section="issues"]');
  if (!issuesNavBtn) throw new Error('Button [data-dashboard-section="issues"] not found in drawer');

  await issuesNavBtn.click();
  await page.waitForTimeout(2000);

  // Verify iframe src and active class
  const frameSrc = await page.$eval('#dashboardContentFrame', el => el.src);
  const isActive = await page.$eval('[data-dashboard-section="issues"]', el => el.classList.contains('is-active'));
  const currentTitle = await page.$eval('#dashboardTopbarTitle', el => el.textContent.trim());

  // Screenshot dashboard with Helpdesk loaded
  await page.screenshot({ path: 'beluga/tests/dashboard_issues_opened_verified.png' });

  return {
    topFabsCount,
    frameFabsCount,
    totalFabs: topFabsCount + frameFabsCount,
    frameSrc,
    isActive,
    currentTitle
  };
}
