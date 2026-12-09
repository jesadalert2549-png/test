export default async function run(page, ui) {
  // Mobile standard viewport (iPhone 14 / modern Android: 390x844)
  await page.setViewportSize({ width: 390, height: 844 });

  const consoleLogs = [];
  const pageErrors = [];
  page.on('console', msg => consoleLogs.push(`[${msg.type()}] ${msg.text()}`));
  page.on('pageerror', err => pageErrors.push(`[PAGE_ERR] ${err.message}`));

  // 1. Log in as founder
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Test State 1: Mobile Chat List (/chat)
  await page.goto('http://127.0.0.1/test/beluga/public/chat', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(1500);

  const stateList = await page.evaluate(() => {
    const threadList = document.querySelector('.dashboard-chat-thread-list');
    const currentChat = document.querySelector('.dashboard-chat-current');
    const dock = document.getElementById('belugaMobileDock');

    return {
      threadListVisible: threadList ? window.getComputedStyle(threadList).display !== 'none' : false,
      threadListWidth: threadList ? threadList.offsetWidth : null,
      currentChatVisible: currentChat ? window.getComputedStyle(currentChat).display !== 'none' : false,
      dockVisible: dock ? window.getComputedStyle(dock).display !== 'none' : false,
      threadsCount: document.querySelectorAll('.dashboard-chat-thread-list a.nav-item').length
    };
  });

  await page.screenshot({ path: 'beluga/tests/chat_mobile_list.png' });

  // 3. Test State 2: Open Conversation (/chat?thread=6)
  await page.goto('http://127.0.0.1/test/beluga/public/chat?thread=6', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(2000);

  const stateActive = await page.evaluate(() => {
    const threadList = document.querySelector('.dashboard-chat-thread-list');
    const currentChat = document.querySelector('.dashboard-chat-current');
    const dock = document.getElementById('belugaMobileDock');
    const backBtn = document.querySelector('.chat-back-btn');
    const msgsBox = document.getElementById('msgs');
    const dealCards = document.querySelectorAll('.chat-deal-card');

    return {
      threadListVisible: threadList ? window.getComputedStyle(threadList).display !== 'none' : false,
      currentChatVisible: currentChat ? window.getComputedStyle(currentChat).display !== 'none' : false,
      currentChatWidth: currentChat ? currentChat.offsetWidth : null,
      dockVisible: dock ? window.getComputedStyle(dock).display !== 'none' : false,
      backBtnVisible: backBtn ? window.getComputedStyle(backBtn).display !== 'none' : false,
      msgsCount: msgsBox ? msgsBox.children.length : 0,
      dealCardsCount: dealCards.length
    };
  });

  await page.screenshot({ path: 'beluga/tests/chat_mobile_active_thread.png' });

  // 4. Test State 3: Send a message from mobile view
  const testMsg = 'ทดสอบแชทบนมือถือ Beluga Mobile ' + Date.now().toString().slice(-4);
  await page.fill('#msgInput', testMsg);
  await page.click('#sendChatMessage');
  await page.waitForTimeout(2500);

  const stateAfterSend = await page.evaluate((expected) => {
    const msgsBox = document.getElementById('msgs');
    return {
      msgsCount: msgsBox ? msgsBox.children.length : 0,
      containsSentText: msgsBox ? msgsBox.innerText.includes(expected) : false
    };
  }, testMsg);

  await page.screenshot({ path: 'beluga/tests/chat_mobile_sent_message.png' });

  // 5. Test State 4: Click Back Button to return to thread list
  const backBtnLocator = page.locator('.chat-back-btn');
  await backBtnLocator.click();
  await page.waitForTimeout(1500);

  const stateBack = await page.evaluate(() => {
    const threadList = document.querySelector('.dashboard-chat-thread-list');
    const dock = document.getElementById('belugaMobileDock');
    return {
      url: window.location.href,
      threadListVisible: threadList ? window.getComputedStyle(threadList).display !== 'none' : false,
      dockVisible: dock ? window.getComputedStyle(dock).display !== 'none' : false
    };
  });

  await page.screenshot({ path: 'beluga/tests/chat_mobile_returned_to_list.png' });

  return {
    stateList,
    stateActive,
    stateAfterSend,
    stateBack,
    consoleLogsCount: consoleLogs.length,
    pageErrors
  };
}
