import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    Files,
    Images,
    LogOut,
    Menu,
    UserRound,
    UsersRound,
    X,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';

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
    const [menuOpen, setMenuOpen] = useState(false);
    const links = [
        ...(role
            ? [
                  { label: 'Conteúdos', href: '/cms', icon: Files },
                  {
                      label: 'Biblioteca de imagens',
                      href: '/cms/media',
                      icon: Images,
                  },
                  ...(role === 'admin'
                      ? [
                            {
                                label: 'Subscritores',
                                href: '/cms/contactos',
                                icon: UsersRound,
                            },
                        ]
                      : []),
              ]
            : []),
        { label: 'Conta', href: '/settings/profile', icon: UserRound },
    ];
    return (
        <div className="cms cms-workspace" lang="pt-PT">
            <Head title={title + ' · AWEGEE'} />
            <aside className="cms-sidebar">
                <div className="cms-sidebar-top">
                    <Link
                        href={role ? '/cms' : '/settings/profile'}
                        aria-label="AWEGEE CMS"
                    >
                        <img
                            className="cms-sidebar-brand"
                            src="/awegee/media/edition/logo-drive-inverso.webp"
                            alt="AWEGEE"
                        />
                    </Link>
                    <button
                        type="button"
                        className="cms-sidebar-toggle"
                        aria-expanded={menuOpen}
                        aria-controls="cms-sidebar-links"
                        aria-label={menuOpen ? 'Fechar menu' : 'Abrir menu'}
                        onClick={() => setMenuOpen(!menuOpen)}
                    >
                        {menuOpen ? (
                            <X aria-hidden="true" />
                        ) : (
                            <Menu aria-hidden="true" />
                        )}
                    </button>
                </div>
                <nav
                    className="cms-sidebar-nav"
                    id="cms-sidebar-links"
                    data-open={menuOpen}
                    aria-label="Menu do CMS"
                >
                    <div className="cms-sidebar-group">
                        {links.map(({ href, label, icon: Icon }) => {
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
                                    onClick={() => setMenuOpen(false)}
                                    aria-current={match ? 'page' : undefined}
                                >
                                    <Icon aria-hidden="true" />
                                    {label}
                                </Link>
                            );
                        })}
                    </div>
                    <div className="cms-sidebar-group cms-sidebar-footer">
                        <a href="/">
                            <ArrowUpRight aria-hidden="true" />
                            Ver site
                        </a>
                        <Link href="/logout" method="post" as="button">
                            <LogOut aria-hidden="true" />
                            Terminar sessão
                        </Link>
                    </div>
                </nav>
            </aside>
            <main className="cms-frame cms-main">{children}</main>
        </div>
    );
}
