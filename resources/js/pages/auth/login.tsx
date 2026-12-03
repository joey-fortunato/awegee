import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
    canRegister?: boolean;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
}: Props) {
    return (
        <div className="cms cms-auth" lang="pt-PT">
            <Head title="Entrar no CMS">
                <link
                    rel="icon"
                    type="image/svg+xml"
                    href="/awegee/media/favicon.svg"
                />
            </Head>
            <header className="cms-header">
                <div className="cms-frame cms-navigation">
                    <a href="/">
                        <img
                            className="cms-brand"
                            src="/awegee/media/edition/logo-drive.webp"
                            alt="AWEGEE"
                        />
                    </a>
                    <nav aria-label="Navegação">
                        <a href="/">
                            Voltar ao site <span aria-hidden="true">↗</span>
                        </a>
                    </nav>
                </div>
            </header>
            <main className="cms-frame cms-auth-main">
                <section
                    className="cms-auth-panel"
                    aria-labelledby="login-title"
                >
                    <div className="cms-auth-intro">
                        <p className="cms-kicker">AWEGEE</p>
                        <h1 id="login-title">Painel editorial</h1>
                    </div>
                    <div className="cms-auth-form">
                        <h2>Entrar</h2>
                        {status && (
                            <p className="cms-notice" role="status">
                                {status}
                            </p>
                        )}
                        <PasskeyVerify
                            label="Entrar com chave de acesso"
                            loadingLabel="A autenticar…"
                            separator="Ou entre com email"
                        />
                        <Form {...store.form()} resetOnSuccess={['password']}>
                            {({ processing, errors }) => (
                                <div className="cms-auth-fields">
                                    <div>
                                        <label htmlFor="email">
                                            Endereço de email
                                        </label>
                                        <input
                                            id="email"
                                            name="email"
                                            type="email"
                                            autoComplete="username"
                                            required
                                            aria-invalid={Boolean(errors.email)}
                                            aria-describedby={
                                                errors.email
                                                    ? 'login-email-error'
                                                    : undefined
                                            }
                                        />
                                        {errors.email && (
                                            <div
                                                id="login-email-error"
                                                role="alert"
                                            >
                                                <InputError
                                                    message={errors.email}
                                                />
                                            </div>
                                        )}
                                    </div>
                                    <div>
                                        <label htmlFor="password">
                                            Palavra-passe
                                        </label>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            required
                                            autoComplete="current-password"
                                            aria-invalid={Boolean(
                                                errors.password,
                                            )}
                                            aria-describedby={
                                                errors.password
                                                    ? 'login-password-error'
                                                    : undefined
                                            }
                                        />
                                        {errors.password && (
                                            <div
                                                id="login-password-error"
                                                role="alert"
                                            >
                                                <InputError
                                                    message={errors.password}
                                                />
                                            </div>
                                        )}
                                    </div>
                                    <div className="cms-auth-options">
                                        <label className="cms-checkbox">
                                            <input
                                                name="remember"
                                                type="checkbox"
                                                value="on"
                                            />{' '}
                                            Manter sessão iniciada
                                        </label>
                                        {canResetPassword && (
                                            <a href={request.url()}>
                                                Esqueci-me da palavra-passe
                                            </a>
                                        )}
                                    </div>
                                    <button
                                        className="cms-button cms-auth-submit"
                                        type="submit"
                                        disabled={processing}
                                        data-test="login-button"
                                    >
                                        {processing && <Spinner />} Entrar no
                                        CMS
                                    </button>
                                </div>
                            )}
                        </Form>
                        {canRegister && (
                            <a
                                className="cms-auth-register"
                                href={register.url()}
                            >
                                Criar conta
                            </a>
                        )}
                    </div>
                </section>
            </main>
        </div>
    );
}
