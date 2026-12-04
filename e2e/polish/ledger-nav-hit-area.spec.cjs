// Ledger shell: each teacher nav link fills its row (the hover highlight is the click target), and the
// page backdrop shows the dot background. Real shell CSS, measured with elementFromPoint and real pointer
// moves at 1440, 1024 (icon rail) and 390 (drawer). In the rail, the footer (bell above the avatar) is
// whole: a clipped avatar scrolled the footer when clicked, and the sidebar-scroll handler then closed
// the account menu it had just opened. Run: node e2e/polish/ledger-nav-hit-area.spec.cjs
const path = require('path');
const fs = require('fs');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'public/build/manifest.json'), 'utf8'));
const sheets = [
  path.join(root, 'public/build', manifest['resources/css/tailwind.css'].file),
  path.join(root, 'public/css/admin.css'),
  path.join(root, 'public/css/dashboard-refresh.css'),
  path.join(root, 'public/css/ledger-shell.css'),
].map((file) => fs.readFileSync(file, 'utf8'));

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

function item(label) {
  return `<li class="py-3 px-3 dashboard-menu-item"><a href="#${label}" class="flex items-center" aria-label="${label}" title="${label}">`
    + '<svg width="20" height="20" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/></svg>'
    + `<span class="ml-3">${label}</span></a></li>`;
}

// The rendered sidebar footer (structure and classes from the teacher page; labels are placeholders).
const FOOTER = '<div class="dashboard-sidebar-footer" data-testid="dashboard-sidebar-footer"><div class="sidebar-account-row">'
  + '<div class="dashboard-sidebar-footer-bell"><div><a href="#" class="block cursor:pointer no-underline -mt-1">'
  + '<div class="relative flex" style="padding: 10px 15px;"><div><svg class="w-8 h-8 fill-current text-gray-500" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/></svg></div></div></a></div></div>'
  + '<div class="profile-click account-card" data-account-card=""><button type="button" class="account-card__trigger" aria-haspopup="menu" aria-expanded="false" aria-label="Teacher" data-account-trigger="">'
  + '<span class="ds-profile-photo account-initials account-card__avatar" aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;width:36px;height:36px;border-radius:50%;background:#B45309;color:#fff;">TT</span>'
  + '<span class="account-card__identity"><span class="account-card__name">Teacher</span> <span class="account-card__email">teacher@example.test</span></span>'
  + '<svg class="account-card__chevron" width="16" height="16" viewBox="0 0 24 24"></svg></button></div></div></div>';

function pageHtml(docked) {
  const items = ['Dashboard', 'Classes', 'Timetable'].map(item).join('');
  return `<!doctype html><html class="${docked ? 'ka-toshi-docked' : ''}"><head><style>${sheets.join('\n')}</style></head>
    <body class="font-primary antialiased min-h-screen overflow-x-hidden ledger-shell" data-ledger-shell>
      <div id="app"><main class="flex w-full min-h-screen relative">
        <div class="sidebar self-stretch" id="app-sidebar-wrap">
          <div id="admin-sidebar" class="hidden md:flex md:flex-col h-full lg:w-48 md:w-48 dashboard-themed-sidebar admin-sidebar">
            <div class="flex-1 header-wrapper-b"><ul class="list-reset text-sm">${items}</ul></div>
            ${FOOTER}
          </div>
          <div id="res_sidebar" class="admin-sidebar"><div class="header-wrapper-b drawer-nav"><ul class="list-reset text-sm">${items}</ul></div></div>
        </div>
        <div class="bg-gray-200 dashboard-content-area flex-1 min-w-0 px-4 ledger-page"><p>Page</p></div>
      </main></div>
    </body></html>`;
}

async function checkRows(page, name, sidebar) {
  const rows = await page.locator(sidebar + ' .dashboard-menu-item').evaluateAll((lis) => lis.map((li) => {
    const r = li.getBoundingClientRect();
    const a = li.querySelector('a').getBoundingClientRect();
    return { top: r.top, height: r.height, left: r.left, right: r.right, linkLeft: a.left, linkRight: a.right, linkHeight: a.height };
  }));
  assert(rows.length === 3, name + ' rows ' + rows.length);
  for (const row of rows) {
    const y = row.top + row.height / 2;
    // The link spans the row except its 8px inset, at most 8px from either edge.
    assert(row.linkLeft - row.left <= 8 && row.right - row.linkRight <= 8, name + ' link does not fill its row ' + JSON.stringify(row));
    assert(row.linkHeight >= 40, name + ' link height ' + row.linkHeight);
    for (const x of [row.linkLeft + 2, (row.linkLeft + row.linkRight) / 2, row.linkRight - 2]) {
      const hit = await page.evaluate(([px, py]) => {
        const el = document.elementFromPoint(px, py);
        return el && el.closest('a') ? el.closest('a').getAttribute('aria-label') : (el ? el.tagName : null);
      }, [x, y]);
      assert(hit && hit !== 'LI' && hit !== 'UL', name + ' point ' + Math.round(x) + ',' + Math.round(y) + ' hits ' + hit);
    }
  }
  // Real pointer: hover the row's right inset (outside the link). The row must not light up there.
  const first = rows[0];
  await page.mouse.move(first.right - 3, first.top + first.height / 2);
  const rowTint = await page.locator(sidebar + ' .dashboard-menu-item').first().evaluate((li) => getComputedStyle(li).backgroundColor);
  assert(rowTint === 'rgba(0, 0, 0, 0)' || rowTint === 'transparent', name + ' row tints on hover outside the link: ' + rowTint);
}

async function checkRailFooter(page, name) {
  const m = await page.evaluate(() => {
    const f = document.querySelector('#admin-sidebar .dashboard-sidebar-footer');
    const fr = f.getBoundingClientRect();
    const av = f.querySelector('.account-card__avatar').getBoundingClientRect();
    return { sh: f.scrollHeight, ch: f.clientHeight, fBottom: fr.bottom, avBottom: av.bottom, avTop: av.top, avX: av.left + av.width / 2, avY: av.top + av.height / 2 };
  });
  assert(m.sh <= m.ch, name + ' rail footer clips its content: ' + m.sh + 'px in ' + m.ch + 'px');
  assert(m.avBottom <= m.fBottom + 0.5, name + ' avatar cut off at the footer bottom: ' + JSON.stringify(m));
  const hit = await page.evaluate(([x, y]) => { const el = document.elementFromPoint(x, y); return !!(el && el.closest('[data-account-trigger]')); }, [m.avX, m.avY]);
  assert(hit, name + ' avatar centre does not hit the account trigger');
  await page.mouse.click(m.avX, m.avY);
  const st = await page.evaluate(() => document.querySelector('#admin-sidebar .dashboard-sidebar-footer').scrollTop);
  assert(st === 0, name + ' clicking the avatar scrolled the footer by ' + st + 'px (closes the account menu)');
}

async function check(browser, name) {
  const page = await browser.newPage();

  await page.setViewportSize({ width: 1440, height: 900 });
  await page.setContent(pageHtml(false));
  const backdrop = await page.locator('.dashboard-content-area').evaluate((el) => {
    const s = getComputedStyle(el);
    return { image: s.backgroundImage, size: s.backgroundSize };
  });
  assert(/radial-gradient/.test(backdrop.image) && backdrop.size === '12px 12px', name + ' no dot background: ' + JSON.stringify(backdrop));
  await checkRows(page, name + ' 1440', '#admin-sidebar');

  await page.setViewportSize({ width: 1024, height: 768 });
  await page.setContent(pageHtml(true));
  await checkRows(page, name + ' 1024 rail', '#admin-sidebar');
  await checkRailFooter(page, name + ' 1024 rail');

  await page.setViewportSize({ width: 390, height: 844 });
  await page.setContent(pageHtml(false));
  // The drawer slides in (res-drawer-in); measure it at rest.
  await page.addStyleTag({ content: '#res_sidebar{animation:none!important}' });
  await checkRows(page, name + ' 390 drawer', '#res_sidebar');

  await page.close();
}

(async () => {
  const chrome = await chromium.launch({ channel: 'chrome', headless: true });
  await check(chrome, 'chromium');
  await chrome.close();
  let webkitBrowser = null;
  try {
    webkitBrowser = await webkit.launch({ headless: true });
  } catch (error) {
    console.log('webkit SKIPPED (not installed: npx playwright install webkit)');
  }
  if (webkitBrowser) {
    await check(webkitBrowser, 'webkit');
    await webkitBrowser.close();
  }
  console.log('ledger-nav-hit-area pass');
})().catch((error) => {
  console.error(error.message || error);
  process.exit(1);
});
