export function groupEventSponsors(sponsors) {
    return [
        { title: 'Platinum', key: 'platinum', sponsors: sponsors.filter(sponsor => sponsor.tier === 'platinum') },
        { title: 'Gold', key: 'gold', sponsors: sponsors.filter(sponsor => sponsor.tier === 'gold') },
        { title: 'Silver', key: 'silver', sponsors: sponsors.filter(sponsor => sponsor.tier === 'silver') },
        { title: 'Mitra', key: 'partners', sponsors: sponsors.filter(sponsor => ['partner', 'bronze', 'media_partner'].includes(sponsor.tier)) },
    ].filter(group => group.sponsors.length);
}

export function eventMap(event) {
    const coordinates = event.latitude !== null && event.latitude !== undefined && event.latitude !== '' &&
        event.longitude !== null && event.longitude !== undefined && event.longitude !== '' &&
        Number.isFinite(Number(event.latitude)) && Number.isFinite(Number(event.longitude));
    const query = coordinates ? `${event.latitude},${event.longitude}` : event.location || '';
    let configured;
    try {
        const url = new URL(event.route_map_url);
        if (url.protocol === 'https:' && ['google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id', 'maps.google.co.id', 'maps.app.goo.gl', 'goo.gl'].includes(url.hostname)) configured = url;
    } catch { /* Fall back to the event coordinates or place name. */ }
    const embed = configured?.pathname.startsWith('/maps/embed') ? configured.href : query ? `https://www.google.com/maps?q=${encodeURIComponent(query)}&output=embed` : null;
    return { link: configured?.href || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query || 'Samarinda')}`, embed };
}
