/**
 * Build a WhatsApp click-to-chat link. Opening it does not send or store
 * anything: it only pre-fills a message in the visitor's WhatsApp app.
 */
export function whatsappUrl(number: string, message: string): string {
    return `https://wa.me/${encodeURIComponent(number)}?text=${encodeURIComponent(message)}`;
}
