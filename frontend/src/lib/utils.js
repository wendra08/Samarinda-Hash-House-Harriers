const WITA_TIMEZONE = 'Asia/Makassar';

function getWitaParts(date) {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: WITA_TIMEZONE,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(date);

    const map = {};
    for (const p of parts) {
        if (p.type !== 'literal') map[p.type] = p.value;
    }
    return map;
}

export function parseLocalWITA(dateString) {
    if (!dateString) return null;
    if (dateString instanceof Date) {
        return Number.isNaN(dateString.getTime()) ? null : dateString;
    }

    const raw = String(dateString).trim();
    if (!raw) return null;

    // Jika sudah memiliki offset timezone (Z atau +08:00 / -05:00), parse langsung agar tidak bergeser.
    const hasTimezone = /(?:Z|[+-]\d{2}:?\d{2})$/i.test(raw);
    const normalized = hasTimezone
        ? raw
        : `${raw.replace(' ', 'T')}+08:00`;

    const date = new Date(normalized);
    return Number.isNaN(date.getTime()) ? null : date;
}

export function dateConverted(date) {
    const parsed = parseLocalWITA(date);
    if (!parsed) return "-";
    return parsed.toLocaleDateString('id-ID', {
        timeZone: WITA_TIMEZONE,
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

// Tanggal bahasa Indonesia + jam WITA (Asia/Makassar, UTC+8)
export function dateConvertedWITA(dateString) {
    const date = parseLocalWITA(dateString);
    if (!date) return "-";

    const formattedDate = date.toLocaleDateString('id-ID', {
        timeZone: WITA_TIMEZONE,
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const parts = getWitaParts(date);
    return `${formattedDate}, ${parts.hour}:${parts.minute} WITA`;
}

export function concateDate(start, end, isOngoing) {
    const now = new Date();
    const startDate = parseLocalWITA(start);
    if (!startDate) return "-";

    if (startDate > now || isOngoing == true) {
        return `${dateConvertedWITA(start)} - ${dateConvertedWITA(end)}`
    } else {
        return dateConvertedWITA(start);
    }
}

export function formatRunSchedule(start, end) {
    const startDate = parseLocalWITA(start);
    const endDate = parseLocalWITA(end);

    if (!startDate) {
        return {
            dayName: "-",
            dayShort: "---",
            dayNumber: "--",
            monthShort: "---",
            year: "",
            fullDate: "Jadwal menyusul",
            shortDate: "Jadwal menyusul",
            timeRange: "- WITA",
            sameDay: true,
        };
    }

    const startParts = getWitaParts(startDate);
    const endParts = endDate ? getWitaParts(endDate) : null;

    const startClock = `${startParts.hour}:${startParts.minute}`;
    const endClock = endParts ? `${endParts.hour}:${endParts.minute}` : null;

    const dayName = startDate.toLocaleDateString('id-ID', { timeZone: WITA_TIMEZONE, weekday: 'long' });
    const dayShort = startDate.toLocaleDateString('id-ID', { timeZone: WITA_TIMEZONE, weekday: 'short' }).toUpperCase();
    const dayNumber = startParts.day;
    const monthShort = startDate.toLocaleDateString('id-ID', { timeZone: WITA_TIMEZONE, month: 'short' }).toUpperCase();
    const year = startParts.year;
    const shortDate = startDate.toLocaleDateString('id-ID', {
        timeZone: WITA_TIMEZONE,
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const sameDay = !endParts || (
        startParts.year === endParts.year &&
        startParts.month === endParts.month &&
        startParts.day === endParts.day
    );

    if (sameDay) {
        return {
            dayName,
            dayShort,
            dayNumber,
            monthShort,
            year,
            fullDate: `${dayName}, ${shortDate}`,
            shortDate,
            timeRange: endClock ? `${startClock} – ${endClock} WITA` : `${startClock} WITA`,
            sameDay: true,
        };
    }

    const endShortDate = endDate.toLocaleDateString('id-ID', {
        timeZone: WITA_TIMEZONE,
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
    const startShortMonth = startDate.toLocaleDateString('id-ID', {
        timeZone: WITA_TIMEZONE,
        day: 'numeric',
        month: 'short',
    });

    return {
        dayName,
        dayShort,
        dayNumber,
        monthShort,
        year,
        fullDate: `${startShortMonth} – ${endShortDate}`,
        shortDate: `${startShortMonth} – ${endShortDate}`,
        timeRange: `${startClock} – ${endClock} WITA`,
        sameDay: false,
    };
}

export function formatRupiah(angka) {
    return new Intl.NumberFormat("id-ID").format(Number(angka) || 0);
}

const TRUSTED_GOOGLE_MAPS_ORIGINS = [
    "https://google.com",
    "https://www.google.com",
    "https://maps.google.com",
    "https://google.co.id",
    "https://www.google.co.id",
    "https://maps.google.co.id",
    "https://maps.app.goo.gl",
    "https://goo.gl",
];

function parseTrustedGoogleMapsUrl(rawUrl) {
    if (!rawUrl || typeof rawUrl !== "string") return null;
    try {
        const candidateUrl = new URL(rawUrl.trim());
        if ("Origin" in globalThis) {
            const candidateOrigin = globalThis.Origin.from(candidateUrl);
            const matched = TRUSTED_GOOGLE_MAPS_ORIGINS.some((trusted) =>
                candidateOrigin.isSameOrigin(globalThis.Origin.from(trusted))
            );
            return matched ? candidateUrl : null;
        }
        if (candidateUrl.origin === "null") return null;
        const matched = TRUSTED_GOOGLE_MAPS_ORIGINS.some((trusted) => {
            const trustedUrl = new URL(trusted);
            return candidateUrl.origin === trustedUrl.origin;
        });
        return matched ? candidateUrl : null;
    } catch {
        return null;
    }
}

export function resolveEventMap(event) {
    if (!event) {
        return {
            embedUrl: null,
            externalMapUrl: null,
            addressNote: null,
            hasCoordinates: false,
            coordinatesLabel: null,
        };
    }

    const hasCoordinates =
        event.latitude !== null &&
        event.latitude !== undefined &&
        event.latitude !== "" &&
        event.longitude !== null &&
        event.longitude !== undefined &&
        event.longitude !== "" &&
        Number.isFinite(Number(event.latitude)) &&
        Number.isFinite(Number(event.longitude));

    const coordQuery = hasCoordinates
        ? `${Number(event.latitude)},${Number(event.longitude)}`
        : "";

    const configuredUrl = parseTrustedGoogleMapsUrl(event.route_map_url);

    const rawAddress = typeof event.address === "string" ? event.address.trim() : "";
    const iframeSrcMatch =
        rawAddress.match(/src=["']([^"']+)["']/) ||
        rawAddress.match(/src=([^\s>"']+)/);
    const urlInAddressMatch = rawAddress.match(/(https?:\/\/[^\s"<>]+)/);
    const addressCandidateUrl = parseTrustedGoogleMapsUrl(
        iframeSrcMatch?.[1] || urlInAddressMatch?.[1] || rawAddress
    );

    const addressLooksLikeMarkupOrUrl = Boolean(
        rawAddress &&
            (rawAddress.startsWith("http://") ||
                rawAddress.startsWith("https://") ||
                rawAddress.includes("<iframe") ||
                Boolean(addressCandidateUrl))
    );
    const addressNote =
        rawAddress && !addressLooksLikeMarkupOrUrl ? rawAddress : null;

    const isConfiguredEmbed = Boolean(
        configuredUrl &&
            (configuredUrl.pathname.startsWith("/maps/embed") ||
                configuredUrl.searchParams.get("output") === "embed")
    );
    const isAddressEmbed = Boolean(
        addressCandidateUrl &&
            (addressCandidateUrl.pathname.startsWith("/maps/embed") ||
                addressCandidateUrl.searchParams.get("output") === "embed")
    );

    let embedUrl = null;
    if (isConfiguredEmbed) {
        embedUrl = configuredUrl.href;
    } else if (hasCoordinates) {
        embedUrl = `https://www.google.com/maps?q=${encodeURIComponent(coordQuery)}&output=embed`;
    } else if (configuredUrl) {
        const qParam = configuredUrl.searchParams.get("q");
        const fallbackQuery = qParam || event.location || "";
        embedUrl = fallbackQuery
            ? `https://www.google.com/maps?q=${encodeURIComponent(fallbackQuery)}&output=embed`
            : null;
    } else if (isAddressEmbed) {
        embedUrl = addressCandidateUrl.href;
    }

    const externalMapUrl =
        (configuredUrl && !configuredUrl.pathname.startsWith("/maps/embed")
            ? configuredUrl.href
            : null) ||
        (hasCoordinates
            ? `https://www.google.com/maps?q=${encodeURIComponent(coordQuery)}`
            : null) ||
        (addressCandidateUrl && !isAddressEmbed
            ? addressCandidateUrl.href
            : null);

    return {
        embedUrl,
        externalMapUrl,
        addressNote,
        hasCoordinates,
        coordinatesLabel: hasCoordinates
            ? `${Number(event.latitude)}, ${Number(event.longitude)}`
            : null,
    };
}
