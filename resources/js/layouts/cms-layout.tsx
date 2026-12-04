import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    AppWindow,
    ArrowUpRight,
    BookOpen,
    ChevronLeft,
    ChevronRight,
    FileText,
    Files,
    Images,
    LayoutDashboard,
    LayoutTemplate,
    LogOut,
    Mail,
    Menu,
    PanelBottom,
    Settings,
    Tags,
    UserRound,
    UsersRound,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';

type Item = { id: string; label: string; url: string };
type Group = { label: string; items: Item[] };

const icons: Record<string, LucideIcon> = {
    overview: LayoutDashboard,
    articles: BookOpen,
    categories: Tags,
    authors: UserRound,
    media: Images,
    homepage: LayoutTemplate,
    pages: Files,
    header: AppWindow,
    footer: PanelBottom,
    issues: Mail,
    subscribers: UsersRound,
    users: UserRound,
    activity: Activity,
    settings: Settings,
    website: ArrowUpRight,
    account: UserRound,
};

function activeContent(
    entry: { kind: string; route: string } | undefined,
    area?: string,
) {
    if (!entry) return '';
    if (entry.kind === 'layout') return area || 'header';
    if (entry.route === '' || entry.route === 'en') return 'homepage';
    if (entry.route.includes('autores/')) return 'authors';
    return (
        (
            {
                article: 'articles',
                category: 'categories',
                issue: 'issues',
                page: 'pages',
            } as Record<string, string>
        )[entry.kind] || ''
    );
}

export default function Shell({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    const { url, props } = usePage<{
        cmsNavigation: Group[];
        entry?: { kind: string; route: string };
        area?: string;
    }>();
    const csrfToken = usePage<{ csrfToken: string }>().props.csrfToken;
    const [menuOpen, setMenuOpen] = useState(false);
    const [compact, setCompact] = useState(
        () =>
            typeof window !== 'undefined' &&
            sessionStorage.getItem('awegee-cms-menu') === 'compact',
    );
    const path = url.split('?')[0];

    function changeCompact() {
        sessionStorage.setItem('awegee-cms-menu', compact ? 'open' : 'compact');
        setCompact(!compact);
    }

    function navLink(item: Item) {
        const Icon = icons[item.id] ?? FileText;
        const active =
            path === item.url ||
            (item.id === 'account' && path.startsWith('/settings/')) ||
            (path.startsWith('/cms/conteudos/') &&
                activeContent(props.entry, props.area) === item.id);

        return (
            <Link
                key={item.id}
                href={item.url}
                aria-current={active ? 'page' : undefined}
                title={compact ? item.label : undefined}
                onClick={() => setMenuOpen(false)}
            >
                <Icon aria-hidden="true" />
                <span>{item.label}</span>
            </Link>
        );
    }

    return (
        <div className="cms cms-workspace" data-compact={compact} lang="pt-PT">
            <Head title={title + ' · AWEGEE'} />
            <aside className="cms-sidebar">
                <div className="cms-sidebar-top">
                    <Link
                        href={
                            props.cmsNavigation.length
                                ? '/cms'
                                : '/settings/profile'
                        }
                        aria-label="AWEGEE CMS"
                        className="cms-sidebar-home"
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
                    <button
                        type="button"
                        className="cms-sidebar-compact"
                        aria-label={
                            compact
                                ? 'Expandir barra lateral'
                                : 'Recolher barra lateral'
                        }
                        aria-expanded={!compact}
                        aria-controls="cms-sidebar-links"
                        onClick={changeCompact}
                    >
                        {compact ? (
                            <ChevronRight aria-hidden="true" />
                        ) : (
                            <ChevronLeft aria-hidden="true" />
                        )}
                    </button>
                </div>
                <nav
                    className="cms-sidebar-nav"
                    id="cms-sidebar-links"
                    data-open={menuOpen}
                    aria-label="Menu do CMS"
                >
                    <div className="cms-sidebar-sections">
                        {props.cmsNavigation.map((group) => (
                            <div
                                key={group.label}
                                className="cms-sidebar-group"
                            >
                                {group.label && (
                                    <p className="cms-sidebar-label">
                                        {group.label}
                                    </p>
                                )}
                                {group.items.map(navLink)}
                            </div>
                        ))}
                    </div>
                    <div className="cms-sidebar-group cms-sidebar-footer">
                        <a href="/" title={compact ? 'Ver website' : undefined}>
                            <ArrowUpRight aria-hidden="true" />
                            <span>Ver website</span>
                        </a>
                        {navLink({
                            id: 'account',
                            label: 'Minha conta',
                            url: '/settings/profile',
                        })}
                        <form action="/logout" method="post">
                            <input
                                type="hidden"
                                name="_token"
                                value={csrfToken}
                            />
                            <button
                                type="submit"
                                title={compact ? 'Terminar sessão' : undefined}
                            >
                                <LogOut aria-hidden="true" />
                                <span>Terminar sessão</span>
                            </button>
                        </form>
                    </div>
                </nav>
            </aside>
            <main className="cms-frame cms-main">{children}</main>
        </div>
    );
}
