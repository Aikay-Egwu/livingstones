import { Form } from '@inertiajs/react';
import { useRef, useState } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

export default function DeleteUser() {
    const passwordInput = useRef<HTMLInputElement>(null);
    // Gate the destructive action behind an explicit data-retention acknowledgement.
    const [retentionConfirmed, setRetentionConfirmed] = useState(false);

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Delete account"
                description="Delete your account and all of its resources"
            />
            <div className="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                <DeleteAccountWarning />

                <DeleteAccountDialog
                    passwordInput={passwordInput}
                    retentionConfirmed={retentionConfirmed}
                    onRetentionChange={setRetentionConfirmed}
                />
            </div>
        </div>
    );
}

/** Warning block shown above the destructive action. */
function DeleteAccountWarning() {
    return (
        <div className="relative space-y-0.5 text-red-600 dark:text-red-100">
            <p className="font-medium">Warning</p>
            <p className="text-sm">
                Please proceed with caution, this cannot be undone.
            </p>
        </div>
    );
}

type DeleteAccountDialogProps = {
    passwordInput: { current: HTMLInputElement | null };
    retentionConfirmed: boolean;
    onRetentionChange: (confirmed: boolean) => void;
};

/** Confirmation dialog that gates deletion behind a password and retention acknowledgement. */
function DeleteAccountDialog({
    passwordInput,
    retentionConfirmed,
    onRetentionChange,
}: DeleteAccountDialogProps) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    variant="destructive"
                    data-test="delete-user-button"
                >
                    Delete account
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    Are you sure you want to delete your account?
                </DialogTitle>
                <DialogDescription>
                    Once your account is deleted, all of its resources
                    and data will also be permanently deleted, except
                    records we are required to retain (such as payment
                    and audit history). Please enter your password and
                    confirm that you understand this to permanently
                    delete your account.
                </DialogDescription>

                <DeleteConfirmForm
                    passwordInput={passwordInput}
                    retentionConfirmed={retentionConfirmed}
                    onRetentionChange={onRetentionChange}
                />
            </DialogContent>
        </Dialog>
    );
}

type DeleteConfirmFormProps = {
    passwordInput: { current: HTMLInputElement | null };
    retentionConfirmed: boolean;
    onRetentionChange: (confirmed: boolean) => void;
};

/** Deletion form: password field, retention checkbox, and cancel/delete footer actions. */
function DeleteConfirmForm({
    passwordInput,
    retentionConfirmed,
    onRetentionChange,
}: DeleteConfirmFormProps) {
    return (
        <Form
            {...ProfileController.destroy.form()}
            options={{
                preserveScroll: true,
            }}
            onError={() => passwordInput.current?.focus()}
            resetOnSuccess
            className="space-y-6"
        >
            {({ resetAndClearErrors, processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label
                            htmlFor="password"
                            className="sr-only"
                        >
                            Password
                        </Label>

                        <PasswordInput
                            id="password"
                            name="password"
                            ref={passwordInput}
                            placeholder="Password"
                            autoComplete="current-password"
                        />

                        <InputError message={errors.password} />
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-start gap-2">
                            <Checkbox
                                id="confirm_data_retention"
                                name="confirm_data_retention"
                                checked={retentionConfirmed}
                                onCheckedChange={(value) =>
                                    onRetentionChange(
                                        value === true,
                                    )
                                }
                                className="mt-0.5"
                            />

                            <Label
                                htmlFor="confirm_data_retention"
                                className="text-sm font-normal"
                            >
                                I understand that some records
                                (such as payment and audit
                                history) may be retained after
                                deletion.
                            </Label>
                        </div>

                        <InputError
                            message={
                                errors.confirm_data_retention
                            }
                        />
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button
                                variant="secondary"
                                onClick={() => {
                                    resetAndClearErrors();
                                    onRetentionChange(
                                        false,
                                    );
                                }}
                            >
                                Cancel
                            </Button>
                        </DialogClose>

                        <Button
                            variant="destructive"
                            disabled={
                                processing ||
                                !retentionConfirmed
                            }
                            asChild
                        >
                            <button
                                type="submit"
                                data-test="confirm-delete-user-button"
                            >
                                Delete account
                            </button>
                        </Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
