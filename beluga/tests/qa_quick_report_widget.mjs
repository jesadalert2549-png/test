export default async function run(page, ui) {
  // 1. Open home page
  await page.goto('http://127.0.0.1/test/beluga/public/');
  await page.waitForTimeout(1000);

  // 2. Verify floating button
  await page.waitForSelector('#btnQuickReportFab', { timeout: 10000 });
  const fabVisible = await page.$eval('#btnQuickReportFab', el => el.offsetWidth > 0 && el.offsetHeight > 0);
  const fabText = (await page.$eval('#btnQuickReportFab', el => el.textContent)).trim();

  // Screenshot home page with floating button
  await page.screenshot({ path: 'beluga/tests/quick_report_fab_home.png' });

  // 3. Click Floating Button to open modal
  await page.click('#btnQuickReportFab');
  await page.waitForSelector('#belugaQuickReportModal', { timeout: 5000 });
  await page.waitForFunction(() => {
    const el = document.getElementById('belugaQuickReportModal');
    return el && window.getComputedStyle(el).display !== 'none';
  });
  await page.waitForTimeout(800);

  const modalOpened = await page.$eval('#belugaQuickReportModal', el => window.getComputedStyle(el).display !== 'none');
  const capturedPageUrl = await page.$eval('#qrCurrentPageUrl', el => el.textContent.trim());

  // Screenshot Tab 1 (Express Ticket)
  await page.screenshot({ path: 'beluga/tests/quick_report_tab1_express.png' });

  // 4. Switch to Tab 2 (Fast Contact & FAQ)
  await page.click('#tabBtnContact');
  await page.waitForTimeout(500);

  const contactTabVisible = await page.$eval('#tabContentContact', el => window.getComputedStyle(el).display !== 'none');

  // Screenshot Tab 2 (Contact & FAQ)
  await page.screenshot({ path: 'beluga/tests/quick_report_tab2_contact.png' });

  // 5. Switch back to Tab 1 and test form interaction
  await page.click('#tabBtnReport');
  await page.waitForTimeout(400);

  // Click tag "+ สลิปไม่ผ่าน"
  await page.click('button:has-text("+ สลิปไม่ผ่าน")');
  const subjectValue = await page.$eval('#qrSubject', el => el.value);

  // Fill guest details
  const guestEmailInput = await page.$('#qrGuestEmail');
  if (guestEmailInput) {
    await page.fill('#qrGuestName', 'คุณสมชาย ใจดี');
    await page.fill('#qrGuestEmail', 'somchai@example.com');
    await page.fill('#qrGuestPhone', '0812345678');
  }

  // Fill amount and description
  await page.fill('#qrDisputedAmount', '990.00');
  await page.fill('#qrDescription', 'โอนเงินค่าแพ็กเกจแล้ว ยอด 990 บาท ผ่านแอป K-PLUS เมื่อเวลา 15:40 น. สลิปไม่ยอมปรับ รบกวนตรวจสอบด่วนครับ');

  // Submit report
  await page.click('#qrSubmitBtn');
  await page.waitForSelector('#qrSuccessBox', { timeout: 10000 });
  await page.waitForTimeout(1000);

  const successVisible = await page.$eval('#qrSuccessBox', el => window.getComputedStyle(el).display !== 'none');
  const ticketNo = await page.$eval('#qrSuccessTicketNo', el => el.textContent.trim());

  // Screenshot Tab 1 Success State
  await page.screenshot({ path: 'beluga/tests/quick_report_success_state.png' });

  return {
    fabVisible,
    fabText,
    modalOpened,
    capturedPageUrl,
    contactTabVisible,
    subjectValue,
    successVisible,
    ticketNo
  };
}
