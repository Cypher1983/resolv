// Validation errors for uploads arrive per file (attachments.0, attachments.1, ...),
// plus one for the list itself (attachments). Combine them so none are hidden.
export function attachmentErrorMessage(errors = {}) {
    const messages = Object.keys(errors)
        .filter((key) => key === 'attachments' || key.startsWith('attachments.'))
        .map((key) => errors[key]);

    return [...new Set(messages)].join(' ');
}
