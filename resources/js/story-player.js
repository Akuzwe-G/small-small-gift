export function readingDuration(words, mood = 'thoughtful', kind = 'memory') {
    if (kind === 'letter' || kind === 'closing') return null;
    const quiet = mood === 'tender' || mood === 'quiet';
    return Math.ceil(Math.max(quiet ? 48 : 28, words / (quiet ? 105 : 155) * 60 + 10) * 1000);
}

export class ReadingClock {
    constructor(duration = null) { this.reset(duration); }
    reset(duration) { this.duration = duration; this.elapsed = 0; this.previous = null; }
    tick(now, paused = false) {
        const delta = this.previous === null ? 0 : Math.min(250, Math.max(0, now - this.previous));
        this.previous = now;
        if (!paused && this.duration !== null) this.elapsed = Math.min(this.duration, this.elapsed + delta);
        return this.duration !== null && this.elapsed >= this.duration;
    }
    get progress() { return this.duration ? this.elapsed / this.duration : 0; }
}

export const isInteractive = target => Boolean(target?.closest?.('button,a,input,select,textarea,label,summary,[role="button"],[data-interactive]'));

export class StorySound {
    constructor() { this.context = null; this.voices = []; }
    async enable() {
        const Audio = window.AudioContext || window.webkitAudioContext;
        if (!Audio) return false;
        this.context ||= new Audio();
        await this.context.resume();
        if (!this.voices.length) {
            [130.81, 196, 261.63].forEach((frequency, i) => {
                const oscillator = this.context.createOscillator();
                const gain = this.context.createGain();
                oscillator.frequency.value = frequency;
                gain.gain.value = .0025 / (i + 1);
                oscillator.connect(gain).connect(this.context.destination);
                oscillator.start();
                this.voices.push(oscillator);
            });
        }
        return true;
    }
    suspend() { this.context?.suspend().catch(() => {}); }
    chime(kind = 'page') {
        if (!this.context || this.context.state !== 'running') return;
        const start = this.context.currentTime;
        const frequencies = kind === 'celebrate' ? [523.25, 659.25, 783.99] : [kind === 'page' ? 330 : 660];
        frequencies.forEach((frequency, i) => {
            const oscillator = this.context.createOscillator();
            const gain = this.context.createGain();
            const time = start + i * .09;
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0, time);
            gain.gain.linearRampToValueAtTime(.018, time + .015);
            gain.gain.exponentialRampToValueAtTime(.0001, time + .6);
            oscillator.connect(gain).connect(this.context.destination);
            oscillator.start(time); oscillator.stop(time + .65);
        });
    }
    destroy() { this.voices.forEach(voice => voice.stop()); this.voices = []; this.context?.close().catch(() => {}); }
}

export function createJourney() {
    let clock = new ReadingClock();
    let soundscape;
    let animation;
    let transitionTimer;
    let confettiTimer;
    let update;
    let endVisibleSince = null;
    const listeners = [];
    const listen = (object, name, callback, options) => {
        object.addEventListener(name, callback, options);
        listeners.push(() => object.removeEventListener(name, callback, options));
    };
    return {
        index: 0, opened: false, entering: false, letterOpen: false,
        sound: false, confetti: false, quiz: '', won: false, frames: [],
        manualPaused: false, holding: false, interactionPaused: false, tabHidden: false,
        readingAtEnd: true, reducedMotion: false, progress: 0, pointerX: 0, pointerY: 0,
        init() {
            this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.manualPaused = this.reducedMotion;
            this.frames = Array.from(this.$root.querySelectorAll('[data-frame]')).map(element => ({
                title: element.querySelector('h1,h2')?.textContent.trim() || 'A little story',
                kind: element.dataset.kind, mood: element.dataset.mood, night: element.dataset.theme === 'night',
                duration: readingDuration(Array.from(element.querySelectorAll('[data-reading-copy]')).map(node => node.textContent).join(' ').trim().split(/\s+/u).length, element.dataset.mood, element.dataset.kind),
            }));
            clock.reset(this.frames[0]?.duration);
            this.tabHidden = document.hidden;
            soundscape = new StorySound();
            listen(document, 'visibilitychange', () => {
                this.tabHidden = document.hidden;
                clock.previous = null;
                if (this.tabHidden) { this.holding = false; soundscape.suspend(); }
                else if (this.sound) soundscape.enable().catch(() => { this.sound = false; });
            });
            listen(window, 'blur', () => { this.tabHidden = true; this.holding = false; clock.previous = null; soundscape.suspend(); });
            listen(window, 'focus', () => { this.tabHidden = document.hidden; clock.previous = null; if (this.sound && !this.tabHidden) soundscape.enable().catch(() => { this.sound = false; }); });
            listen(window, 'pointerup', () => { this.holding = false; });
            listen(window, 'pointercancel', () => { this.holding = false; });
            listen(window, 'scroll', () => this.measureReading(), { passive: true });
            listen(window, 'wheel', () => { if (this.opened && !this.isFinal) this.engage(); }, { passive: true });
            listen(window, 'touchmove', () => { if (this.opened && !this.isFinal) this.engage(); }, { passive: true });
            listen(window, 'resize', () => this.measureReading(), { passive: true });
            listen(window, 'pagehide', () => soundscape.suspend());
            const media = window.matchMedia('(prefers-reduced-motion: reduce)');
            listen(media, 'change', event => { this.reducedMotion = event.matches; if (event.matches) this.manualPaused = true; });
            let lastPaint = 0;
            update = now => {
                const complete = clock.tick(now, this.paused);
                if (now - lastPaint > 90) {
                    this.progress = clock.progress;
                    this.measureReading();
                    if (!this.paused && !this.reducedMotion && !this.isFinal) {
                        const end = this.$root.querySelector(`[data-frame="${this.index}"] [data-reading-end]`);
                        if (end) {
                            const distance = Math.max(0, end.getBoundingClientRect().bottom + window.scrollY - window.innerHeight + 125);
                            const target = distance * Math.min(1, this.progress / .9);
                            if (target > window.scrollY + 2) window.scrollTo({ top: target, behavior: 'smooth' });
                        }
                    }
                    lastPaint = now;
                }
                if (this.readingAtEnd && !this.paused) endVisibleSince ??= now;
                else endVisibleSince = null;
                if (complete && !this.paused && endVisibleSince !== null && now - endVisibleSince >= 3500) this.next(false);
                animation = window.requestAnimationFrame(update);
            };
            animation = window.requestAnimationFrame(update);
        },
        destroy() {
            window.cancelAnimationFrame(animation);
            clearTimeout(transitionTimer); clearTimeout(confettiTimer);
            listeners.forEach(remove => remove()); soundscape?.destroy();
        },
        get isFinal() { return ['letter', 'closing'].includes(this.frames[this.index]?.kind); },
        get letterIndex() { return this.frames.findIndex(frame => frame.kind === 'letter'); },
        get paused() { return !this.opened || this.entering || this.manualPaused || this.holding || this.interactionPaused || this.tabHidden || this.isFinal || Boolean(this.$refs?.contents?.open); },
        get status() {
            if (!this.opened) return 'A little mystery, waiting for you.';
            if (this.isFinal) return 'Stay as long as you like.';
            if (this.interactionPaused) return 'Paused for you. Resume when you are ready.';
            if (this.manualPaused) return 'Paused. Your story, your pace.';
            if (this.holding) return 'Holding this moment.';
            if (!this.readingAtEnd) return 'The story is unfolding. Hold to linger.';
            return 'Hold the page to linger · or pause below';
        },
        unwrap() {
            if (this.opened) return;
            this.opened = true; this.entering = true; this.celebrate();
            transitionTimer = setTimeout(() => { this.entering = false; this.measureReading(); }, this.reducedMotion ? 0 : 1700);
        },
        togglePause() {
            if (this.interactionPaused) { this.interactionPaused = false; this.manualPaused = false; }
            else this.manualPaused = !this.manualPaused;
            clock.previous = null;
        },
        engage() { this.interactionPaused = true; clock.previous = null; },
        hold(event) { if (event.button === 0 && !isInteractive(event.target)) this.holding = true; },
        movePointer(event) {
            if (this.reducedMotion || event.pointerType === 'touch') return;
            this.pointerX = (event.clientX / window.innerWidth - .5) * 12;
            this.pointerY = (event.clientY / window.innerHeight - .5) * 8;
        },
        measureReading() {
            const element = this.$root.querySelector(`[data-frame="${this.index}"] [data-reading-end]`);
            this.readingAtEnd = !element || element.getBoundingClientRect().bottom <= window.innerHeight - 95;
        },
        go(index, manual = true) {
            if (!this.opened || index < 0 || index >= this.frames.length) return;
            this.$refs.contents.close();
            if (index === this.index) return;
            clearTimeout(transitionTimer);
            this.index = index; this.progress = 0; this.holding = false; this.interactionPaused = false;
            endVisibleSince = null;
            this.entering = true; this.readingAtEnd = false;
            clock.reset(this.frames[index].duration);
            this.$nextTick(() => {
                window.scrollTo({ top: 0, behavior: 'instant' });
                if (manual) this.$root.querySelector(`[data-frame="${index}"] .scene-title`)?.focus({ preventScroll: true });
                transitionTimer = setTimeout(() => { this.entering = false; this.measureReading(); }, this.reducedMotion ? 0 : (this.frames[index].mood === 'tender' ? 1200 : 850));
            });
            if (manual) this.chime();
        },
        next(manual = true) { if (!this.isFinal) this.go(this.index + 1, manual); },
        previous() { this.go(this.index - 1); },
        finish() { this.go(this.frames.findIndex(frame => frame.kind === 'closing')); },
        showContents() { this.$refs.contents.showModal(); clock.previous = null; },
        key(event) {
            if (isInteractive(event.target) || this.$refs.contents.open || !this.opened) return;
            if (event.code === 'Space') { event.preventDefault(); this.togglePause(); }
            if (event.code === 'ArrowRight') this.next();
            if (event.code === 'ArrowLeft') this.previous();
        },
        async toggleSound() {
            if (this.sound) { this.sound = false; soundscape.suspend(); }
            else { try { this.sound = await soundscape.enable(); if (this.sound) this.chime(); } catch { this.sound = false; } }
        },
        celebrate() {
            this.chime('celebrate');
            if (this.reducedMotion) return;
            clearTimeout(confettiTimer); this.confetti = true;
            confettiTimer = setTimeout(() => { this.confetti = false; }, 1500);
        },
        chime(kind = 'page') { if (this.sound) soundscape?.chime(kind); },
    };
}
