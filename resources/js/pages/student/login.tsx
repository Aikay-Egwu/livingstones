import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

/**
 * Student sign-in screen. Students use the username and password their parent
 * created for them.
 */
export default function StudentLogin() {
    const form = useForm({
        username: '',
        password: '',
        remember: false,
    });

    /** Submit the student's credentials to the child guard. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/student/login', {
            onFinish: () => form.reset('password'),
        });
    }

    return (
        <>
            <Head title="Student sign in" />

            <form onSubmit={submit} className="flex flex-col gap-6">
                <div className="grid gap-6">
                    <div className="grid gap-2">
                        <Label htmlFor="username">Username</Label>
                        <Input
                            id="username"
                            name="username"
                            value={form.data.username}
                            onChange={(e) =>
                                form.setData('username', e.target.value)
                            }
                            required
                            autoFocus
                            autoComplete="username"
                            placeholder="Your username"
                        />
                        <InputError message={form.errors.username} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password">Password</Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            value={form.data.password}
                            onChange={(e) =>
                                form.setData('password', e.target.value)
                            }
                            required
                            autoComplete="current-password"
                            placeholder="Your password"
                        />
                        <InputError message={form.errors.password} />
                    </div>

                    <div className="flex items-center space-x-3">
                        <Checkbox
                            id="remember"
                            name="remember"
                            checked={form.data.remember}
                            onCheckedChange={(checked) =>
                                form.setData('remember', checked === true)
                            }
                        />
                        <Label htmlFor="remember">Remember me</Label>
                    </div>

                    <Button
                        type="submit"
                        className="mt-4 w-full"
                        disabled={form.processing}
                        data-test="student-login-button"
                    >
                        {form.processing && <Spinner />}
                        Sign in
                    </Button>
                </div>
            </form>
        </>
    );
}

StudentLogin.layout = {
    title: 'Student sign in',
    description: 'Use the username and password your parent set up for you',
};
