import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    BookOpen,
    Clock3,
    FilePenLine,
    Images,
    MailPlus,
    Plus,
    UsersRound,
} from 'lucide-react';
import Shell from '@/layouts/cms-layout';
import { editorialLanguage } from '@/lib/editorial-language';

type Item = {
    id: string;
    kind: string;
    language: string;
    title: string;
    pending: boolean;
    url: string;
    date: string | null;
};
type Event = {
    id: number;
    url: string;
    title: string;
    event: string;
    actor: string | null;
    date: string;
};
type Props = {
    counts: {
        published: number;
        pending: number;
        drafts: number;
        subscribers: number | null;
    };
    queue: Item[];
    latest: Item[];
    activity: Event[];
    canSeeActivity: boolean;
};
const kinds: Record<string, string> = {
    article: 'Artigo',
    page: 'Página',
    issue: 'Newsletter',
};
const shortDate = new Intl.DateTimeFormat('pt-PT', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});
const eventDate = new Intl.DateTimeFormat('pt-PT', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
});
const shortcuts = [
    {
        title: 'Criar newsletter',
        url: '/cms/newsletters?novo=1',
        icon: MailPlus,
    },
    { title: 'Abrir multimédia', url: '/cms/media', icon: Images },
];

function ContentList({
    items,
    published,
}: {
    items: Item[];
    published: boolean;
}) {
    return (
        <ul className="cms-overview-list">
            {items.map((item) => (
                <li key={item.id}>
                    <div className="cms-overview-item">
                        <div className="cms-overview-meta">
                            {kinds[item.kind]} ·{' '}
                            {editorialLanguage(item.language)}
                            {item.date && (
                                <>
                                    {' '}
                                    ·{' '}
                                    <time dateTime={item.date}>
                                        {shortDate.format(new Date(item.date))}
                                    </time>
                                </>
                            )}
                        </div>
                        {published ? (
                            <a href={item.url}>
                                {item.title} <ArrowUpRight aria-hidden="true" />
                            </a>
                        ) : (
                            <Link href={item.url}>{item.title}</Link>
                        )}
                    </div>
                    {!published && (
                        <span
                            className="cms-status"
                            data-state={item.pending ? 'pending' : 'draft'}
                        >
                            {item.pending ? 'Por publicar' : 'Rascunho'}
                        </span>
                    )}
                </li>
            ))}
        </ul>
    );
}

export default function Overview({
    counts,
    queue,
    latest,
    activity,
    canSeeActivity,
}: Props) {
    const metrics = [
        {
            label: 'Publicados',
            detail: 'Versões no site',
            value: counts.published,
            url: '/cms/conteudos?scope=editorial&state=published',
            icon: BookOpen,
        },
        {
            label: 'Alterações por publicar',
            detail: 'Com versão pública anterior',
            value: counts.pending,
            url: '/cms/conteudos?scope=editorial&state=pending',
            icon: Clock3,
        },
        {
            label: 'Sem publicação',
            detail: 'Rascunhos e conteúdos retirados',
            value: counts.drafts,
            url: '/cms/conteudos?scope=editorial&state=draft',
            icon: FilePenLine,
        },
        ...(counts.subscribers === null
            ? []
            : [
                  {
                      label: 'Subscritores activos',
                      detail: 'Newsletter',
                      value: counts.subscribers,
                      url: '/cms/contactos',
                      icon: UsersRound,
                  },
              ]),
    ];

    return (
        <Shell title="Visão geral">
            <div className="cms-heading cms-overview-heading">
                <div>
                    <h1>Visão geral</h1>
                    <p>Acompanhe a publicação e retome o trabalho editorial.</p>
                </div>
                <Link
                    className="cms-button cms-with-icon"
                    href="/cms/artigos?novo=1"
                >
                    <Plus aria-hidden="true" />
                    Novo artigo
                </Link>
            </div>
            <section
                className="cms-overview-metrics"
                aria-label="Indicadores editoriais"
            >
                {metrics.map(({ label, detail, value, url, icon: Icon }) => (
                    <Link
                        className="cms-overview-metric"
                        href={url}
                        key={label}
                    >
                        <span className="cms-overview-metric-label">
                            <Icon aria-hidden="true" />
                            {label}
                            <ArrowUpRight aria-hidden="true" />
                        </span>
                        <strong>{value}</strong>
                        <small>{detail}</small>
                    </Link>
                ))}
            </section>
            <div className="cms-overview-grid">
                <div className="cms-overview-column">
                    <section
                        className="cms-overview-panel"
                        aria-labelledby="cms-overview-queue"
                    >
                        <div className="cms-overview-panel-heading">
                            <h2 id="cms-overview-queue">A acompanhar</h2>
                            <Link href="/cms/conteudos?scope=editorial&state=pending">
                                Ver alterações <ArrowRight aria-hidden="true" />
                            </Link>
                        </div>
                        {queue.length ? (
                            <ContentList items={queue} published={false} />
                        ) : (
                            <p className="cms-overview-empty">
                                Todos os conteúdos editoriais estão em dia. Os
                                novos rascunhos aparecem aqui.
                            </p>
                        )}
                    </section>
                    <section
                        className="cms-overview-panel"
                        aria-labelledby="cms-overview-latest"
                    >
                        <div className="cms-overview-panel-heading">
                            <h2 id="cms-overview-latest">
                                Últimas publicações
                            </h2>
                        </div>
                        {latest.length ? (
                            <ContentList items={latest} published />
                        ) : (
                            <p className="cms-overview-empty">
                                As primeiras publicações vão aparecer aqui.
                            </p>
                        )}
                    </section>
                </div>
                <div className="cms-overview-column">
                    <section
                        className="cms-overview-panel"
                        aria-labelledby="cms-overview-access"
                    >
                        <div className="cms-overview-panel-heading">
                            <h2 id="cms-overview-access">Acesso rápido</h2>
                        </div>
                        <ul className="cms-overview-shortcuts">
                            {shortcuts.map(({ url, title, icon: Icon }) => (
                                <li key={url}>
                                    <Link href={url}>
                                        <Icon aria-hidden="true" />
                                        {title}
                                        <ArrowRight aria-hidden="true" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                    <section
                        className="cms-overview-panel"
                        aria-labelledby="cms-overview-activity"
                    >
                        <div className="cms-overview-panel-heading">
                            <h2 id="cms-overview-activity">
                                {canSeeActivity
                                    ? 'Actividade recente'
                                    : 'A minha actividade'}
                            </h2>
                        </div>
                        {activity.length ? (
                            <ul className="cms-overview-list cms-overview-activity">
                                {activity.map((item) => (
                                    <li key={item.id}>
                                        <div className="cms-overview-item">
                                            <strong>{item.event}</strong>
                                            <Link href={item.url}>
                                                {item.title}
                                            </Link>
                                            <span className="cms-overview-meta">
                                                {canSeeActivity && (
                                                    <>
                                                        {item.actor ??
                                                            'Sistema'}{' '}
                                                        ·{' '}
                                                    </>
                                                )}
                                                <time dateTime={item.date}>
                                                    {eventDate.format(
                                                        new Date(item.date),
                                                    )}
                                                </time>
                                            </span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="cms-overview-empty">
                                As gravações e publicações aparecem aqui após a
                                primeira alteração.
                            </p>
                        )}
                        {canSeeActivity && (
                            <Link
                                className="cms-overview-history"
                                href="/cms/actividade"
                            >
                                Ver histórico de actividade{' '}
                                <ArrowRight aria-hidden="true" />
                            </Link>
                        )}
                    </section>
                </div>
            </div>
        </Shell>
    );
}
