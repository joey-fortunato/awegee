import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Plus, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import Shell from '@/layouts/cms-layout';
import { editorialLanguage } from '@/lib/editorial-language';

type Entry = {
    id: string;
    title: string;
    route: string;
    kind: string;
    language: string;
    published: boolean;
    pending: boolean;
    updated: string | null;
    revision: string;
};
type Filters = {
    q: string;
    language: string;
    kind: string;
    state: string;
    sort: string;
};
type Page = {
    data: Entry[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const kinds: Record<string, string> = {
    article: 'Artigo',
    category: 'Categoria',
    layout: 'Estrutura global',
    issue: 'Newsletter',
    page: 'Página',
};
const states = [
    { id: '', key: 'all', label: 'Todos' },
    { id: 'published', key: 'published', label: 'Publicados' },
    { id: 'draft', key: 'draft', label: 'Rascunhos' },
    { id: 'pending', key: 'pending', label: 'Alterações por publicar' },
];
const date = new Intl.DateTimeFormat('pt-PT', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

export default function Index({
    entries,
    title,
    section,
    filters,
    counts,
    canDeleteCategories,
}: {
    entries: Page;
    title: string;
    section: string;
    filters: Filters;
    counts: Record<string, number>;
    canDeleteCategories: boolean;
}) {
    const [path, search] = usePage().url.split('?');
    const dialog = useRef<HTMLDialogElement>(null);
    const [deleteError, setDeleteError] = useState('');
    const [deleting, setDeleting] = useState(false);
    const [query, setQuery] = useState(filters.q);
    const createKind = (
        {
            articles: 'article',
            categories: 'category',
            issues: 'issue',
            pages: 'page',
        } as Record<string, string>
    )[section];
    const createLabel =
        (
            {
                article: 'Novo artigo',
                category: 'Nova categoria',
                issue: 'Nova newsletter',
                page: 'Nova página',
            } as Record<string, string>
        )[createKind] || 'Novo conteúdo';
    const form = useForm({
        title: '',
        slug: '',
        kind: createKind || 'article',
        language: 'pt',
    });
    const showType = section === '';
    const showCreate = showType || Boolean(createKind);
    const openNew = new URLSearchParams(search).get('novo') === '1';
    useEffect(() => {
        if (openNew && showCreate && dialog.current && !dialog.current.open) {
            dialog.current.showModal();
        }
    }, [openNew, showCreate]);

    function filter(next: Partial<Filters>) {
        const values = { ...filters, ...next };
        router.get(
            path,
            Object.fromEntries(
                Object.entries(values).filter(([, value]) => value !== ''),
            ),
            { preserveScroll: true },
        );
    }

    function create(event: FormEvent) {
        event.preventDefault();
        form.post('/cms/conteudos');
    }

    function deleteCategory(entry: Entry) {
        if (
            !window.confirm(
                'Eliminar a categoria «' +
                    entry.title +
                    '»? Os artigos continuam publicados.',
            )
        )
            return;
        setDeleteError('');
        setDeleting(true);
        router.delete('/cms/categorias/' + entry.id, {
            data: { revision: entry.revision },
            preserveScroll: true,
            onError: (errors) =>
                setDeleteError(
                    errors.category ||
                        errors.revision ||
                        'Não foi possível eliminar a categoria.',
                ),
            onFinish: () => setDeleting(false),
        });
    }

    return (
        <Shell title={title}>
            <div className="cms-heading cms-index-heading">
                <h1>{title}</h1>
                {showCreate && (
                    <button
                        className="cms-button cms-with-icon"
                        type="button"
                        onClick={() => dialog.current?.showModal()}
                    >
                        <Plus aria-hidden="true" />
                        {createLabel}
                    </button>
                )}
            </div>
            {deleteError && (
                <p className="cms-error" role="alert">
                    {deleteError}
                </p>
            )}
            {showCreate && (
                <dialog
                    ref={dialog}
                    className="cms-media-dialog cms-create-dialog"
                    aria-labelledby="cms-create-title"
                >
                    <div className="cms-heading">
                        <h2 id="cms-create-title">{createLabel}</h2>
                        <button
                            className="cms-control cms-with-icon"
                            type="button"
                            aria-label="Fechar"
                            onClick={() => dialog.current?.close()}
                        >
                            <X aria-hidden="true" />
                        </button>
                    </div>
                    <form className="cms-stack" onSubmit={create}>
                        <label>
                            Título
                            <input
                                required
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                            />
                            {form.errors.title && (
                                <small>{form.errors.title}</small>
                            )}
                        </label>
                        {showType && (
                            <label>
                                Tipo
                                <select
                                    value={form.data.kind}
                                    onChange={(e) =>
                                        form.setData('kind', e.target.value)
                                    }
                                >
                                    <option value="article">Artigo</option>
                                    <option value="category">Categoria</option>
                                    <option value="issue">Newsletter</option>
                                    <option value="page">Página</option>
                                </select>
                            </label>
                        )}
                        <label>
                            Idioma
                            <select
                                value={form.data.language}
                                onChange={(e) =>
                                    form.setData('language', e.target.value)
                                }
                            >
                                <option value="pt">Português</option>
                                <option value="en">Inglês</option>
                            </select>
                        </label>
                        <label>
                            Identificador na URL
                            <input
                                required
                                pattern="[a-z0-9]+(-[a-z0-9]+)*"
                                placeholder="novo-artigo"
                                value={form.data.slug}
                                onChange={(e) =>
                                    form.setData('slug', e.target.value)
                                }
                            />
                            <small>
                                Use o mesmo identificador para ligar as versões
                                em português e inglês.
                            </small>
                            {form.errors.slug && (
                                <small>{form.errors.slug}</small>
                            )}
                        </label>
                        <button
                            className="cms-button"
                            disabled={form.processing}
                        >
                            Criar rascunho
                        </button>
                    </form>
                </dialog>
            )}
            <nav className="cms-state-filters" aria-label="Filtrar por estado">
                {states.map((state) =>
                    state.id === filters.state ||
                    counts[state.key] ||
                    state.id === '' ? (
                        <button
                            key={state.key}
                            type="button"
                            aria-pressed={filters.state === state.id}
                            onClick={() => filter({ state: state.id })}
                        >
                            {state.label}
                            <span>{counts[state.key]}</span>
                        </button>
                    ) : null,
                )}
            </nav>
            <div className="cms-list-toolbar">
                <form
                    className="cms-list-search"
                    onSubmit={(event) => {
                        event.preventDefault();
                        filter({ q: query.trim() });
                    }}
                >
                    <label className="sr-only" htmlFor="cms-search">
                        Pesquisar pelo título ou endereço
                    </label>
                    <input
                        id="cms-search"
                        type="search"
                        placeholder="Título ou endereço"
                        maxLength={160}
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                    />
                    <button className="cms-control cms-with-icon">
                        <Search aria-hidden="true" />
                        Pesquisar
                    </button>
                </form>
                <div className="cms-list-options">
                    {showType && (
                        <select
                            aria-label="Tipo de conteúdo"
                            value={filters.kind}
                            onChange={(e) => filter({ kind: e.target.value })}
                        >
                            <option value="">Todos os tipos</option>
                            {Object.entries(kinds).map(([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    )}
                    <select
                        aria-label="Idioma"
                        value={filters.language}
                        onChange={(e) => filter({ language: e.target.value })}
                    >
                        <option value="">Todos os idiomas</option>
                        <option value="pt">Português</option>
                        <option value="en">Inglês</option>
                    </select>
                    <select
                        aria-label="Ordenação"
                        value={filters.sort}
                        onChange={(e) => filter({ sort: e.target.value })}
                    >
                        <option value="updated">Alterados recentemente</option>
                        <option value="title">Título, A a Z</option>
                    </select>
                </div>
            </div>
            <div
                className="cms-table-wrap"
                role="region"
                aria-label={title}
                tabIndex={0}
            >
                <table className="cms-table cms-content-table" role="table">
                    <thead>
                        <tr>
                            <th scope="col">Título</th>
                            {showType && <th scope="col">Tipo</th>}
                            <th scope="col">Versão</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Última alteração</th>
                        </tr>
                    </thead>
                    <tbody>
                        {entries.data.map((entry) => {
                            const entryPath = '/cms/conteudos/' + entry.id;
                            const edit =
                                entryPath +
                                (section === 'header' || section === 'footer'
                                    ? '?area=' + section
                                    : '');
                            return (
                                <tr key={entry.id}>
                                    <td data-label="Título">
                                        <Link
                                            href={edit}
                                            className="cms-entry-title"
                                        >
                                            {entry.title}
                                        </Link>
                                        <div className="cms-row-actions">
                                            <Link
                                                href={edit}
                                                aria-label={
                                                    'Editar ' + entry.title
                                                }
                                            >
                                                Editar
                                            </Link>
                                            <a
                                                href={
                                                    entryPath + '/previsualizar'
                                                }
                                                target="_blank"
                                                rel="noreferrer"
                                                aria-label={
                                                    'Pré-visualizar ' +
                                                    entry.title
                                                }
                                            >
                                                Pré-visualizar ↗
                                            </a>
                                            {entry.kind === 'category' &&
                                                canDeleteCategories && (
                                                    <button
                                                        type="button"
                                                        disabled={deleting}
                                                        onClick={() =>
                                                            deleteCategory(
                                                                entry,
                                                            )
                                                        }
                                                        aria-label={
                                                            'Eliminar ' +
                                                            entry.title
                                                        }
                                                    >
                                                        Eliminar
                                                    </button>
                                                )}
                                        </div>
                                    </td>
                                    {showType && (
                                        <td data-label="Tipo">
                                            {kinds[entry.kind]}
                                        </td>
                                    )}
                                    <td data-label="Versão">
                                        {editorialLanguage(entry.language)}
                                    </td>
                                    <td data-label="Estado">
                                        <span
                                            className="cms-status"
                                            data-state={
                                                !entry.published
                                                    ? 'draft'
                                                    : entry.pending
                                                      ? 'pending'
                                                      : 'published'
                                            }
                                        >
                                            {!entry.published
                                                ? 'Rascunho'
                                                : entry.pending
                                                  ? 'Alterações por publicar'
                                                  : 'Publicado'}
                                        </span>
                                    </td>
                                    <td data-label="Última alteração">
                                        {entry.updated ? (
                                            <time dateTime={entry.updated}>
                                                {date.format(
                                                    new Date(entry.updated),
                                                )}
                                            </time>
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                        {!entries.data.length && (
                            <tr>
                                <td colSpan={showType ? 5 : 4}>
                                    Nenhum conteúdo corresponde aos filtros.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            <div className="cms-list-pagination">
                <p>
                    {entries.total}{' '}
                    {entries.total === 1 ? 'resultado' : 'resultados'}
                </p>
                {entries.last_page > 1 && (
                    <nav aria-label="Paginação" className="cms-actions">
                        {entries.prev_page_url && (
                            <Link
                                className="cms-control"
                                href={entries.prev_page_url}
                            >
                                Anterior
                            </Link>
                        )}
                        <span>
                            Página {entries.current_page} de {entries.last_page}
                        </span>
                        {entries.next_page_url && (
                            <Link
                                className="cms-control"
                                href={entries.next_page_url}
                            >
                                Seguinte
                            </Link>
                        )}
                    </nav>
                )}
            </div>
        </Shell>
    );
}
