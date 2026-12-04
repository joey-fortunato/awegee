import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Shell from '@/layouts/cms-layout';

type Entry = {
    id: string;
    title: string;
    route: string;
    kind: string;
    language: string;
    published: boolean;
    pending: boolean;
};
const kinds: Record<string, string> = {
    article: 'Artigos',
    category: 'Categorias',
    layout: 'Cabeçalho e rodapé',
    issue: 'Edições da newsletter',
    page: 'Páginas',
};

export default function Index({
    entries,
    title,
    section,
}: {
    entries: Entry[];
    title: string;
    section: string;
}) {
    const [query, setQuery] = useState('');
    const [kind, setKind] = useState('');
    const [language, setLanguage] = useState('');
    const createKind = (
        { articles: 'article', issues: 'issue', pages: 'page' } as Record<
            string,
            string
        >
    )[section];
    const form = useForm({
        title: '',
        slug: '',
        kind: createKind || 'article',
        language: 'pt',
    });
    const visible = entries.filter(
        (entry) =>
            (!kind || kind === entry.kind) &&
            (!language || language === entry.language) &&
            (entry.title + ' ' + entry.route)
                .toLocaleLowerCase()
                .includes(query.trim().toLocaleLowerCase()),
    );

    function create(event: FormEvent) {
        event.preventDefault();
        form.post('/cms/conteudos');
    }

    return (
        <Shell title={title}>
            <div className="cms-heading">
                <div>
                    <p className="cms-kicker">Gestão editorial</p>
                    <h1>{title}</h1>
                </div>
            </div>
            {(!section || createKind) && (
                <details className="cms-panel">
                    <summary>Criar conteúdo</summary>
                    <form className="cms-grid cms-panel-body" onSubmit={create}>
                        {!createKind && (
                            <label>
                                Tipo
                                <select
                                    value={form.data.kind}
                                    onChange={(e) =>
                                        form.setData('kind', e.target.value)
                                    }
                                >
                                    <option value="article">Artigo</option>
                                    <option value="issue">
                                        Edição da newsletter
                                    </option>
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
                </details>
            )}
            <div className="cms-grid cms-filters">
                <label>
                    Pesquisar
                    <input
                        type="search"
                        placeholder="Título ou endereço"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                    />
                </label>
                <label>
                    Tipo
                    <select
                        value={kind}
                        onChange={(event) => setKind(event.target.value)}
                    >
                        <option value="">Todos</option>
                        {Object.entries(kinds).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                </label>
                <label>
                    Idioma
                    <select
                        value={language}
                        onChange={(event) => setLanguage(event.target.value)}
                    >
                        <option value="">Todos</option>
                        <option value="pt">Português</option>
                        <option value="en">Inglês</option>
                    </select>
                </label>
            </div>
            <ul className="cms-list">
                {visible.map((entry) => (
                    <li key={entry.id}>
                        <div>
                            <small>
                                {kinds[entry.kind]} ·{' '}
                                {entry.language.toUpperCase()}
                            </small>
                            <Link
                                href={
                                    '/cms/conteudos/' +
                                    entry.id +
                                    (section === 'header' ||
                                    section === 'footer'
                                        ? '?area=' + section
                                        : '')
                                }
                            >
                                {entry.title}
                            </Link>
                            <small>
                                {entry.kind === 'layout'
                                    ? 'Aplicado às páginas deste idioma'
                                    : '/' + entry.route}
                            </small>
                        </div>
                        <span className="cms-status">
                            {entry.published
                                ? entry.pending
                                    ? 'Alterações por publicar'
                                    : 'Publicado'
                                : 'Rascunho'}
                        </span>
                    </li>
                ))}
            </ul>
            {!visible.length && <p>Nenhum conteúdo corresponde aos filtros.</p>}
        </Shell>
    );
}
