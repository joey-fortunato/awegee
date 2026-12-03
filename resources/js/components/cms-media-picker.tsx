import { useRef, useState } from 'react';
import type { FormEvent } from 'react';

export type Asset = {
    id: string;
    name: string;
    alt: string;
    credit: string;
    url: string;
};
type Results = { data: Asset[]; current_page: number; last_page: number };

export default function MediaPicker({
    onSelect,
}: {
    onSelect: (asset: Asset) => void;
}) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [query, setQuery] = useState('');
    const [result, setResult] = useState<Results>();
    const [message, setMessage] = useState('');
    const [loading, setLoading] = useState(false);

    async function load(page: number) {
        setLoading(true);
        setMessage('');
        try {
            const params = new URLSearchParams({
                q: query,
                page: String(page),
            });
            const response = await fetch('/cms/media/pesquisar?' + params, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error();
            setResult((await response.json()) as Results);
        } catch {
            setMessage('Não foi possível carregar a biblioteca.');
        } finally {
            setLoading(false);
        }
    }

    function search(event: FormEvent) {
        event.preventDefault();
        void load(1);
    }

    return (
        <>
            <button
                className="cms-control"
                type="button"
                onClick={() => {
                    dialog.current?.showModal();
                    void load(1);
                }}
            >
                Escolher da biblioteca
            </button>
            <dialog
                ref={dialog}
                className="cms-media-dialog"
                aria-label="Escolher uma imagem"
            >
                <div className="cms-heading">
                    <h2>Biblioteca de imagens</h2>
                    <button
                        className="cms-control"
                        type="button"
                        onClick={() => dialog.current?.close()}
                    >
                        Fechar
                    </button>
                </div>
                <div role="search" className="cms-actions">
                    <label>
                        Pesquisar imagens
                        <input
                            type="search"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter') search(event);
                            }}
                        />
                    </label>
                    <button
                        className="cms-control"
                        type="button"
                        onClick={() => void load(1)}
                        disabled={loading}
                    >
                        Pesquisar
                    </button>
                </div>
                <p role="status">
                    {loading
                        ? 'A carregar…'
                        : message ||
                          (result?.data.length === 0
                              ? 'Nenhuma imagem encontrada.'
                              : '')}
                </p>
                <div className="cms-media-grid">
                    {result?.data.map((asset) => (
                        <button
                            key={asset.id}
                            className="cms-control"
                            type="button"
                            onClick={() => {
                                onSelect(asset);
                                dialog.current?.close();
                            }}
                        >
                            <img
                                src={asset.url}
                                alt={asset.alt}
                                loading="lazy"
                            />
                            <span>{asset.name}</span>
                        </button>
                    ))}
                </div>
                {result && result.last_page > 1 && (
                    <nav
                        className="cms-actions"
                        aria-label="Paginação da biblioteca"
                    >
                        <button
                            type="button"
                            className="cms-control"
                            disabled={loading || result.current_page <= 1}
                            onClick={() => void load(result.current_page - 1)}
                        >
                            Anterior
                        </button>
                        <button
                            type="button"
                            className="cms-control"
                            disabled={
                                loading ||
                                result.current_page >= result.last_page
                            }
                            onClick={() => void load(result.current_page + 1)}
                        >
                            Seguinte
                        </button>
                    </nav>
                )}
            </dialog>
        </>
    );
}
