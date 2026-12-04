import { Link, router, useForm } from '@inertiajs/react';
import type { ChangeEvent } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import Shell from '@/layouts/cms-layout';
import MediaPicker from '@/components/cms-media-picker';
import { editorialLanguage } from '@/lib/editorial-language';

type Field = { label: string; type: string; value: string; options?: string[] };
type Definition = {
    key: string;
    name: string;
    fields: Record<string, Field>;
    repeatable?: boolean;
};
type Block = {
    id: string;
    type: string;
    visible: boolean;
    fields: Record<string, string>;
};
type MenuItem = { label: string; url: string; area: string };
type HeroConfig = { mode: 'latest' | 'manual'; articles: string[] };
type Draft = {
    title: string;
    description: string;
    blocks: Block[];
    menu?: MenuItem[];
    hero?: HeroConfig;
};
type DraftForm = Omit<Draft, 'menu'> & { menu: MenuItem[]; revision: string };
type Entry = {
    id: string;
    draft: Draft;
    draft_revision: string;
    published_revision: string | null;
    published_at: string | null;
    kind: string;
    route: string;
    language: string;
};
type Props = {
    area: 'header' | 'footer' | null;
    entry: Entry;
    definitions: Definition[];
    categoryOptions: Record<string, string> | null;
    heroSettings: {
        block: string;
        limit: number;
        articles: { id: string; label: string }[];
    } | null;
    canPublish: boolean;
    other: { id: string; language: string } | null;
    history: {
        id: number;
        revision: string;
        event: string;
        created_at: string;
        name: string | null;
    }[];
};

export default function EditPage(props: Props) {
    return <Edit key={props.entry.id} {...props} />;
}

function Edit({
    entry,
    definitions,
    canPublish,
    other,
    history,
    area,
    heroSettings,
    categoryOptions,
}: Props) {
    const form = useForm<DraftForm>({
        ...entry.draft,
        menu: entry.draft.menu ?? [],
        revision: entry.draft_revision,
    });
    const hero = form.data.hero ?? { mode: 'latest', articles: [] };
    const [notice, setNotice] = useState('');
    const [uploading, setUploading] = useState(false);
    const [saving, setSaving] = useState(false);
    const [publishing, setPublishing] = useState(false);
    const [failedDraft, setFailedDraft] = useState<DraftForm | null>(null);
    const inFlight = useRef(false);
    const path = '/cms/conteudos/' + entry.id;
    const areaQuery = area ? '?area=' + area : '';
    const list = area
        ? '/cms/' + area
        : entry.route === '' || entry.route === 'en'
          ? '/cms/homepage'
          : entry.route.includes('autores/')
            ? '/cms/autores'
            : (
                  {
                      article: '/cms/artigos',
                      category: '/cms/categorias',
                      issue: '/cms/newsletters',
                      page: '/cms/paginas',
                  } as Record<string, string>
              )[entry.kind] || '/cms/conteudos';
    const global = entry.kind === 'layout';
    const editorHeading =
        entry.kind === 'article'
            ? 'Editar artigo'
            : entry.kind === 'category'
              ? 'Editar categoria'
              : entry.kind === 'issue'
                ? 'Editar newsletter'
                : 'Editar conteúdo';
    const fields = new Map(
        definitions.map((definition) => [definition.key, definition]),
    );
    const available = definitions.filter(
        (definition) =>
            definition.repeatable ||
            !form.data.blocks.some((block) => block.type === definition.key),
    );
    const errors = form.errors as Record<string, string | undefined>;
    const [publishError, setPublishError] = useState('');

    const {
        data: draft,
        isDirty,
        setData,
        setDefaults,
        setError,
        clearErrors,
    } = form;
    const saveDraft = useCallback(() => {
        if (!isDirty || inFlight.current || uploading || publishing) return;
        inFlight.current = true;
        setSaving(true);
        setFailedDraft(null);
        clearErrors();
        setPublishError('');
        const sent = draft;
        router.patch(path + areaQuery, sent, {
            async: true,
            showProgress: false,
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                const next = page.props.entry as Entry;
                const data = {
                    ...next.draft,
                    menu: next.draft.menu ?? [],
                    revision: next.draft_revision,
                };
                setDefaults(data);
                setData((current) =>
                    current === sent
                        ? data
                        : { ...current, revision: next.draft_revision },
                );
                setNotice('Rascunho guardado.');
            },
            onError: (issues) => {
                setError(issues);
                setFailedDraft(sent);
                setNotice('O rascunho ainda não foi guardado.');
            },
            onNetworkError: () => {
                setFailedDraft(sent);
                setNotice(
                    'Falha de ligação. As alterações continuam neste ecrã.',
                );
                return false;
            },
            onHttpException: () => {
                setFailedDraft(sent);
                setNotice(
                    'Não foi possível guardar. As alterações continuam neste ecrã.',
                );
                return false;
            },
            onFinish: () => {
                inFlight.current = false;
                setSaving(false);
            },
        });
    }, [
        areaQuery,
        clearErrors,
        draft,
        isDirty,
        path,
        publishing,
        setData,
        setDefaults,
        setError,
        uploading,
    ]);

    useEffect(() => {
        if (
            !isDirty ||
            saving ||
            uploading ||
            publishing ||
            failedDraft === draft ||
            errors.revision
        )
            return;
        const timer = window.setTimeout(saveDraft, 1600);
        return () => window.clearTimeout(timer);
    }, [
        draft,
        errors.revision,
        failedDraft,
        isDirty,
        publishing,
        saveDraft,
        saving,
        uploading,
    ]);

    useEffect(() => {
        if (!isDirty) return;
        function warn(event: BeforeUnloadEvent) {
            event.preventDefault();
        }
        window.addEventListener('beforeunload', warn);
        const stop = router.on('before', (event) => {
            if (event.detail.visit.method === 'get') {
                return window.confirm(
                    'Há alterações por guardar. Sair desta página?',
                );
            }
        });
        return () => {
            window.removeEventListener('beforeunload', warn);
            stop();
        };
    }, [isDirty]);

    function publish() {
        if (isDirty || inFlight.current || publishing) return;
        setPublishError('');
        setPublishing(true);
        router.post(
            path + '/publicar' + areaQuery,
            { revision: form.data.revision },
            {
                preserveScroll: true,
                onFinish: () => setPublishing(false),
                onSuccess: () => setNotice('Revisão publicada.'),
                onError: (result) =>
                    setPublishError(
                        result.revision || 'Não foi possível publicar.',
                    ),
            },
        );
    }

    function updateBlock(id: string, update: (block: Block) => Block) {
        form.setData((current) => ({
            ...current,
            blocks: current.blocks.map((block) =>
                block.id === id ? update(block) : block,
            ),
        }));
    }

    function move(index: number, offset: number) {
        const blocks = [...form.data.blocks];
        const target = index + offset;
        [blocks[index], blocks[target]] = [blocks[target], blocks[index]];
        form.setData('blocks', blocks);
    }

    function changeMenuItem(index: number, key: keyof MenuItem, value: string) {
        form.setData(
            'menu',
            form.data.menu.map((item, position) =>
                position === index ? { ...item, [key]: value } : item,
            ),
        );
    }

    function add(definition: Definition) {
        const block = {
            id: globalThis.crypto?.randomUUID?.() ?? 'block-' + Date.now(),
            type: definition.key,
            visible: true,
            fields: Object.fromEntries(
                Object.entries(definition.fields).map(([key, field]) => [
                    key,
                    field.value,
                ]),
            ),
        };
        form.setData('blocks', [...form.data.blocks, block]);
    }

    async function upload(
        event: ChangeEvent<HTMLInputElement>,
        id: string,
        key: string,
    ) {
        const selected = event.target.files?.[0];
        if (!selected) return;
        const data = new FormData();
        data.set('image', selected);
        const token =
            document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
                ?.slice(11) ?? '';
        setNotice('');
        setUploading(true);
        try {
            const response = await fetch('/cms/media', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(token),
                },
                body: data,
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message);
            updateBlock(id, (block) => ({
                ...block,
                fields: { ...block.fields, [key]: result.url },
            }));
            setNotice(
                'Imagem carregada. Guarde o rascunho para a associar ao bloco.',
            );
        } catch {
            setNotice(
                'Não foi possível carregar a imagem. Use JPG, PNG, WebP ou AVIF até 8 MB.',
            );
        } finally {
            setUploading(false);
            event.target.value = '';
        }
    }

    return (
        <Shell title={entry.draft.title}>
            <Link className="cms-back" href={list}>
                ← Voltar à lista
            </Link>
            <div className="cms-heading cms-editor-heading">
                <div>
                    <h1>{editorHeading}</h1>
                    <p>{entry.draft.title}</p>
                </div>
            </div>
            <nav
                className="cms-editor-versions"
                aria-label="Versões por idioma"
            >
                <span className="cms-editor-versions-label">Versões</span>
                <span aria-current="page">
                    {editorialLanguage(entry.language)}
                </span>
                {other && (
                    <Link href={'/cms/conteudos/' + other.id + areaQuery}>
                        {editorialLanguage(other.language)}
                    </Link>
                )}
            </nav>
            <form
                onSubmit={(event) => event.preventDefault()}
                className="cms-editor-grid"
            >
                <div className="cms-editor-content">
                    <details className="cms-panel" open>
                        <summary>Informação da página</summary>
                        <div className="cms-panel-body cms-stack">
                            <label>
                                Título da página
                                <input
                                    required
                                    value={form.data.title}
                                    onChange={(e) =>
                                        form.setData('title', e.target.value)
                                    }
                                />
                                {errors.title && <small>{errors.title}</small>}
                            </label>
                            {!global && (
                                <label>
                                    Descrição para pesquisa
                                    <textarea
                                        rows={3}
                                        value={form.data.description}
                                        onChange={(e) =>
                                            form.setData(
                                                'description',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    {errors.description && (
                                        <small>{errors.description}</small>
                                    )}
                                </label>
                            )}
                        </div>
                    </details>
                    {global && area !== 'footer' && (
                        <details className="cms-panel">
                            <summary>Ligações adicionais do menu</summary>
                            <div className="cms-panel-body">
                                {form.data.menu.map((item, index) => (
                                    <div
                                        className="cms-grid cms-menu-item"
                                        key={index}
                                    >
                                        <label>
                                            Texto da ligação
                                            <input
                                                required
                                                maxLength={32}
                                                value={item.label}
                                                onChange={(event) =>
                                                    changeMenuItem(
                                                        index,
                                                        'label',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </label>
                                        <label>
                                            Endereço
                                            <input
                                                required
                                                placeholder="/newsletter"
                                                value={item.url}
                                                onChange={(event) =>
                                                    changeMenuItem(
                                                        index,
                                                        'url',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            {errors[
                                                'menu.' + index + '.url'
                                            ] && (
                                                <small>
                                                    {
                                                        errors[
                                                            'menu.' +
                                                                index +
                                                                '.url'
                                                        ]
                                                    }
                                                </small>
                                            )}
                                        </label>
                                        <label>
                                            Onde aparece
                                            <select
                                                value={item.area}
                                                onChange={(event) =>
                                                    changeMenuItem(
                                                        index,
                                                        'area',
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="both">
                                                    Computador e telemóvel
                                                </option>
                                                <option value="desktop">
                                                    Computador
                                                </option>
                                                <option value="mobile">
                                                    Telemóvel
                                                </option>
                                            </select>
                                        </label>
                                        <button
                                            className="cms-control"
                                            type="button"
                                            onClick={() =>
                                                form.setData(
                                                    'menu',
                                                    form.data.menu.filter(
                                                        (_, position) =>
                                                            position !== index,
                                                    ),
                                                )
                                            }
                                        >
                                            Remover ligação
                                        </button>
                                    </div>
                                ))}
                                {form.data.menu.length < 6 && (
                                    <button
                                        className="cms-control"
                                        type="button"
                                        onClick={() =>
                                            form.setData('menu', [
                                                ...form.data.menu,
                                                {
                                                    label: '',
                                                    url: '',
                                                    area: 'both',
                                                },
                                            ])
                                        }
                                    >
                                        Adicionar ligação
                                    </button>
                                )}
                            </div>
                        </details>
                    )}
                    <h2>Blocos</h2>
                    {form.data.blocks.map((block, index) => {
                        const definition = fields.get(block.type);
                        if (!definition) return null;
                        return (
                            <details className="cms-panel" key={block.id}>
                                <summary>
                                    {definition.name}
                                    {!block.visible && ' · Oculto'}
                                </summary>
                                <div className="cms-panel-body">
                                    {!global && (
                                        <div className="cms-actions">
                                            <button
                                                type="button"
                                                className="cms-control"
                                                disabled={index === 0}
                                                onClick={() => move(index, -1)}
                                            >
                                                Subir
                                            </button>
                                            <button
                                                type="button"
                                                className="cms-control"
                                                disabled={
                                                    index ===
                                                    form.data.blocks.length - 1
                                                }
                                                onClick={() => move(index, 1)}
                                            >
                                                Descer
                                            </button>
                                            <label className="cms-checkbox">
                                                <input
                                                    type="checkbox"
                                                    checked={block.visible}
                                                    onChange={(e) =>
                                                        updateBlock(
                                                            block.id,
                                                            (current) => ({
                                                                ...current,
                                                                visible:
                                                                    e.target
                                                                        .checked,
                                                            }),
                                                        )
                                                    }
                                                />{' '}
                                                Visível no site
                                            </label>
                                            <button
                                                type="button"
                                                className="cms-control"
                                                onClick={() =>
                                                    form.setData(
                                                        'blocks',
                                                        form.data.blocks.filter(
                                                            (item) =>
                                                                item.id !==
                                                                block.id,
                                                        ),
                                                    )
                                                }
                                                disabled={
                                                    form.data.blocks.length <= 1
                                                }
                                            >
                                                Remover bloco
                                            </button>
                                        </div>
                                    )}
                                    {heroSettings?.block === block.type && (
                                        <div className="cms-stack">
                                            <label>
                                                Selecção de artigos
                                                <select
                                                    value={hero.mode}
                                                    onChange={(event) =>
                                                        form.setData('hero', {
                                                            ...hero,
                                                            mode:
                                                                event.target
                                                                    .value ===
                                                                'manual'
                                                                    ? 'manual'
                                                                    : 'latest',
                                                        })
                                                    }
                                                >
                                                    <option value="latest">
                                                        Mais recentes
                                                    </option>
                                                    <option value="manual">
                                                        Escolher artigos
                                                    </option>
                                                </select>
                                            </label>
                                            <p>
                                                O slider mostra até{' '}
                                                {heroSettings.limit} artigos
                                                publicados nesta versão da
                                                homepage.
                                            </p>
                                            {hero.mode === 'manual' && (
                                                <>
                                                    <p>
                                                        A ordem abaixo define a
                                                        sequência. Se os
                                                        destaques ficarem
                                                        vazios, aparecem os
                                                        artigos mais recentes.
                                                    </p>
                                                    <div className="cms-grid">
                                                        {Array.from(
                                                            {
                                                                length: Math.min(
                                                                    hero
                                                                        .articles
                                                                        .length +
                                                                        1,
                                                                    heroSettings.limit,
                                                                ),
                                                            },
                                                            (_, index) => {
                                                                const current =
                                                                    hero
                                                                        .articles[
                                                                        index
                                                                    ] ?? '';
                                                                const unavailable =
                                                                    current !==
                                                                        '' &&
                                                                    !heroSettings.articles.some(
                                                                        (
                                                                            article,
                                                                        ) =>
                                                                            article.id ===
                                                                            current,
                                                                    );
                                                                return (
                                                                    <label
                                                                        key={
                                                                            index
                                                                        }
                                                                    >
                                                                        Destaque{' '}
                                                                        {index +
                                                                            1}
                                                                        <select
                                                                            value={
                                                                                current
                                                                            }
                                                                            onChange={(
                                                                                event,
                                                                            ) => {
                                                                                const articles =
                                                                                    [
                                                                                        ...hero.articles,
                                                                                    ];
                                                                                if (
                                                                                    event
                                                                                        .target
                                                                                        .value ===
                                                                                    ''
                                                                                ) {
                                                                                    articles.splice(
                                                                                        index,
                                                                                        1,
                                                                                    );
                                                                                } else {
                                                                                    articles[
                                                                                        index
                                                                                    ] =
                                                                                        event.target.value;
                                                                                }
                                                                                form.setData(
                                                                                    'hero',
                                                                                    {
                                                                                        ...hero,
                                                                                        articles,
                                                                                    },
                                                                                );
                                                                            }}
                                                                        >
                                                                            <option value="">
                                                                                Sem
                                                                                artigo
                                                                                seleccionado
                                                                            </option>
                                                                            {unavailable && (
                                                                                <option
                                                                                    value={
                                                                                        current
                                                                                    }
                                                                                >
                                                                                    Artigo
                                                                                    indisponível
                                                                                </option>
                                                                            )}
                                                                            {heroSettings.articles.map(
                                                                                (
                                                                                    article,
                                                                                ) => (
                                                                                    <option
                                                                                        value={
                                                                                            article.id
                                                                                        }
                                                                                        key={
                                                                                            article.id
                                                                                        }
                                                                                        disabled={
                                                                                            article.id !==
                                                                                                current &&
                                                                                            hero.articles.includes(
                                                                                                article.id,
                                                                                            )
                                                                                        }
                                                                                    >
                                                                                        {
                                                                                            article.label
                                                                                        }
                                                                                    </option>
                                                                                ),
                                                                            )}
                                                                        </select>
                                                                        {errors[
                                                                            'hero.articles.' +
                                                                                index
                                                                        ] && (
                                                                            <small className="cms-error">
                                                                                {
                                                                                    errors[
                                                                                        'hero.articles.' +
                                                                                            index
                                                                                    ]
                                                                                }
                                                                            </small>
                                                                        )}
                                                                    </label>
                                                                );
                                                            },
                                                        )}
                                                    </div>
                                                </>
                                            )}
                                        </div>
                                    )}
                                    <div className="cms-grid">
                                        {Object.entries(definition.fields).map(
                                            ([key, field]) => {
                                                const value =
                                                    block.fields[key] || '';
                                                const change = (
                                                    event: ChangeEvent<
                                                        | HTMLInputElement
                                                        | HTMLTextAreaElement
                                                        | HTMLSelectElement
                                                    >,
                                                ) => {
                                                    const next =
                                                        event.target.value;
                                                    updateBlock(
                                                        block.id,
                                                        (current) => ({
                                                            ...current,
                                                            fields: {
                                                                ...current.fields,
                                                                [key]: next,
                                                            },
                                                        }),
                                                    );
                                                };
                                                const error =
                                                    errors[
                                                        'blocks.' +
                                                            index +
                                                            '.fields.' +
                                                            key
                                                    ];
                                                return (
                                                    <div
                                                        key={key}
                                                        className={
                                                            field.type ===
                                                            'long'
                                                                ? 'cms-wide'
                                                                : undefined
                                                        }
                                                    >
                                                        <label>
                                                            {field.label}
                                                            {categoryOptions &&
                                                            block.type ===
                                                                'heading' &&
                                                            key === 'f4' ? (
                                                                <select
                                                                    value={
                                                                        value
                                                                    }
                                                                    onChange={
                                                                        change
                                                                    }
                                                                >
                                                                    <option value="">
                                                                        Sem
                                                                        categoria
                                                                    </option>
                                                                    {value !==
                                                                        '' &&
                                                                        !(
                                                                            value in
                                                                            categoryOptions
                                                                        ) && (
                                                                            <option
                                                                                value={
                                                                                    value
                                                                                }
                                                                            >
                                                                                Categoria
                                                                                indisponível
                                                                            </option>
                                                                        )}
                                                                    {Object.entries(
                                                                        categoryOptions,
                                                                    ).map(
                                                                        ([
                                                                            slug,
                                                                            label,
                                                                        ]) => (
                                                                            <option
                                                                                key={
                                                                                    slug
                                                                                }
                                                                                value={
                                                                                    slug
                                                                                }
                                                                            >
                                                                                {
                                                                                    label
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                            ) : field.options ? (
                                                                <select
                                                                    value={
                                                                        value
                                                                    }
                                                                    onChange={
                                                                        change
                                                                    }
                                                                >
                                                                    {field.options.map(
                                                                        (
                                                                            option,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    option
                                                                                }
                                                                            >
                                                                                {
                                                                                    option
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                            ) : field.type ===
                                                              'long' ? (
                                                                <textarea
                                                                    rows={5}
                                                                    value={
                                                                        value
                                                                    }
                                                                    onChange={
                                                                        change
                                                                    }
                                                                />
                                                            ) : (
                                                                <input
                                                                    value={
                                                                        value
                                                                    }
                                                                    onChange={
                                                                        change
                                                                    }
                                                                />
                                                            )}
                                                        </label>
                                                        {field.type ===
                                                            'image' && (
                                                            <>
                                                                {value && (
                                                                    <img
                                                                        className="cms-image-preview"
                                                                        src={
                                                                            value
                                                                        }
                                                                        alt=""
                                                                        loading="lazy"
                                                                    />
                                                                )}
                                                                <MediaPicker
                                                                    onSelect={(
                                                                        asset,
                                                                    ) =>
                                                                        updateBlock(
                                                                            block.id,
                                                                            (
                                                                                current,
                                                                            ) => {
                                                                                const altKey =
                                                                                    'f' +
                                                                                    (Number(
                                                                                        key.slice(
                                                                                            1,
                                                                                        ),
                                                                                    ) +
                                                                                        1);
                                                                                const hasAlt =
                                                                                    /texto alternativo|descrição da imagem|alt text/i.test(
                                                                                        definition
                                                                                            .fields[
                                                                                            altKey
                                                                                        ]
                                                                                            ?.label ??
                                                                                            '',
                                                                                    );
                                                                                return {
                                                                                    ...current,
                                                                                    fields: {
                                                                                        ...current.fields,
                                                                                        [key]: asset.url,
                                                                                        ...(hasAlt
                                                                                            ? {
                                                                                                  [altKey]:
                                                                                                      asset.alt,
                                                                                              }
                                                                                            : {}),
                                                                                    },
                                                                                };
                                                                            },
                                                                        )
                                                                    }
                                                                />
                                                                <label className="cms-upload">
                                                                    Carregar
                                                                    imagem
                                                                    <input
                                                                        type="file"
                                                                        accept="image/jpeg,image/png,image/webp,image/avif"
                                                                        onChange={(
                                                                            event,
                                                                        ) =>
                                                                            void upload(
                                                                                event,
                                                                                block.id,
                                                                                key,
                                                                            )
                                                                        }
                                                                        disabled={
                                                                            uploading
                                                                        }
                                                                    />
                                                                </label>
                                                            </>
                                                        )}
                                                        {error && (
                                                            <small className="cms-error">
                                                                {error}
                                                            </small>
                                                        )}
                                                    </div>
                                                );
                                            },
                                        )}
                                    </div>
                                </div>
                            </details>
                        );
                    })}
                    {!global && available.length > 0 && (
                        <label className="cms-add">
                            Adicionar bloco
                            <select
                                value=""
                                onChange={(e) => {
                                    const definition = fields.get(
                                        e.target.value,
                                    );
                                    if (definition) add(definition);
                                }}
                            >
                                <option value="">Escolher um bloco</option>
                                {available.map((definition) => (
                                    <option
                                        key={definition.key}
                                        value={definition.key}
                                    >
                                        {definition.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                </div>
                <aside
                    className="cms-editor-aside"
                    aria-labelledby="cms-publication-title"
                >
                    <h2 id="cms-publication-title">Publicação</h2>
                    <dl className="cms-document-status">
                        <div>
                            <dt>Estado</dt>
                            <dd>
                                {entry.published_at
                                    ? entry.draft_revision ===
                                      entry.published_revision
                                        ? 'Publicado'
                                        : 'Alterações por publicar'
                                    : 'Rascunho'}
                            </dd>
                        </div>
                    </dl>
                    {entry.published_at && !global && (
                        <a
                            className="cms-editor-link"
                            href={'/' + entry.route}
                            target="_blank"
                            rel="noreferrer"
                        >
                            Ver publicação ↗
                        </a>
                    )}
                    <div className="cms-publication-actions">
                        <a
                            className="cms-button cms-button-light"
                            href={path + '/previsualizar'}
                            target="_blank"
                            rel="noreferrer"
                        >
                            Pré-visualizar ↗
                        </a>
                        {canPublish && (
                            <button
                                className="cms-button cms-button-publish"
                                type="button"
                                onClick={publish}
                                disabled={
                                    saving ||
                                    publishing ||
                                    uploading ||
                                    isDirty ||
                                    entry.published_revision ===
                                        entry.draft_revision
                                }
                            >
                                Publicar
                            </button>
                        )}
                    </div>
                    <p className="cms-notice" role="status">
                        {saving
                            ? 'A guardar rascunho…'
                            : isDirty &&
                                failedDraft !== draft &&
                                !errors.revision
                              ? 'Alterações por guardar. Gravação automática em breve.'
                              : notice ||
                                'Gravação automática do rascunho activa.'}
                    </p>
                    {failedDraft === draft && !form.hasErrors && !saving && (
                        <button
                            className="cms-control"
                            type="button"
                            onClick={saveDraft}
                            disabled={uploading || publishing}
                        >
                            Tentar novamente
                        </button>
                    )}
                    {(publishError || errors.revision || errors.blocks) && (
                        <p className="cms-error" role="alert">
                            {publishError || errors.revision || errors.blocks}
                        </p>
                    )}
                </aside>
            </form>
            <details className="cms-panel cms-editor-history">
                <summary>Histórico de revisões</summary>
                <div className="cms-panel-body">
                    {history.length === 0 && (
                        <p>Ainda não existem revisões guardadas.</p>
                    )}
                    <ul className="cms-list">
                        {history.map((item) => (
                            <li key={item.id}>
                                <div>
                                    <strong>
                                        {{
                                            created: 'Rascunho criado',
                                            saved: 'Rascunho guardado',
                                            published: 'Publicação',
                                            archived: 'Publicação retirada',
                                            restored: 'Revisão restaurada',
                                        }[item.event] ?? item.event}
                                    </strong>
                                    <small>
                                        {item.name ?? 'Sistema'} ·{' '}
                                        {item.created_at}
                                    </small>
                                </div>
                                <button
                                    className="cms-control"
                                    type="button"
                                    disabled={
                                        form.isDirty ||
                                        item.revision === entry.draft_revision
                                    }
                                    onClick={() =>
                                        router.post(
                                            path + '/restaurar' + areaQuery,
                                            {
                                                revision: entry.draft_revision,
                                                source: item.revision,
                                            },
                                            {
                                                preserveState: false,
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                >
                                    Restaurar como rascunho
                                </button>
                            </li>
                        ))}
                    </ul>
                    {canPublish &&
                        !global &&
                        entry.route !== '' &&
                        entry.route !== 'en' &&
                        entry.published_at && (
                            <button
                                className="cms-control"
                                type="button"
                                disabled={form.isDirty}
                                onClick={() => {
                                    if (
                                        window.confirm(
                                            'Retirar esta versão do site público? Pode voltar a publicá-la mais tarde.',
                                        )
                                    ) {
                                        router.post(
                                            path + '/arquivar',
                                            { revision: entry.draft_revision },
                                            { preserveState: false },
                                        );
                                    }
                                }}
                            >
                                Retirar do site
                            </button>
                        )}
                    {errors.revision && (
                        <p role="alert" className="cms-error">
                            {errors.revision}
                        </p>
                    )}
                </div>
            </details>
        </Shell>
    );
}
