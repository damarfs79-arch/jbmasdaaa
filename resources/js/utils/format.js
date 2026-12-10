export function formatRupiah(amount) {
    const value = Number(amount) || 0;
    const isNegative = value < 0;
    const formatted = Math.abs(Math.round(value))
        .toString()
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${isNegative ? '-Rp ' : 'Rp '}${formatted}`;
}

export function formatThousands(value) {
    const digits = String(value ?? '').replace(/\D/g, '');
    if (!digits) {
        return '';
    }

    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

export function parseThousands(value) {
    const digits = String(value ?? '').replace(/\D/g, '');
    return digits ? Number(digits) : 0;
}

export function normalizeWhatsappNumber(phone) {
    let digits = String(phone ?? '').replace(/\D/g, '');
    if (!digits) {
        return '';
    }
    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    }
    return digits;
}

export function isFlashSaleActive(account) {
    if (!account?.is_flash_sale || !account?.sale_price) {
        return false;
    }
    if (!account.flash_sale_ends_at) {
        return true;
    }
    const endsAt = new Date(account.flash_sale_ends_at).getTime();
    return Number.isNaN(endsAt) ? false : endsAt > Date.now();
}

export function getEffectivePrice(account) {
    return isFlashSaleActive(account) ? account.sale_price : account.sell_price;
}

export function buildWhatsAppOrderUrl(adminWhatsapp, account) {
    const digits = normalizeWhatsappNumber(adminWhatsapp);
    if (!digits) {
        return null;
    }

    const price = getEffectivePrice(account);

    const message = `Halo MAS DAAA, saya tertarik membeli akun: kode akun ${account.code} | Harga: ${formatRupiah(price)}. Apakah masih tersedia?`;

    return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}

export function buildWhatsAppGeneralUrl(adminWhatsapp) {
    const digits = normalizeWhatsappNumber(adminWhatsapp);
    if (!digits) {
        return null;
    }

    const message = 'Halo Admin MASDAAAJEMBER, saya ingin bertanya tentang stok akun.';
    return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}

export function resolveWhatsappAdmins(whatsappAdmins, fallbackPhone = '') {
    const valid = Array.isArray(whatsappAdmins)
        ? whatsappAdmins.filter((item) => normalizeWhatsappNumber(item?.phone))
        : [];

    if (valid.length > 0) {
        return valid;
    }

    const digits = normalizeWhatsappNumber(fallbackPhone);
    return digits ? [{ name: 'Admin Resmi', phone: fallbackPhone, note: '' }] : [];
}

export const STATUS_FILTER_OPTIONS = [
    { value: 'all', label: 'Semua Status' },
    { value: 'ready', label: 'Ready' },
    { value: 'booked', label: 'Proses' },
    { value: 'sold', label: 'Sold Out' },
];

export const PRICE_RANGE_OPTIONS = [
    { value: 'all', label: 'Semua Harga' },
    { value: 'under-300', label: 'Di bawah Rp 300.000' },
    { value: '300-600', label: 'Rp 300.000 - Rp 600.000' },
    { value: '600-1000', label: 'Rp 600.000 - Rp 1.000.000' },
    { value: 'above-1000', label: 'Di atas Rp 1.000.000' },
];
