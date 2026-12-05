import assert from "node:assert/strict";
import { fileURLToPath } from "node:url";
import { createServer } from "vite";
import { chromium } from "playwright";

/**
 * Browser (Chromium) check that <KinetixToaster> shows the toasts a page
 * arrives with, driven against the gallery's `toaster-initial-flash` specimen.
 *
 *   npm run test:e2e:toaster
 *
 * The regression it locks down: the toaster fired those toasts in its own
 * setup, before vue-sonner's <Toaster> (its child) subscribed, and vue-sonner
 * never replays a toast published before a subscriber exists. Inertia visits
 * were fine (their flash event arrives later); every full page load with a
 * flash, like the return from an OAuth provider, showed nothing.
 */
const root = fileURLToPath(new URL("..", import.meta.url));

const server = await createServer({
  configFile: fileURLToPath(new URL("../vite.gallery.config.ts", import.meta.url)),
  root: root + "/gallery",
  logLevel: "warn",
});
await server.listen();
const base = `http://localhost:${server.config.server.port}`;

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1024, height: 600 } });

const failures = [];
page.on("pageerror", (e) => failures.push(`pageerror: ${e.message}`));

let step = "";
try {
  step = "load a page that arrived with a flashed toast";
  await page.goto(`${base}/?s=toaster-initial-flash`, { waitUntil: "networkidle" });

  step = "the toast is on screen";
  const toast = page
    .locator("[data-sonner-toast]")
    .filter({ hasText: "Could not connect that account. Please try again." })
    .first();
  await toast.waitFor({ state: "visible", timeout: 5000 });
  assert.equal(await toast.getAttribute("data-type"), "error", "it keeps its type");

  assert.deepEqual(failures, [], "no page exceptions");
  console.log("toaster-flash e2e: OK");
} catch (error) {
  console.error(`toaster-flash e2e FAILED at step: ${step}`);
  console.error(error);
  process.exitCode = 1;
} finally {
  await browser.close();
  await server.close();
}
