import { Link, useForm } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { publicPaths } from '@/lib/public-paths';
import { cn } from '@/lib/utils';

const inputClassName =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none aria-invalid:border-destructive';

type InquiryFormProps = {
    action: string;
    defaultMessage?: string;
    submitLabel?: string;
};

function FieldError({ id, message }: { id: string; message?: string }) {
    if (!message) {
        return null;
    }

    return (
        <p id={id} className="text-xs text-destructive">
            {message}
        </p>
    );
}

function Field({
    id,
    label,
    optional,
    error,
    children,
}: {
    id: string;
    label: string;
    optional?: boolean;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="text-sm font-medium">
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (opsional)
                    </span>
                )}
            </label>
            {children}
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

/**
 * Stores an inquiry through the given endpoint. Validation, rate limiting and
 * spam handling happen on the server; this form only displays the results.
 */
export function InquiryForm({
    action,
    defaultMessage = '',
    submitLabel = 'Kirim pertanyaan',
}: InquiryFormProps) {
    const [sent, setSent] = useState(false);
    const form = useForm({
        name: '',
        phone: '',
        email: '',
        message: defaultMessage,
        consent: false,
        website: '',
    });
    const errors = form.errors as Partial<
        Record<keyof typeof form.data | 'form', string>
    >;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSent(false);
        form.post(action, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setSent(true);
            },
        });
    };

    const invalid = (field: keyof typeof errors) =>
        errors[field] ? true : undefined;
    const describedBy = (field: keyof typeof errors, id: string) =>
        errors[field] ? `${id}-error` : undefined;

    return (
        <form onSubmit={submit} noValidate className="space-y-4">
            {sent && (
                <p
                    role="status"
                    className="flex items-start gap-2 rounded-md bg-secondary px-3 py-2 text-sm"
                >
                    <CheckCircle2
                        className="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    Terima kasih, pertanyaan Anda sudah kami terima.
                </p>
            )}
            {errors.form && (
                <p
                    role="alert"
                    className="rounded-md bg-destructive/10 px-3 py-2 text-sm text-destructive"
                >
                    {errors.form}
                </p>
            )}

            <Field id="inquiry-name" label="Nama" error={errors.name}>
                <input
                    id="inquiry-name"
                    name="name"
                    autoComplete="name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    required
                    maxLength={100}
                    aria-invalid={invalid('name')}
                    aria-describedby={describedBy('name', 'inquiry-name')}
                    className={inputClassName}
                />
            </Field>

            <p className="text-xs text-muted-foreground">
                Isi minimal salah satu: nomor telepon atau email.
            </p>

            <div className="grid gap-4 sm:grid-cols-2">
                <Field
                    id="inquiry-phone"
                    label="Telepon / WhatsApp"
                    optional
                    error={errors.phone}
                >
                    <input
                        id="inquiry-phone"
                        name="phone"
                        type="tel"
                        inputMode="tel"
                        autoComplete="tel"
                        value={form.data.phone}
                        onChange={(event) =>
                            form.setData('phone', event.target.value)
                        }
                        maxLength={30}
                        aria-invalid={invalid('phone')}
                        aria-describedby={describedBy('phone', 'inquiry-phone')}
                        className={inputClassName}
                    />
                </Field>
                <Field
                    id="inquiry-email"
                    label="Email"
                    optional
                    error={errors.email}
                >
                    <input
                        id="inquiry-email"
                        name="email"
                        type="email"
                        autoComplete="email"
                        value={form.data.email}
                        onChange={(event) =>
                            form.setData('email', event.target.value)
                        }
                        maxLength={255}
                        aria-invalid={invalid('email')}
                        aria-describedby={describedBy('email', 'inquiry-email')}
                        className={inputClassName}
                    />
                </Field>
            </div>

            <Field id="inquiry-message" label="Pesan" error={errors.message}>
                <textarea
                    id="inquiry-message"
                    name="message"
                    rows={4}
                    value={form.data.message}
                    onChange={(event) =>
                        form.setData('message', event.target.value)
                    }
                    required
                    maxLength={2000}
                    aria-invalid={invalid('message')}
                    aria-describedby={describedBy('message', 'inquiry-message')}
                    className={cn(inputClassName, 'resize-y')}
                />
            </Field>

            {/* Honeypot for bots; hidden from people and assistive technology. */}
            <div
                aria-hidden="true"
                className="absolute -left-[9999px] h-0 w-0 overflow-hidden"
            >
                <label htmlFor="inquiry-website">Jangan isi kolom ini</label>
                <input
                    id="inquiry-website"
                    name="website"
                    tabIndex={-1}
                    autoComplete="off"
                    value={form.data.website}
                    onChange={(event) =>
                        form.setData('website', event.target.value)
                    }
                />
            </div>

            <div className="space-y-1.5">
                <label className="flex items-start gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="consent"
                        checked={form.data.consent}
                        onChange={(event) =>
                            form.setData('consent', event.target.checked)
                        }
                        aria-invalid={invalid('consent')}
                        aria-describedby={[
                            'inquiry-consent-info',
                            errors.consent ? 'inquiry-consent-error' : '',
                        ]
                            .join(' ')
                            .trim()}
                        className="mt-0.5 size-4 shrink-0 rounded border-input accent-primary focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    />
                    <span>
                        Saya setuju data di atas digunakan untuk menindaklanjuti
                        pertanyaan ini.
                    </span>
                </label>
                <p
                    id="inquiry-consent-info"
                    className="pl-6 text-xs text-muted-foreground"
                >
                    Kami menyimpan nama, kontak, dan pesan Anda hanya untuk
                    menjawab pertanyaan ini, dan menghapusnya paling lambat 12
                    bulan setelah pertanyaan selesai ditangani.{' '}
                    <Link
                        href={publicPaths.privacy}
                        className="underline underline-offset-2 hover:text-foreground"
                    >
                        Kebijakan privasi
                    </Link>
                </p>
                <div className="pl-6">
                    <FieldError
                        id="inquiry-consent-error"
                        message={errors.consent}
                    />
                </div>
            </div>

            <Button
                type="submit"
                disabled={form.processing}
                className="w-full sm:w-auto"
            >
                {form.processing ? 'Mengirim…' : submitLabel}
            </Button>
        </form>
    );
}
