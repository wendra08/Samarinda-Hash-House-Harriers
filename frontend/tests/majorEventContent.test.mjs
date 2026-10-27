import test from 'node:test';
import assert from 'node:assert/strict';
import { eventMap, groupEventSponsors } from '../src/lib/majorEventContent.mjs';

test('event tiers are grouped in display order without empty tiers', () => {
    const groups = groupEventSponsors([{id: 1, tier: 'partner'}, {id: 2, tier: 'platinum'}, {id: 3, tier: 'silver'}]);
    assert.deepEqual(groups.map(g => g.title), ['Platinum', 'Silver', 'Mitra']);
    assert.deepEqual(groups[1].sponsors.map(s => s.id), [3]);
    assert.deepEqual(groups[2].sponsors.map(s => s.id), [1]);
    assert.deepEqual(groupEventSponsors([]), []);
});

test('map keeps zero coordinates and disallows unrelated hosts', () => {
    const map = eventMap({latitude: 0, longitude: 117, route_map_url: 'https://google.com.evil.test/maps/embed'});
    assert.equal(new URL(map.embed).searchParams.get('q'), '0,117');
    assert.equal(new URL(map.link).hostname, 'www.google.com');
    assert.equal(eventMap({}).embed, null);
});

test('Google embed and share URLs remain usable', () => {
    const embed = 'https://www.google.com/maps/embed?pb=location';
    assert.equal(eventMap({route_map_url: embed}).embed, embed);
    const map = eventMap({route_map_url: 'https://maps.app.goo.gl/location', location: 'Samarinda'});
    assert.equal(map.link, 'https://maps.app.goo.gl/location');
    assert.equal(new URL(map.embed).searchParams.get('q'), 'Samarinda');
});
