import test from 'node:test';
import assert from 'node:assert/strict';
import { getFeaturedMajorEvents, getMajorEvents } from '../src/lib/majorEvents.mjs';

const now = new Date('2026-10-25T04:00:00Z');
const event = (id, start, end, status = 'publish', category = 'Major Events') => ({
    id, start_date: start, end_date: end, status, category: { name: category },
});
const events = [
    event(1, '2026-10-20', '2026-10-21', 'completed'),
    event(2, '2026-10-27', '2026-10-28'),
    event(3, '2026-10-24', '2026-10-26', 'ongoing'),
    event(4, '2026-10-26', '2026-10-27'),
    event(5, '2026-10-24', '2026-10-26', 'draft'),
    event(6, '2026-10-24', '2026-10-26', 'ongoing', 'Long Run'),
    event(7, '2026-10-18', '2026-10-19'),
    event(8, '2026-10-25', '2026-10-26', 'cancelled'),
];

test('Home shows two nearest active major events, ongoing before upcoming', () => {
    assert.deepEqual(getFeaturedMajorEvents(events, now).map(e => e.id), [3, 4]);
});

test('Archive includes past and future events, excludes draft and other categories', () => {
    assert.deepEqual(getMajorEvents(events, now).map(e => e.id), [3, 4, 2, 1, 7]);
    assert.equal(events[0].id, 1, 'does not mutate API response');
});

test('No active events leaves an empty Home selection, while archive remains available', () => {
    assert.deepEqual(getFeaturedMajorEvents(events, new Date('2027-01-01')), []);
    assert.equal(getMajorEvents(events, new Date('2027-01-01')).length, 5);
});
