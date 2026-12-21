import { useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/**
 * Monthly newsletter sign-up. Posts to the newsletter endpoint and triggers
 * the double opt-in confirmation email. Reused in the footer and contact page.
 */
export function NewsletterForm({
    variant = 'default',
    className,
}: {
    variant?: 'default' | 'onDark';
    className?: string;
}) {
    const {
        data,
        setData,
        post,
        processing,
        errors,
        recentlySuccessful,
        reset,
    } = useForm({ email: '' });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        post('/newsletter', {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    }

    return (
        <form
            onSubmit={submit}
            className={cn('flex w-full flex-col gap-2', className)}
            noValidate
        >
            <label htmlFor="newsletter-email" className="sr-only">
                Email address
            </label>
            <Input
                id="newsletter-email"
                type="email"
                name="email"
                required
                autoComplete="email"
                value={data.email}
                onChange={(event) => setData('email', event.target.value)}
                placeholder="your@email.co.uk"
                aria-invalid={Boolean(errors.email)}
                aria-describedby={
                    errors.email ? 'newsletter-email-error' : undefined
                }
                className={cn(
                    'h-11 rounded-full px-4',
                    variant === 'onDark'
                        ? 'border-white/25 bg-white/10 text-white placeholder:text-white/60'
                        : 'bg-cloud',
                )}
            />
            {errors.email && (
                <p
                    id="newsletter-email-error"
                    className="text-xs text-destructive"
                    role="alert"
                >
                    {errors.email}
                </p>
            )}
            {recentlySuccessful && (
                <p
                    role="status"
                    className={cn(
                        'text-xs',
                        variant === 'onDark'
                            ? 'text-white/80'
                            : 'text-gold-strong',
                    )}
                >
                    Thank you — please check your inbox to confirm your
                    subscription.
                </p>
            )}
            <Button
                type="submit"
                disabled={processing}
                className="h-11 rounded-full bg-navy text-white hover:bg-navy-dark"
            >
                {processing && <Loader2 className="size-4 animate-spin" />}
                Subscribe to Updates
            </Button>
        </form>
    );
}
