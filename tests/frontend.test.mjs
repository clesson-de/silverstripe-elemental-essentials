import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { createServer } from 'node:http';
import { after, before, test } from 'node:test';
import { chromium } from 'playwright';

const root = new URL('../', import.meta.url);
const video = await readFile(new URL('tests/fixtures/video.mp4', root));
const image = await readFile(new URL('tests/fixtures/image.png', root));
const script = await readFile(new URL('client/frontend/dist/bundle.js', root));
const css = await readFile(new URL('client/frontend/dist/bundle.css', root));
const imageBlock = (id) => `
  <div class="ee">
    <a class="ee__trigger" href="/image.png" data-ee-dialog="image-${id}" aria-label="Open image">
      <img src="/image.png" alt="Blue image">
    </a>
    <dialog class="ee__dialog" id="image-${id}" aria-label="Original image">
      <button type="button" data-ee-close autofocus>Close</button>
      <img data-ee-src="/image.png" alt="Blue image">
    </dialog>
  </div>`;
const html = `<!doctype html><html lang="en"><head><title>Essentials interaction test</title>
  <link rel="stylesheet" href="/bundle.css"><script src="/bundle.js" defer></script></head><body>
  ${imageBlock(1)}${imageBlock(2)}
  <div class="ee" data-ee-play-error="Playback failed">
    <a class="ee__trigger" href="/video.mp4" data-ee-dialog="video-1" aria-label="Open video">Preview</a>
    <dialog class="ee__dialog" id="video-1" aria-label="Video">
      <button type="button" data-ee-close autofocus>Close</button>
      <video controls playsinline preload="none" data-ee-src="/video.mp4"></video>
      <p role="status" data-ee-status></p>
    </dialog>
  </div>
  <div class="ee" data-ee-play-error="Playback failed">
    <video controls playsinline muted loop data-ee-decorative preload="metadata">
      <source src="/video.mp4" type="video/mp4">
    </video>
    <button type="button" data-ee-playback hidden data-ee-play="Play" data-ee-pause="Pause">Play</button>
    <p role="status" data-ee-status></p>
  </div>
  <div class="ee"><div class="ee__layout ee__layout--right ee__layout--text-only"><p>Text</p></div></div>
  </body></html>`;
let browser;
let server;
let url;

before(async () => {
  server = createServer((request, response) => {
    const resource = {
      '/bundle.js': ['text/javascript', script],
      '/bundle.css': ['text/css', css],
      '/video.mp4': ['video/mp4', video],
      '/image.png': ['image/png', image],
    }[request.url];
    response.setHeader('Content-Type', resource?.[0] ?? 'text/html');
    response.end(resource?.[1] ?? html);
  });
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  url = `http://127.0.0.1:${server.address().port}`;
  browser = await chromium.launch();
});

after(async () => {
  await browser?.close();
  await new Promise((resolve) => server?.close(resolve));
});

test('independent image modals trap focus, close with Escape and restore the trigger', async () => {
  const page = await browser.newPage({ reducedMotion: 'reduce' });
  await page.goto(url);
  await page.waitForSelector('button[aria-controls="image-1"]');
  for (const id of [1, 2]) {
    const selector = `button[aria-controls="image-${id}"]`;
    await page.locator(selector).click();
    assert.equal(await page.locator(`#image-${id}`).evaluate((dialog) => dialog.open), true);
    assert.equal(await page.evaluate(() => document.activeElement.hasAttribute('data-ee-close')), true);
    await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() =>
      document.activeElement === document.body || document.activeElement.closest('dialog') !== null,
    ), true);
    await page.keyboard.press('Escape');
    assert.equal(await page.locator(`#image-${id}`).evaluate((dialog) => dialog.open), false);
    await page.waitForFunction((target) => document.activeElement.getAttribute('aria-controls') === target, `image-${id}`);
  }
  await page.close();
});

test('video modal defers its source, plays on click and pauses/resets on close', async () => {
  const page = await browser.newPage({ reducedMotion: 'reduce' });
  await page.goto(url);
  assert.equal(await page.locator('#video-1 video').getAttribute('src'), null);
  await page.locator('button[aria-controls="video-1"]').click();
  await page.waitForFunction(() => !document.querySelector('#video-1 video').paused);
  await page.locator('#video-1 [data-ee-close]').click();
  await page.waitForFunction(() => document.querySelector('#video-1 video').paused);
  assert.equal(await page.locator('#video-1 video').evaluate((media) => media.currentTime), 0);
  assert.equal(await page.evaluate(() => document.activeElement.getAttribute('aria-controls')), 'video-1');
  await page.close();
});

test('decorative video respects reduced motion and offers real play/pause controls', async () => {
  const page = await browser.newPage({ reducedMotion: 'reduce' });
  await page.goto(url);
  await page.waitForSelector('[data-ee-playback]:not([hidden])');
  const media = page.locator('[data-ee-decorative]');
  assert.equal(await media.evaluate((item) => item.paused && item.muted && item.loop && !item.controls), true);
  await page.locator('[data-ee-playback]').click();
  await page.waitForFunction(() => !document.querySelector('[data-ee-decorative]').paused);
  await page.waitForFunction(() => document.querySelector('[data-ee-playback]').textContent === 'Pause');
  assert.equal(await page.locator('[data-ee-playback]').textContent(), 'Pause');
  await page.locator('[data-ee-playback]').click();
  await page.waitForFunction(() => document.querySelector('[data-ee-playback]').textContent === 'Play');
  assert.equal(await media.evaluate((item) => item.paused), true);
  assert.equal(await page.locator('[data-ee-playback]').textContent(), 'Play');
  await page.close();
});

test('decorative autoplay stops when reduced motion is enabled', async () => {
  const page = await browser.newPage({ reducedMotion: 'no-preference' });
  await page.goto(url);
  await page.waitForFunction(() => !document.querySelector('[data-ee-decorative]').paused);
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.waitForFunction(() => document.querySelector('[data-ee-decorative]').paused);
  await page.close();
});

test('no-JavaScript output preserves media links and native video controls', async () => {
  const page = await browser.newPage({ javaScriptEnabled: false });
  await page.goto(url);
  assert.equal(await page.locator('[data-ee-dialog="image-1"]').getAttribute('href'), '/image.png');
  assert.equal(await page.locator('[data-ee-dialog="video-1"]').getAttribute('href'), '/video.mp4');
  assert.equal(await page.locator('[data-ee-decorative]').getAttribute('controls'), '');
  assert.equal(await page.locator('[data-ee-playback]').isVisible(), false);
  await page.close();
});

test('text-only layout has one column on desktop', async () => {
  const page = await browser.newPage({ viewport: { width: 1200, height: 800 }, reducedMotion: 'reduce' });
  await page.goto(url);
  const columns = await page.locator('.ee__layout--text-only').evaluate(
    (layout) => getComputedStyle(layout).gridTemplateColumns.split(' ').length,
  );
  assert.equal(columns, 1);
  await page.close();
});

test('unsupported dialog browsers retain direct media links', async () => {
  const page = await browser.newPage({ reducedMotion: 'reduce' });
  await page.addInitScript(() => {
    HTMLDialogElement.prototype.showModal = undefined;
  });
  await page.goto(url);
  assert.equal(await page.locator('[data-ee-dialog="image-1"]').getAttribute('href'), '/image.png');
  assert.equal(await page.locator('button[aria-controls]').count(), 0);
  await page.close();
});

test('blocked playback announces an error and exposes native controls', async () => {
  const page = await browser.newPage({ reducedMotion: 'no-preference' });
  await page.addInitScript(() => {
    HTMLMediaElement.prototype.play = () => Promise.reject(new DOMException('Blocked playback', 'NotAllowedError'));
  });
  await page.goto(url);
  await page.waitForFunction(() => document.querySelector('[data-ee-decorative]').controls);
  const status = page.locator('[data-ee-decorative]').locator('..').locator('[data-ee-status]');
  assert.equal(await status.textContent(), 'Playback failed');
  await page.close();
});
