import { Form, Head, Link, usePage } from '@inertiajs/react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { type SharedData } from '@/types';
import { home } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import '../../../css/login.css';

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}

interface LoginLogo {
    path?: string | null;
    alt?: string | null;
}

interface LoginSharedData extends SharedData {
    logos?: { login?: LoginLogo | null } | null;
    seo?: { site_name?: string | null } | null;
}

export default function Login({
    status,
    canResetPassword,
}: LoginProps) {
    const { logos, name, seo } = usePage<LoginSharedData>().props;
    const loginLogo = logos?.login;
    const siteName = seo?.site_name?.trim() || name?.trim() || 'Bazarzatkaran';

    return (
        <main className="login-page">
            <Head title="Log in" />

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
                        <p className="login-eyebrow"><span /> NEWSROOM ACCESS</p>
                        <h1>Good stories start here.</h1>
                        <p>Sign in to manage the stories, editions and conversations that keep your readers informed.</p>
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

                    <p className="login-story-note">A clear view of your newsroom, wherever the day takes you.</p>
                </section>

                <section className="login-card" aria-labelledby="login-title">
                    <Link href={home()} className="login-card-brand">
                        {loginLogo?.path ? (
                            <img src={loginLogo.path} alt={loginLogo.alt || siteName} />
                        ) : (
                            <span className="login-brand-fallback">{siteName.slice(0, 1)}</span>
                        )}
                        <span>{siteName}</span>
                    </Link>

                    <div className="login-card-heading">
                        <p className="login-eyebrow"><span /> WELCOME BACK</p>
                        <h2 id="login-title">Log in to your account</h2>
                        <p>Enter your email and password to continue.</p>
                    </div>

                    <Form
                        {...store.form()}
                        resetOnSuccess={['password']}
                        className="login-form"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-5">
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">Email address</Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            name="email"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            autoComplete="email"
                                            placeholder="email@example.com"
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <div className="flex items-center justify-between gap-3">
                                            <Label htmlFor="password">Password</Label>
                                            {canResetPassword && (
                                                <TextLink
                                                    href={request()}
                                                    className="login-forgot-link"
                                                    tabIndex={5}
                                                >
                                                    Forgot password?
                                                </TextLink>
                                            )}
                                        </div>
                                        <Input
                                            id="password"
                                            type="password"
                                            name="password"
                                            required
                                            tabIndex={2}
                                            autoComplete="current-password"
                                            placeholder="Password"
                                        />
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="flex items-center gap-3">
                                        <Checkbox id="remember" name="remember" tabIndex={3} />
                                        <Label htmlFor="remember">Remember me</Label>
                                    </div>

                                    <Button
                                        type="submit"
                                        className="login-submit mt-1 h-12 w-full"
                                        tabIndex={4}
                                        disabled={processing}
                                        data-test="login-button"
                                    >
                                        {processing && <Spinner />}
                                        Log in
                                        {!processing && <span aria-hidden="true">→</span>}
                                    </Button>
                                </div>

                                {errors.email && errors.email !== ' ' && (
                                    <p className="sr-only" role="alert">{errors.email}</p>
                                )}
                            </>
                        )}
                    </Form>

                    {status && (
                        <div role="status" className="login-status">
                            {status}
                        </div>
                    )}

                    <p className="login-card-footnote">
                        <span className="login-secure-dot" aria-hidden="true" />
                        Secure access for authorized newsroom staff
                    </p>
                </section>
            </div>
        </main>
    );
}
