export function parseLocalWITA(dateString) {
    if (!dateString) return null;
    const localString = String(dateString).replace('Z', '');
    const date = new Date(localString);
    return Number.isNaN(date.getTime()) ? null : date;
}

export function dateConverted(date) {
    const parsed = parseLocalWITA(date);
    if (!parsed) return "-";
    const formattedDate = parsed.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
    return formattedDate;
}

// Fungsi baru: tanggal bahasa Indonesia + jam WITA
export function dateConvertedWITA(dateString) {
    // Buang 'Z' di akhir agar tidak dianggap UTC
    const date = parseLocalWITA(dateString);
    if (!date) return "-";

    const formattedDate = date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${formattedDate}, ${hours}:${minutes} WITA`;
    // Output: "24 Mei 2026, 14:30 WITA" ✅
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

    const pad = (n) => String(n).padStart(2, '0');
    const startClock = `${pad(startDate.getHours())}:${pad(startDate.getMinutes())}`;
    const endClock = endDate ? `${pad(endDate.getHours())}:${pad(endDate.getMinutes())}` : null;

    const dayName = startDate.toLocaleDateString('id-ID', { weekday: 'long' });
    const dayShort = startDate.toLocaleDateString('id-ID', { weekday: 'short' }).toUpperCase();
    const dayNumber = pad(startDate.getDate());
    const monthShort = startDate.toLocaleDateString('id-ID', { month: 'short' }).toUpperCase();
    const year = String(startDate.getFullYear());
    const shortDate = startDate.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const sameDay = !endDate || (
        startDate.getFullYear() === endDate.getFullYear() &&
        startDate.getMonth() === endDate.getMonth() &&
        startDate.getDate() === endDate.getDate()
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
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
    const startShortMonth = startDate.toLocaleDateString('id-ID', {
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
