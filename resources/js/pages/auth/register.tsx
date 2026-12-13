import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';

// Public registration is disabled in config/fortify.php.
export default function Register() {
    return (
        <AuthLayout title="Registration unavailable" description="Public registration is disabled.">
            <Head title="Registration unavailable" />
            <TextLink href={login()}>Log in</TextLink>
        </AuthLayout>
    );
}
