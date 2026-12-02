import assert from 'node:assert/strict';
import { test } from 'node:test';
import { staleness } from '../../scripts/check-node-modules.mjs';

const lock = {
    '': { name: 'core' },
    'node_modules/vite': { version: '8.4.0' },
    'node_modules/@rolldown/binding-linux-x64-gnu': { version: '1.3.4', optional: true },
};

test('an install that matches the lock is not stale', () => {
    assert.deepEqual(staleness(lock, { 'node_modules/vite': { version: '8.4.0' } }), []);
});

test('an older, missing or extra package makes the install stale', () => {
    assert.deepEqual(staleness(lock, { 'node_modules/vite': { version: '8.3.5' } }), ['vite is 8.3.5, lock has 8.4.0']);
    assert.deepEqual(staleness(lock, {}), ['missing vite@8.4.0']);
    assert.deepEqual(staleness(lock, { 'node_modules/vite': { version: '8.4.0' }, 'node_modules/left-pad': { version: '1.0.0' } }), ['extra left-pad']);
});
