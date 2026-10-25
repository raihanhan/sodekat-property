/**
 * Mortgage (KPR) simulation with one interest rate for the whole tenor,
 * using the standard annuity formula. Amounts are whole rupiah.
 */

export type MortgageInput = {
    price: number;
    downPaymentPercent: number;
    tenorYears: number;
    annualRatePercent: number;
};

export type MortgageResult = {
    downPayment: number;
    loanAmount: number;
    monthlyInstallment: number;
    totalInterest: number;
    totalPayment: number;
};

export const mortgageLimits = {
    downPaymentPercent: { min: 0, max: 90 },
    tenorYears: { min: 1, max: 30 },
    annualRatePercent: { min: 0, max: 30 },
} as const;

/** Illustrative starting values; visitors are expected to change them. */
export const mortgageDefaults = {
    downPaymentPercent: 20,
    tenorYears: 15,
    annualRatePercent: 7.5,
} as const;

export function calculateMortgage({
    price,
    downPaymentPercent,
    tenorYears,
    annualRatePercent,
}: MortgageInput): MortgageResult {
    const downPayment = Math.round((price * downPaymentPercent) / 100);
    const loanAmount = price - downPayment;
    const months = tenorYears * 12;
    const monthlyRate = annualRatePercent / 100 / 12;

    const exactInstallment =
        monthlyRate === 0
            ? loanAmount / months
            : (loanAmount * monthlyRate) / (1 - (1 + monthlyRate) ** -months);
    const totalPayment = Math.round(exactInstallment * months);

    return {
        downPayment,
        loanAmount,
        monthlyInstallment: Math.round(exactInstallment),
        totalInterest: totalPayment - loanAmount,
        totalPayment,
    };
}

/**
 * Formats whole rupiah like App\Support\Rupiah::format ("Rp 1.500.000").
 * Intl is avoided so the server render and the browser always agree.
 */
export function formatRupiah(amount: number): string {
    const digits = String(Math.round(Math.abs(amount)));
    const grouped = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${amount < 0 ? '-' : ''}Rp ${grouped}`;
}

/** Parses user input that may use a decimal comma ("7,5"); null when invalid. */
export function parseDecimal(value: string): number | null {
    const normalized = value.trim().replace(',', '.');

    if (!/^\d+(\.\d+)?$/.test(normalized)) {
        return null;
    }

    return Number(normalized);
}
