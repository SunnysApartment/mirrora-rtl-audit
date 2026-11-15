"""Headless check of the page audit against tests/fixtures/overlay-page.html.

Run: python3 tests/overlay-check.py  (needs: pip install playwright; a local Chrome/Chromium)
"""
import pathlib
import sys

from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).resolve().parent
PAGE = (ROOT / "fixtures" / "overlay-page.html").as_uri()

with sync_playwright() as p:
    try:
        browser = p.chromium.launch(channel="chrome")
    except Exception:  # noqa: BLE001 - fall back to bundled Chromium
        browser = p.chromium.launch()
    page = browser.new_page()
    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)))
    page.goto(PAGE)
    page.wait_for_selector("#rtld-panel", timeout=5000)

    labels = page.eval_on_selector_all("#rtld-panel .rtld-item strong", "els => els.map(e => e.textContent)")
    boxes = page.eval_on_selector_all("#rtld-layer .rtld-box", "els => els.length")
    page.screenshot(path=str(ROOT / "overlay-screenshot.png"), full_page=True)
    browser.close()

expected = {
    "Physical text alignment",
    "Letter-spacing on Arabic text",
    "Punctuation on the wrong side",
    "LTR field shown right-to-left",
    "Directional icon not mirrored",
    "Arabic text uses a fallback font",
    "Mixed digit systems",
    "Mixed-direction text",
}
counts = {label: labels.count(label) for label in expected}
print("Issues:", labels)
print("Boxes:", boxes)
failed = bool(errors)
for label, n in counts.items():
    ok = n == 1
    failed |= not ok
    print(("  ok   " if ok else "  FAIL ") + f"{label}: {n} (expected 1)")
if len(labels) != len(expected):
    failed = True
    print(f"  FAIL total issues {len(labels)} (expected {len(expected)})")
if errors:
    print("JS errors:", errors)
print("FAILED" if failed else "All overlay checks passed")
sys.exit(1 if failed else 0)
