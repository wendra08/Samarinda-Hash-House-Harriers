export function getMajorEvents(events, now = new Date()) {
    const time = Number(now);
    const isActive = (event) =>
        ["publish", "ongoing"].includes(event.status) &&
        new Date(event.end_date).getTime() >= time;

    return events
        .filter((event) => event.category?.name === "Major Events" &&
            ["publish", "ongoing", "completed"].includes(event.status))
        .sort((a, b) => {
            const aActive = isActive(a);
            const bActive = isActive(b);
            if (aActive !== bActive) return aActive ? -1 : 1;
            return aActive
                ? new Date(a.start_date) - new Date(b.start_date)
                : new Date(b.start_date) - new Date(a.start_date);
        });
}

export function getFeaturedMajorEvents(events, now = new Date()) {
    return getMajorEvents(events, now)
        .filter((event) => ["publish", "ongoing"].includes(event.status) &&
            new Date(event.end_date) >= now)
        .slice(0, 2);
}
