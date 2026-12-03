import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

export default function Shell({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    const { url, props } = usePage<{
        auth: { user?: { editorial_role?: string } | null };
    }>();
    const role = props.auth.user?.editorial_role;
    const links = [
        ...(role
            ? [
                  { label: 'Conteúdos', href: '/cms' },
                  { label: 'Biblioteca de imagens', href: '/cms/media' },
                  ...(role === 'admin'
                      ? [{ label: 'Subscritores', href: '/cms/contactos' }]
                      : []),
              ]
            : []),
        { label: 'Conta', href: '/settings/profile' },
    ];
    return (
        <div className="cms" lang="pt-PT">
            <Head title={title + ' · AWEGEE'} />
            <header className="cms-header">
                <div className="cms-frame cms-navigation">
                    <Link
                        href={role ? '/cms' : '/settings/profile'}
                        aria-label="AWEGEE CMS"
                    >
                        <img
                            className="cms-brand"
                            src="/awegee/media/edition/logo-drive.webp"
                            alt="AWEGEE"
                        />
                    </Link>
                    <nav aria-label="Menu do CMS">
                        {links.map(({ href, label }) => {
                            const path = url.split('?')[0];
                            const match =
                                href === '/cms'
                                    ? path === href ||
                                      path.startsWith('/cms/conteudos/')
                                    : href === '/settings/profile'
                                      ? path.startsWith('/settings/')
                                      : path === href;
                            return (
                                <Link
                                    key={href}
                                    href={href}
                                    aria-current={match ? 'page' : undefined}
                                >
                                    {label}
                                </Link>
                            );
                        })}
                        <a href="/">Ver site ↗</a>
                        <Link href="/logout" method="post" as="button">
                            Terminar sessão
                        </Link>
                    </nav>
                </div>
            </header>
            <main className="cms-frame cms-main">{children}</main>
        </div>
    );
}
