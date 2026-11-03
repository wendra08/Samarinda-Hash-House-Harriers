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
