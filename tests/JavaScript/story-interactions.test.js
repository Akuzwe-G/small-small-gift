import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const interaction = readFileSync(new URL('../../resources/views/interaction.blade.php', import.meta.url), 'utf8');
const gift = readFileSync(new URL('../../resources/views/gift.blade.php', import.meta.url), 'utf8');
const blocks = new Map([...interaction.matchAll(/@case\((\d+)\)(.*?)@break/gs)].map(match => [Number(match[1]), match[2]]));
const clicks = source => [...source.matchAll(/@click="([^"]+)"/g)].map(match => match[1]);
function state() {
    return { revealed: false, choice: '', travelling: false, letterOpen: false, won: false, quiz: '', chimes: 0, celebrations: 0, chime() { this.chimes++; }, celebrate() { this.celebrations++; } };
}
function activate(expression, scope) {
    const safeFixtureExpression = expression.replace(/@js\(\$story\['copy'\]\['([^']+)'\]\)/g, (_, key) => JSON.stringify(`fixture-${key}`));
    Function('state', `with (state) { ${safeFixtureExpression} }`)(scope);
}

test('both rivalry choices produce their own authenticated response copy', () => {
    const scope = state(); const actions = clicks(blocks.get(3));
    activate(actions[0], scope); assert.equal(scope.choice, 'fixture-text_059');
    activate(actions[1], scope); assert.equal(scope.choice, 'fixture-text_060');
});

test('the notebook opens and folds without changing the story', () => {
    const scope = state(); const action = clicks(blocks.get(4))[0];
    activate(action, scope); assert.equal(scope.revealed, true);
    activate(action, scope); assert.equal(scope.revealed, false);
});

test('focus game accepts one choice, gives feedback and can be replayed', () => {
    const scope = state(); const actions = clicks(blocks.get(5));
    activate(actions[0], scope); assert.equal(scope.revealed, true); assert.equal(scope.chimes, 1);
    activate(actions[1], scope); assert.equal(scope.revealed, false);
});

test('the playful debt action is local feedback and creates no request or agreement', () => {
    const scope = state(); const action = clicks(blocks.get(6))[0];
    assert.equal(action, 'revealed = true');
    activate(action, scope); assert.equal(scope.revealed, true);
    assert.equal(scope.celebrations, 0);
});

test('the tiny route travels and returns', () => {
    const scope = state(); const action = clicks(blocks.get(8))[0];
    activate(action, scope); assert.equal(scope.travelling, true);
    activate(action, scope); assert.equal(scope.travelling, false);
});

test('the birthday box and certificate can each be opened and closed', () => {
    for (const id of [9, 13]) {
        const scope = state(); const action = clicks(blocks.get(id))[0];
        activate(action, scope); assert.equal(scope.revealed, true);
        activate(action, scope); assert.equal(scope.revealed, false);
    }
});

test('championship rejects one answer and celebrates the intended answer', () => {
    const scope = state(); const answers = clicks(gift).filter(expression => expression.startsWith('quiz ='));
    activate(answers[0], scope); assert.equal(scope.quiz, 'fixture-text_001'); assert.equal(scope.won, false);
    activate(answers[1], scope); assert.equal(scope.quiz, 'fixture-text_002'); assert.equal(scope.won, true); assert.equal(scope.celebrations, 1);
});

test('the sealed letter opens only by a direct action and can be folded again', () => {
    const scope = state(); const action = clicks(gift).find(expression => expression.startsWith('letterOpen = !'));
    activate(action, scope); assert.equal(scope.letterOpen, true); assert.equal(scope.chimes, 1);
    activate(action, scope); assert.equal(scope.letterOpen, false);
});
