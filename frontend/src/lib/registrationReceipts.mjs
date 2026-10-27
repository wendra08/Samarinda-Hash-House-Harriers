export function saveRegistrationReceipt(history, entry) {
    return [...history.filter(item => item.result.event_participant_id !== entry.result.event_participant_id), entry];
}

export function importLegacyReceipt(history, legacy, tokens) {
    if (!legacy?.result || history.some(item => item.result.event_participant_id === legacy.result.event_participant_id)) return history;
    return [...history, { ...legacy, token: tokens[legacy.email], type: 'guest' }];
}
