import test from 'node:test';
import assert from 'node:assert/strict';
import { ReadingClock, readingDuration, createJourney, isInteractive } from '../../resources/js/story-player.js';

function harness(t, { reduced = false, bottom = 500, memoryCount = 16 } = {}) {
    const original = { window: globalThis.window, document: globalThis.document, setTimeout: globalThis.setTimeout, clearTimeout: globalThis.clearTimeout };
    const media = Object.assign(new EventTarget(), { matches: reduced });
    const document = Object.assign(new EventTarget(), { hidden: false });
    let callback;
    let time = 0;
    let readingBottom = bottom;
    const timers = new Map();
    let timerId = 0;
    let focused = 0;
    const window = Object.assign(new EventTarget(), {
        innerWidth: 1200, innerHeight: 900, scrollY: 0,
        matchMedia: () => media,
        requestAnimationFrame: fn => { callback = fn; return 1; },
        cancelAnimationFrame: () => { callback = null; }, scrollTo() {},
    });
    Object.assign(globalThis, { window, document, setTimeout: fn => { timers.set(++timerId, fn); return timerId; }, clearTimeout: id => timers.delete(id) });
    const frames = Array.from({ length: memoryCount + 4 }, (_, index) => ({
        dataset: { kind: index === 0 ? 'opening' : index === memoryCount + 1 ? 'assessment' : index === memoryCount + 2 ? 'letter' : index === memoryCount + 3 ? 'closing' : 'memory', mood: [7, 11, 15, 16, memoryCount + 2].includes(index) ? 'tender' : 'thoughtful' },
        querySelector: () => ({ textContent: `Fixture scene ${index}` }),
        querySelectorAll: () => [{ textContent: 'word '.repeat(index === 13 ? 250 : 70) }],
    }));
    const root = {
        querySelectorAll: () => frames,
        querySelector: selector => selector.includes('data-reading-end') ? { getBoundingClientRect: () => ({ bottom: readingBottom }) } : { focus: () => focused++ },
    };
    const journey = createJourney();
    journey.$root = root;
    journey.$refs = { contents: { open: false, close() { this.open = false; }, showModal() { this.open = true; } } };
    journey.$nextTick = fn => fn();
    journey.init();
    const settle = () => { const pending = [...timers.values()]; timers.clear(); pending.forEach(fn => fn()); };
    const tick = milliseconds => { for (let i = 0; i < milliseconds; i += 100) { time += 100; callback?.(time); } };
    const start = () => { journey.unwrap(); settle(); };
    t.after(() => { journey.destroy(); Object.assign(globalThis, original); });
    return { journey, tick, start, settle, window, document, media, timers, setBottom: value => { readingBottom = value; journey.measureReading(); }, get focused() { return focused; } };
}

test('reading time scales with content and slows down tender memories', () => {
    assert.ok(readingDuration(300) > readingDuration(80));
    assert.ok(readingDuration(100, 'tender') > readingDuration(100, 'playful'));
    assert.ok(readingDuration(100, 'quiet') >= 48000);
    assert.equal(readingDuration(1000, 'tender', 'letter'), null);
    assert.equal(readingDuration(40, 'tender', 'closing'), null);
});

test('clock preserves elapsed reading time during pauses and never catches up from background time', () => {
    const clock = new ReadingClock(1000);
    clock.tick(0); clock.tick(200);
    assert.equal(clock.elapsed, 200);
    clock.tick(10000, true);
    assert.equal(clock.elapsed, 200);
    clock.tick(10200);
    assert.equal(clock.elapsed, 400);
    clock.tick(50000);
    assert.equal(clock.elapsed, 650);
});

test('opening stays sealed until a gesture, then advances automatically at reading completion', t => {
    const h = harness(t);
    h.tick(60000);
    assert.equal(h.journey.index, 0);
    assert.equal(h.journey.progress, 0);
    h.start(); h.tick(45000);
    assert.equal(h.journey.index, 1);
    assert.equal(h.journey.entering, true);
    h.settle(); h.tick(45000);
    assert.equal(h.journey.index, 2);
});

test('holding a reading area pauses and release resumes; buttons are never treated as holds', t => {
    const h = harness(t); h.start(); h.tick(10000);
    const before = h.journey.progress;
    h.journey.hold({ button: 0, target: { closest: () => null } });
    h.tick(60000);
    assert.equal(h.journey.progress, before);
    assert.equal(h.journey.index, 0);
    h.window.dispatchEvent(new Event('pointerup')); h.tick(45000);
    assert.equal(h.journey.index, 1);
    h.journey.hold({ button: 0, target: { closest: () => ({}) } });
    assert.equal(h.journey.holding, false);
    assert.equal(isInteractive({ closest: () => ({}) }), true);
});

test('game interactions stay paused until an explicit resume', t => {
    const h = harness(t); h.start(); h.journey.go(3); h.settle(); h.tick(1000);
    h.journey.engage(); const before = h.journey.progress;
    h.tick(60000);
    assert.equal(h.journey.index, 3); assert.equal(h.journey.progress, before);
    assert.match(h.journey.status, /Paused for you/);
    h.journey.togglePause(); h.tick(45000);
    assert.equal(h.journey.index, 4);
});

test('manual pause is independent of a held pointer', t => {
    const h = harness(t); h.start(); h.journey.togglePause();
    h.journey.holding = true; h.window.dispatchEvent(new Event('pointerup')); h.tick(60000);
    assert.equal(h.journey.index, 0);
    assert.equal(h.journey.manualPaused, true);
    h.journey.togglePause(); h.tick(45000); assert.equal(h.journey.index, 1);
});

test('inactive tabs pause both reading and opening; returning cannot skip a scene', t => {
    const h = harness(t); h.start(); h.tick(5000);
    h.document.hidden = true; h.document.dispatchEvent(new Event('visibilitychange'));
    h.tick(300000); assert.equal(h.journey.index, 0);
    h.document.hidden = false; h.document.dispatchEvent(new Event('visibilitychange'));
    h.tick(1000); assert.equal(h.journey.index, 0);
    h.tick(45000); assert.equal(h.journey.index, 1);
});

test('overflowing scenes cannot cut before the final paragraph is visible and has lingered', t => {
    const h = harness(t, { bottom: 1400 }); h.start(); h.tick(120000);
    assert.equal(h.journey.index, 0); assert.equal(h.journey.progress, 1);
    assert.match(h.journey.status, /unfolding/);
    h.setBottom(600); h.tick(1000); assert.equal(h.journey.index, 0);
    h.tick(4000); assert.equal(h.journey.index, 1);
});

test('chapter browser pauses reading, closes even on the current scene and supports every chapter', t => {
    const h = harness(t); h.start(); h.journey.showContents(); h.tick(60000);
    assert.equal(h.journey.index, 0); h.journey.go(0);
    assert.equal(h.journey.$refs.contents.open, false);
    for (let index = 1; index <= 18; index++) { h.journey.go(index); h.settle(); assert.equal(h.journey.index, index); }
    assert.ok(h.focused >= 18);
    h.journey.go(-1); assert.equal(h.journey.index, 18);
    h.journey.go(20); assert.equal(h.journey.index, 18);
});

test('the complete letter never automatically advances, whether open or folded', t => {
    const h = harness(t); h.start(); h.journey.go(18); h.settle();
    h.journey.letterOpen = true; h.tick(600000); assert.equal(h.journey.index, 18);
    h.journey.letterOpen = false; h.tick(600000); assert.equal(h.journey.index, 18);
    h.journey.next(); assert.equal(h.journey.index, 18);
    h.journey.finish(); h.settle(); assert.equal(h.journey.index, 19);
    h.journey.previous(); h.settle(); assert.equal(h.journey.index, 18);
});

test('reduced motion starts in manual mode and suppresses celebration', t => {
    const h = harness(t, { reduced: true }); h.start(); h.tick(60000);
    assert.equal(h.journey.index, 0); assert.equal(h.journey.manualPaused, true); assert.equal(h.journey.confetti, false);
    h.journey.togglePause(); h.tick(45000); assert.equal(h.journey.index, 1);
});

test('keyboard controls do not hijack focused interactive elements', t => {
    const h = harness(t); h.start();
    h.journey.key({ target: { closest: () => ({}) }, code: 'ArrowRight' }); assert.equal(h.journey.index, 0);
    h.journey.key({ target: { closest: () => null }, code: 'ArrowRight' }); h.settle(); assert.equal(h.journey.index, 1);
    h.journey.key({ target: { closest: () => null }, code: 'ArrowLeft' }); h.settle(); assert.equal(h.journey.index, 0);
});

test('sound stays off without a gesture and teardown removes animation and listeners', t => {
    const h = harness(t); h.start(); assert.equal(h.journey.sound, false);
    h.journey.destroy(); h.journey.tabHidden = false;
    h.document.hidden = true; h.document.dispatchEvent(new Event('visibilitychange'));
    assert.equal(h.journey.tabHidden, false);
    assert.equal(h.timers.size, 0);
});

test('an added reading chapter does not become a final scene or break letter navigation', t => {
    const h = harness(t, { memoryCount: 17 }); h.start();
    assert.equal(h.journey.frames.length, 21);
    h.journey.go(17); h.settle(); assert.equal(h.journey.isFinal, false);
    h.tick(45000); assert.equal(h.journey.index, 18);
    h.settle(); h.tick(45000); assert.equal(h.journey.index, 19);
    h.settle(); assert.equal(h.journey.letterIndex, 19);
    h.journey.letterOpen = true; h.tick(600000); assert.equal(h.journey.index, 19);
    h.journey.next(); assert.equal(h.journey.index, 19);
    h.journey.finish(); h.settle(); assert.equal(h.journey.index, 20);
});
