export default async function run(page, ui) {
  // Desktop standard viewport (1440x900)
  await page.setViewportSize({ width: 1440, height: 900 });

  // 1. Log in as founder
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Open chat thread 6
  await page.goto('http://127.0.0.1/test/beluga/public/chat?thread=6', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(2000);

  const desktopState = await page.evaluate(() => {
    const threadList = document.querySelector('.dashboard-chat-thread-list');
    const currentChat = document.querySelector('.dashboard-chat-current');
    const backBtn = document.querySelector('.chat-back-btn');
    const buyBtnFull = document.querySelector('.buy-btn-full');

    return {
      threadListVisible: threadList ? window.getComputedStyle(threadList).display !== 'none' : false,
      threadListWidth: threadList ? threadList.offsetWidth : null,
      currentChatVisible: currentChat ? window.getComputedStyle(currentChat).display !== 'none' : false,
      currentChatWidth: currentChat ? currentChat.offsetWidth : null,
      backBtnVisible: backBtn ? window.getComputedStyle(backBtn).display !== 'none' : false,
      buyBtnFullVisible: buyBtnFull ? window.getComputedStyle(buyBtnFull).display !== 'none' : false
    };
  });

  await page.screenshot({ path: 'beluga/tests/chat_desktop_view.png' });

  return desktopState;
}
