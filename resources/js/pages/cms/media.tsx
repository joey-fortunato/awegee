import { Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import type { Asset } from '@/components/cms-media-picker';
import Shell from '@/layouts/cms-layout';

type Props = {
    assets: {
        data: Asset[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    query: string;
};

function AssetEditor({ asset }: { asset: Asset }) {
    const form = useForm({
        name: asset.name,
        alt: asset.alt,
        credit: asset.credit,
    });

    return (
        <article className="cms-media-item">
            <img src={asset.url} alt={asset.alt} loading="lazy" />
            <form
                className="cms-stack"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch('/cms/media/' + asset.id, {
                        preserveScroll: true,
                        onSuccess: () => form.setDefaults(),
                    });
                }}
            >
                <label>
                    Nome
                    <input
                        required
                        maxLength={180}
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                </label>
                <label>
                    Texto alternativo
                    <input
                        maxLength={250}
                        value={form.data.alt}
                        onChange={(event) =>
                            form.setData('alt', event.target.value)
                        }
                    />
                </label>
                <label>
                    Crédito
                    <input
                        maxLength={180}
                        value={form.data.credit}
                        onChange={(event) =>
                            form.setData('credit', event.target.value)
                        }
                    />
                </label>
                {Object.values(form.errors).map((message) => (
                    <small key={message} className="cms-error">
                        {message}
                    </small>
                ))}
                <button
                    className="cms-control"
                    disabled={form.processing || !form.isDirty}
                >
                    Guardar metadados
                </button>
            </form>
        </article>
    );
}

export default function Media({ assets, query }: Props) {
    const [search, setSearch] = useState(query);
    const form = useForm<{
        image: File | null;
        name: string;
        alt: string;
        credit: string;
    }>({ image: null, name: '', alt: '', credit: '' });

    function upload(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const element = event.currentTarget;
        form.post('/cms/media', {
            preserveScroll: true,
            onSuccess: () => {
                element.reset();
                form.reset();
            },
        });
    }

    return (
        <Shell title="Biblioteca de imagens">
            <div className="cms-heading">
                <h1>Biblioteca de imagens</h1>
            </div>
            <details className="cms-panel">
                <summary>Carregar imagem</summary>
                <form className="cms-panel-body cms-grid" onSubmit={upload}>
                    <label>
                        Ficheiro
                        <input
                            type="file"
                            required
                            accept="image/jpeg,image/png,image/webp,image/avif"
                            onChange={(event) =>
                                form.setData(
                                    'image',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                    </label>
                    <label>
                        Nome
                        <input
                            maxLength={180}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                    </label>
                    <label>
                        Texto alternativo
                        <input
                            maxLength={250}
                            value={form.data.alt}
                            onChange={(event) =>
                                form.setData('alt', event.target.value)
                            }
                        />
                    </label>
                    <label>
                        Crédito
                        <input
                            maxLength={180}
                            value={form.data.credit}
                            onChange={(event) =>
                                form.setData('credit', event.target.value)
                            }
                        />
                    </label>
                    {Object.values(form.errors).map((message) => (
                        <small key={message} className="cms-error">
                            {message}
                        </small>
                    ))}
                    <button className="cms-button" disabled={form.processing}>
                        Carregar imagem
                    </button>
                </form>
            </details>
            <form
                className="cms-actions cms-media-search"
                onSubmit={(event) => {
                    event.preventDefault();
                    router.get(
                        '/cms/media',
                        { q: search },
                        { preserveState: true },
                    );
                }}
            >
                <label>
                    Pesquisar por nome
                    <input
                        type="search"
                        maxLength={100}
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />
                </label>
                <button className="cms-control">Pesquisar</button>
            </form>
            <div className="cms-media-grid">
                {assets.data.map((asset) => (
                    <AssetEditor key={asset.id} asset={asset} />
                ))}
            </div>
            {!assets.data.length && <p>Nenhuma imagem encontrada.</p>}
            <nav
                className="cms-actions cms-media-search"
                aria-label="Paginação"
            >
                {assets.prev_page_url && (
                    <Link href={assets.prev_page_url}>Anterior</Link>
                )}
                {assets.next_page_url && (
                    <Link href={assets.next_page_url}>Seguinte</Link>
                )}
            </nav>
        </Shell>
    );
}
