import { Form, Head, Link, usePage } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type SharedData } from '@/types';
import { home, login } from '@/routes';
import { email } from '@/routes/password';
import '../../../css/login.css';

interface LoginLogo {
    path?: string | null;
    alt?: string | null;
}

interface ForgotPasswordSharedData extends SharedData {
    logos?: { login?: LoginLogo | null } | null;
    seo?: { site_name?: string | null } | null;
}

export default function ForgotPassword({ status }: { status?: string }) {
    const { logos, name, seo } = usePage<ForgotPasswordSharedData>().props;
    const loginLogo = logos?.login;
    const siteName = seo?.site_name?.trim() || name?.trim() || 'The Hill Express';

    return (
        <main className="login-page">
            <Head title="Forgot password" />

            <div className="login-ambient" aria-hidden="true">
                <span className="login-orb login-orb--one" />
                <span className="login-orb login-orb--two" />
                <span className="login-orb login-orb--three" />
                <span className="login-grid" />
            </div>

            <div className="login-layout">
                <section className="login-story" aria-label="Welcome to the newsroom">
                    <Link href={home()} className="login-story-brand">
                        {loginLogo?.path ? (
                            <img src={loginLogo.path} alt={loginLogo.alt || siteName} />
                        ) : (
                            <span className="login-brand-fallback">{siteName.slice(0, 1)}</span>
                        )}
                        <span>{siteName}</span>
                    </Link>

                    <div className="login-story-copy">
                        <p className="login-eyebrow"><span /> ACCOUNT RECOVERY</p>
                        <h1>Let’s get you back in.</h1>
                        <p>We’ll send a secure password reset link to the email address on your account.</p>
                    </div>

                    <div className="login-orbit" aria-hidden="true">
                        <div className="login-orbit__ring login-orbit__ring--outer" />
                        <div className="login-orbit__ring login-orbit__ring--middle" />
                        <div className="login-orbit__ring login-orbit__ring--inner" />
                        <span className="login-orbit__core"><span /></span>
                        <span className="login-orbit__satellite login-orbit__satellite--one" />
                        <span className="login-orbit__satellite login-orbit__satellite--two" />
                        <span className="login-orbit__satellite login-orbit__satellite--three" />
                    </div>

                    <p className="login-story-note">Your account security is always a priority.</p>
                </section>

                <section className="login-card" aria-labelledby="forgot-password-title">
                    <Link href={home()} className="login-card-brand">
                        {loginLogo?.path ? (
                            <img src={loginLogo.path} alt={loginLogo.alt || siteName} />
                        ) : (
                            <span className="login-brand-fallback">{siteName.slice(0, 1)}</span>
                        )}
                        <span>{siteName}</span>
                    </Link>

                    <div className="login-card-heading">
                        <p className="login-eyebrow"><span /> PASSWORD RESET</p>
                        <h2 id="forgot-password-title">Forgot your password?</h2>
                        <p>Enter your account email and we’ll send you a link to choose a new password.</p>
                    </div>

                    {status && (
                        <div role="status" className="login-status mb-6">
                            {status}
                        </div>
                    )}

                    <Form {...email.form()} className="login-form">
                        {({ processing, errors }) => (
                            <div className="grid gap-5">
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email address</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        autoComplete="email"
                                        placeholder="email@example.com"
                                        aria-invalid={Boolean(errors.email)}
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <Button
                                    type="submit"
                                    className="login-submit mt-1 h-12 w-full"
                                    disabled={processing}
                                    data-test="email-password-reset-link-button"
                                >
                                    {processing ? (
                                        <>
                                            <LoaderCircle className="h-4 w-4 animate-spin" />
                                            Sending link…
                                        </>
                                    ) : (
                                        <>
                                            Email password reset link
                                            <span aria-hidden="true">→</span>
                                        </>
                                    )}
                                </Button>
                            </div>
                        )}
                    </Form>

                    <p className="mt-6 text-center text-sm text-muted-foreground">
                        Remember your password?{' '}
                        <TextLink href={login()} className="login-forgot-link">
                            Return to log in
                        </TextLink>
                    </p>

                    <p className="login-card-footnote">
                        <span className="login-secure-dot" aria-hidden="true" />
                        Reset links are private and expire automatically
                    </p>
                </section>
            </div>
        </main>
    );
}
