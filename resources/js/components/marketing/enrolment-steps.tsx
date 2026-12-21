import { cn } from '@/lib/utils';

/** Ordered labels for the three enrolment steps. */
const steps = ['Your details', 'Add children', 'Confirm'] as const;

/** Progress indicator shared by the enrolment wizard steps. */
export function EnrolmentSteps({ current }: { current: number }) {
    return (
        <ol className="flex flex-wrap items-center gap-3 text-sm">
            {steps.map((label, index) => {
                const number = index + 1;
                const state =
                    number < current
                        ? 'done'
                        : number === current
                          ? 'current'
                          : 'todo';

                return (
                    <li key={label} className="flex items-center gap-2">
                        <span
                            className={cn(
                                'flex size-7 items-center justify-center rounded-full text-xs font-semibold',
                                state === 'current' && 'bg-navy text-white',
                                state === 'done' && 'bg-gold text-navy',
                                state === 'todo' &&
                                    'border border-border text-slate-ink',
                            )}
                        >
                            {number}
                        </span>
                        <span
                            className={cn(
                                state === 'todo'
                                    ? 'text-slate-ink'
                                    : 'font-medium text-ink',
                            )}
                        >
                            {label}
                        </span>
                        {number < steps.length && (
                            <span
                                aria-hidden="true"
                                className="hidden h-px w-6 bg-border sm:block"
                            />
                        )}
                    </li>
                );
            })}
        </ol>
    );
}
