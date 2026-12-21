import { CheckCircle2 } from 'lucide-react';

import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** An active class a child may be assigned to. */
export type ClassOption = {
    id: number;
    name: string;
    min_age: number;
    max_age: number;
};

/** Full-year age from an ISO date of birth, matching the server's age rule. */
export function ageFromDob(dateOfBirth: string): number | null {
    if (!dateOfBirth) {
        return null;
    }

    const birth = new Date(dateOfBirth);

    if (Number.isNaN(birth.getTime())) {
        return null;
    }

    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const monthDiff = today.getMonth() - birth.getMonth();

    // Subtract a year until the birthday has occurred this year.
    if (
        monthDiff < 0 ||
        (monthDiff === 0 && today.getDate() < birth.getDate())
    ) {
        age -= 1;
    }

    return age;
}

/** Whether a class accepts a child of the given age. */
export function isEligible(cls: ClassOption, age: number | null): boolean {
    return age !== null && age >= cls.min_age && age <= cls.max_age;
}

/** The class matching the child's age, or null when none applies. */
export function suggestClass(
    classes: ClassOption[],
    dateOfBirth: string,
): ClassOption | null {
    const age = ageFromDob(dateOfBirth);

    return classes.find((cls) => isEligible(cls, age)) ?? null;
}

type ClassPickerProps = {
    classes: ClassOption[];
    dateOfBirth: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    /** Staff may assign a class outside the age-eligible set. */
    allowOverride?: boolean;
};

/**
 * Shows the age-recommended class and lets the user confirm or adjust it.
 * Ineligible classes stay disabled for parents, but not for staff overrides.
 */
export default function ClassPicker({
    classes,
    dateOfBirth,
    value,
    onChange,
    error,
    allowOverride = false,
}: ClassPickerProps) {
    const age = ageFromDob(dateOfBirth);
    const recommended = suggestClass(classes, dateOfBirth);

    return (
        <div className="grid gap-2">
            <Label htmlFor="class_id">Class</Label>

            {age === null ? (
                <p className="text-xs text-muted-foreground">
                    Enter a date of birth to see the recommended class.
                </p>
            ) : recommended ? (
                <div className="flex items-center gap-2 rounded-md border bg-muted/40 px-3 py-2 text-sm">
                    <CheckCircle2 className="size-4 shrink-0 text-emerald-600" />
                    <span>
                        Recommended: <strong>{recommended.name}</strong>{' '}
                        <span className="text-muted-foreground">
                            (ages {recommended.min_age}–{recommended.max_age},
                            child is {age})
                        </span>
                    </span>
                </div>
            ) : (
                <p className="text-xs text-muted-foreground">
                    No class currently matches age {age}. You can still register
                    your child.
                </p>
            )}

            <Select
                value={value || 'none'}
                onValueChange={(next) => onChange(next === 'none' ? '' : next)}
            >
                <SelectTrigger id="class_id">
                    <SelectValue placeholder="Select a class" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">No class yet</SelectItem>
                    {classes.map((cls) => {
                        const eligible = isEligible(cls, age);

                        return (
                            <SelectItem
                                key={cls.id}
                                value={String(cls.id)}
                                disabled={!eligible && !allowOverride}
                            >
                                {cls.name} (ages {cls.min_age}–{cls.max_age})
                                {!eligible ? ' — not age-eligible' : ''}
                            </SelectItem>
                        );
                    })}
                </SelectContent>
            </Select>

            {error && <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}
