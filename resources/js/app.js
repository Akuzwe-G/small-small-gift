import Alpine from 'alpinejs';

Alpine.data('giftJourney', () => ({
    stage: 0, memory: 1, unlocked: 0, opened: false, indexOpen: false,
    letterOpen: false, sound: false, confetti: false, quiz: '', won: false,
    stages: ['Unwrap', 'The lessons', 'The memories', 'The growth', 'The assessment', 'The letter'],
    go(stage) {
        if (stage > this.unlocked) return;
        this.stage = stage;
        this.memory = ({1: 1, 2: 6, 3: 12})[stage] || this.memory;
        this.indexOpen = false;
        this.focusPage();
    },
    focusPage() {
        this.$nextTick(() => {
            document.getElementById('journey').focus({preventScroll: true});
            window.scrollTo({top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'});
        });
    },
    unwrap() {
        this.opened = true;
        this.celebrate();
        setTimeout(() => { this.unlocked = Math.max(this.unlocked, 1); this.go(1); }, matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 700);
    },
    next() {
        if (this.stage >= 1 && this.stage <= 3 && this.memory < ({1: 5, 2: 11, 3: 16})[this.stage]) {
            this.memory++;
        } else {
            this.unlocked = Math.max(this.unlocked, Math.min(5, this.stage + 1));
            this.go(Math.min(5, this.stage + 1));
        }
        this.chime(); this.focusPage();
    },
    previous() {
        if (this.stage >= 1 && this.stage <= 3 && this.memory > ({1: 1, 2: 6, 3: 12})[this.stage]) {
            this.memory--;
        } else {
            this.stage = Math.max(0, this.stage - 1);
            this.memory = ({1: 5, 2: 11, 3: 16})[this.stage] || 1;
        }
        this.focusPage();
    },
    celebrate() {
        this.chime();
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        this.confetti = true;
        setTimeout(() => this.confetti = false, 1800);
    },
    chime() {
        if (!this.sound) return;
        const context = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        oscillator.connect(gain); gain.connect(context.destination);
        oscillator.frequency.setValueAtTime(660, context.currentTime);
        oscillator.frequency.exponentialRampToValueAtTime(880, context.currentTime + .15);
        gain.gain.setValueAtTime(.035, context.currentTime);
        gain.gain.exponentialRampToValueAtTime(.001, context.currentTime + .3);
        oscillator.start(); oscillator.stop(context.currentTime + .3);
        oscillator.onended = () => context.close();
    }
}));
window.Alpine = Alpine;
Alpine.start();
