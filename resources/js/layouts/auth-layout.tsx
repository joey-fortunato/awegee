export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="cms cms-auth" lang="pt-PT">
            <header className="cms-header">
                <div className="cms-frame cms-navigation">
                    <a href="/">
                        <img
                            className="cms-brand"
                            src="/awegee/media/edition/logo-drive.webp"
                            alt="AWEGEE"
                        />
                    </a>
                    <a href="/">Voltar ao site ↗</a>
                </div>
            </header>
            <main className="cms-frame cms-auth-main">
                <section className="cms-auth-panel">
                    <div className="cms-auth-intro">
                        <h1>{title}</h1>
                    </div>
                    <div className="cms-auth-form">
                        {description && <p className="mb-6">{description}</p>}
                        {children}
                    </div>
                </section>
            </main>
        </div>
    );
}
