const fs = require('fs');
const { chromium } = require('playwright');
const path = require('path');

const root = path.resolve(__dirname, '../..');
const jquery = path.join(root, 'public/js/jquery.min.js');
const custom = path.join(root, 'public/js/custom.js');

function assert(cond, message) {
  if (!cond) {
    throw new Error(message);
  }
}

// A13: the sidebar account menu opens above its card and never runs past the sidebar.
// It is the card's width, but never narrower than 224px ("Change password" on one line).
// A menu wider than the card grows leftwards from the card's right edge.
async function openA13(page, cardLeft, cardWidth) {
  await page.setViewportSize({ width: 1280, height: 680 });
  await page.setContent(`<!doctype html><style>.user-dtl{min-width:250px;transform:translateY(-4px) scale(1.02)}</style><body style="margin:0">
    <div id="admin-sidebar" style="position:fixed;left:0;top:64px;width:248px;height:616px;box-sizing:border-box;">
      <div class="profile-click account-card" style="position:absolute;left:${cardLeft}px;bottom:8px;width:${cardWidth}px;">
        <button type="button" data-account-trigger aria-controls="account-menu" aria-expanded="false" style="width:${cardWidth}px;height:56px;">Account</button>
        <div id="account-menu" class="user-dtl" data-account-menu hidden role="menu">
          <button type="button" role="menuitem" style="white-space:nowrap">demojunior@klassapp.xyz</button>
        </div>
      </div>
    </div>
    <a href="#content">Behind</a>
  </body>`);
  await page.addScriptTag({ path: jquery });
  await page.addScriptTag({ path: custom });
  await page.click('[data-account-trigger]');
  return page.evaluate(() => {
    const menu = document.querySelector('[data-account-menu]');
    const side = document.getElementById('admin-sidebar').getBoundingClientRect();
    const card = document.querySelector('[data-account-trigger]').getBoundingClientRect();
    const m = menu.getBoundingClientRect();
    return {
      menuLeft: Math.round(m.left),
      menuRight: Math.round(m.right),
      menuWidth: Math.round(m.width),
      sideLeft: Math.round(side.left),
      sideRight: Math.round(side.right),
      cardLeft: Math.round(card.left),
      cardRight: Math.round(card.right),
      cardWidth: Math.round(card.width),
      gap: Math.round(card.top - m.bottom),
    };
  });
}

async function testA13(page) {
  // A wide card: the menu sits exactly on it.
  const wide = await openA13(page, 8, 232);
  assert(wide.menuLeft === wide.cardLeft && wide.menuWidth === wide.cardWidth, 'A13 menu is not on the wide card: ' + JSON.stringify(wide));
  assert(wide.gap === 8, 'A13 gap is not 8px: ' + JSON.stringify(wide));

  // The real sidebar card (56 to 240, 184 wide): the menu is 224 wide, ends at the card's right edge.
  const real = await openA13(page, 56, 184);
  for (const box of [wide, real]) {
    assert(box.menuRight <= box.sideRight, 'A13 menu overhangs the sidebar: ' + JSON.stringify(box));
    assert(box.menuLeft >= box.sideLeft, 'A13 menu starts left of the sidebar: ' + JSON.stringify(box));
  }
  assert(real.menuWidth === 224, 'A13 menu is narrower than 224px: ' + JSON.stringify(real));
  assert(real.menuRight === real.cardRight, 'A13 menu does not end at the card right edge: ' + JSON.stringify(real));
  assert(real.gap === 8, 'A13 gap is not 8px: ' + JSON.stringify(real));
  return real;
}

async function testK111(page) {
  await page.setViewportSize({ width: 375, height: 812 });
  const blade = fs.readFileSync(path.join(root, 'resources/views/layouts/admin/sidebar.blade.php'), 'utf8');
  const button = (blade.match(/id="drawer-close"[^>]*>([\s\S]*?)<\/button>/) || [])[1] || '';
  await page.setContent(`<!doctype html><body style="margin:0">
    <button type="button" id="mobile-menu-trigger" aria-expanded="false">Menu</button>
    <div id="res_sidebar" class="hidden">
      <div class="ka-drawer-head">
        <button type="button" id="drawer-close" class="ka-drawer-close" aria-label="Close menu">${button}</button>
      </div>
    </div>
    <div class="dashboard-content-area"><a id="behind" href="#x">Behind the drawer</a></div>
  </body>`);
  await page.addScriptTag({ path: jquery });
  await page.addScriptTag({ path: custom });
  await page.click('#mobile-menu-trigger');
  const opened = await page.evaluate(() => ({
    focus: document.activeElement && document.activeElement.id,
    label: document.getElementById('drawer-close').getAttribute('aria-label'),
    icon: document.getElementById('drawer-close').textContent.trim(),
    inert: document.querySelector('.dashboard-content-area').hasAttribute('inert'),
    noLogo: document.querySelector('.ka-drawer-logo') === null,
  }));
  assert(opened.focus === 'drawer-close', 'K111 focus did not move to Close: ' + JSON.stringify(opened));
  assert(opened.label === 'Close menu', 'K111 aria-label: ' + opened.label);
  assert(opened.icon === '✕', 'K111 icon: ' + opened.icon);
  assert(opened.inert === true, 'K111 content is not inert');
  assert(opened.noLogo === true, 'K111 .ka-drawer-logo is still present in the drawer');
  await page.keyboard.press('Tab');
  const tabbed = await page.evaluate(() => {
    const content = document.querySelector('.dashboard-content-area');
    return content.contains(document.activeElement);
  });
  assert(tabbed === false, 'K111 Tab reached the page behind the drawer');
  await page.keyboard.press('Escape');
  const closed = await page.evaluate(() => document.activeElement && document.activeElement.id);
  assert(closed === 'mobile-menu-trigger', 'K111 Escape did not return focus: ' + closed);
  return opened;
}

(async () => {
  const browser = await chromium.launch({ channel: 'chrome', headless: true });
  const page = await browser.newPage();
  const a13 = await testA13(page);
  const k111 = await testK111(page);
  console.log(JSON.stringify({ a13, k111 }));
  await browser.close();
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
