import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import {
    calculateMortgage,
    formatRupiah,
    mortgageDefaults,
    mortgageLimits,
    parseDecimal,
} from '@/lib/mortgage';

const inputClassName =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none aria-invalid:border-destructive';

function Field({
    id,
    label,
    hint,
    error,
    children,
}: {
    id: string;
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="text-sm font-medium">
                {label}
            </label>
            {children}
            {error ? (
                <p id={`${id}-error`} className="text-xs text-destructive">
                    {error}
                </p>
            ) : (
                hint && (
                    <p
                        id={`${id}-hint`}
                        className="text-xs text-muted-foreground"
                    >
                        {hint}
                    </p>
                )
            )}
        </div>
    );
}

function inRange(
    value: number | null,
    { min, max }: { min: number; max: number },
): value is number {
    return value !== null && value >= min && value <= max;
}

/**
 * Client-side KPR estimate for a sale listing. Nothing is sent or stored;
 * the defaults are illustrative and the result is not a credit offer.
 */
export function MortgageCalculator({ price }: { price: number }) {
    const id = useId();
    const [downPayment, setDownPayment] = useState(
        String(mortgageDefaults.downPaymentPercent),
    );
    const [tenor, setTenor] = useState(String(mortgageDefaults.tenorYears));
    const [rate, setRate] = useState(
        String(mortgageDefaults.annualRatePercent).replace('.', ','),
    );

    const downPaymentValue = parseDecimal(downPayment);
    const tenorValue = parseDecimal(tenor);
    const rateValue = parseDecimal(rate);

    const downPaymentValid = inRange(
        downPaymentValue,
        mortgageLimits.downPaymentPercent,
    );
    const tenorValid =
        inRange(tenorValue, mortgageLimits.tenorYears) &&
        Number.isInteger(tenorValue);
    const rateValid = inRange(rateValue, mortgageLimits.annualRatePercent);

    const result =
        downPaymentValid && tenorValid && rateValid
            ? calculateMortgage({
                  price,
                  downPaymentPercent: downPaymentValue,
                  tenorYears: tenorValue,
                  annualRatePercent: rateValue,
              })
            : null;

    const fields = {
        downPayment: `${id}-down-payment`,
        tenor: `${id}-tenor`,
        rate: `${id}-rate`,
    };

    return (
        <div className="space-y-5">
            <p className="text-sm">
                <span className="text-muted-foreground">Harga properti: </span>
                <span className="font-semibold">{formatRupiah(price)}</span>
            </p>

            <div className="grid gap-4 sm:grid-cols-3">
                <Field
                    id={fields.downPayment}
                    label="Uang muka (%)"
                    hint={
                        downPaymentValid
                            ? formatRupiah(
                                  Math.round((price * downPaymentValue) / 100),
                              )
                            : undefined
                    }
                    error={
                        downPaymentValid
                            ? undefined
                            : 'Isi uang muka antara 0 dan 90%.'
                    }
                >
                    <input
                        id={fields.downPayment}
                        name="mortgage_down_payment"
                        type="text"
                        inputMode="decimal"
                        value={downPayment}
                        onChange={(event) => setDownPayment(event.target.value)}
                        aria-invalid={!downPaymentValid}
                        aria-describedby={`${fields.downPayment}-${downPaymentValid ? 'hint' : 'error'}`}
                        className={inputClassName}
                    />
                </Field>

                <Field
                    id={fields.tenor}
                    label="Tenor (tahun)"
                    error={
                        tenorValid
                            ? undefined
                            : 'Isi tenor 1 sampai 30 tahun (bilangan bulat).'
                    }
                >
                    <input
                        id={fields.tenor}
                        name="mortgage_tenor"
                        type="text"
                        inputMode="numeric"
                        value={tenor}
                        onChange={(event) => setTenor(event.target.value)}
                        aria-invalid={!tenorValid}
                        aria-describedby={
                            tenorValid ? undefined : `${fields.tenor}-error`
                        }
                        className={inputClassName}
                    />
                </Field>

                <Field
                    id={fields.rate}
                    label="Suku bunga per tahun (%)"
                    hint="Asumsi, sesuaikan dengan penawaran bank."
                    error={
                        rateValid
                            ? undefined
                            : 'Isi suku bunga antara 0 dan 30%.'
                    }
                >
                    <input
                        id={fields.rate}
                        name="mortgage_rate"
                        type="text"
                        inputMode="decimal"
                        value={rate}
                        onChange={(event) => setRate(event.target.value)}
                        aria-invalid={!rateValid}
                        aria-describedby={`${fields.rate}-${rateValid ? 'hint' : 'error'}`}
                        className={inputClassName}
                    />
                </Field>
            </div>

            <div className="rounded-lg bg-secondary/60 p-4">
                <p className="text-sm text-muted-foreground">
                    Perkiraan angsuran per bulan
                </p>
                <p
                    aria-live="polite"
                    data-testid="mortgage-monthly"
                    className="mt-1 text-2xl font-bold text-primary"
                >
                    {result ? formatRupiah(result.monthlyInstallment) : '–'}
                </p>
                {result ? (
                    <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt className="text-muted-foreground">
                                Jumlah pinjaman
                            </dt>
                            <dd className="font-semibold">
                                {formatRupiah(result.loanAmount)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Total bunga
                            </dt>
                            <dd className="font-semibold">
                                {formatRupiah(result.totalInterest)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Total pembayaran
                            </dt>
                            <dd className="font-semibold">
                                {formatRupiah(result.totalPayment)}
                            </dd>
                        </div>
                    </dl>
                ) : (
                    <p className="mt-2 text-sm text-muted-foreground">
                        Perbaiki isian di atas untuk melihat hasil simulasi.
                    </p>
                )}
            </div>

            <p className="text-xs text-muted-foreground">
                Simulasi ini hanya perkiraan dengan satu suku bunga untuk
                seluruh tenor, dan bukan penawaran kredit. Suku bunga, biaya,
                dan persetujuan mengikuti ketentuan bank.
            </p>
        </div>
    );
}
