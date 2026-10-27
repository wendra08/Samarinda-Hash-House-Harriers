import test from 'node:test';
import assert from 'node:assert/strict';
import { saveRegistrationReceipt, importLegacyReceipt } from '../src/lib/registrationReceipts.mjs';

test('shared contact keeps separate identities and access tokens', () => {
    const first = { email: 'parent@example.test', token: 'first', result: { event_participant_id: 1, participant_name: 'First' } };
    const second = { email: first.email, token: 'second', result: { event_participant_id: 2, participant_name: 'Second' } };
    const history = saveRegistrationReceipt([first], second);
    assert.equal(history.length, 2);
    const updated = saveRegistrationReceipt(history, { ...first, result: { ...first.result, payment_status: 'confirmed' } });
    assert.equal(updated.length, 2);
    assert.deepEqual(updated.find(entry => entry.result.event_participant_id === 2), second);
    assert.equal(updated.find(entry => entry.result.event_participant_id === 1).token, 'first');
});

test('legacy receipt is imported once and does not replace refreshed status', () => {
    const legacy = { email: 'old@example.test', result: { event_participant_id: 3, payment_status: 'pending' } };
    const migrated = importLegacyReceipt([], legacy, { 'old@example.test': 'old-token' });
    assert.equal(migrated[0].token, 'old-token');
    const refreshed = saveRegistrationReceipt(migrated, { ...migrated[0], result: { ...legacy.result, payment_status: 'confirmed' } });
    assert.deepEqual(importLegacyReceipt(refreshed, legacy, {}), refreshed);
});
