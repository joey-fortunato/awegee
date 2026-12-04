import { Link, useForm } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import Shell from '@/layouts/cms-layout';

type Data = {
    data: string[][];
    next_page_url?: string | null;
    prev_page_url?: string | null;
};

export default function Admin({
    title,
    columns,
    items,
    userRoles,
}: {
    title: string;
    columns: string[];
    items: Data;
    userRoles?: Record<string, string>;
}) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [created, setCreated] = useState('');
    const form = useForm({
        name: '',
        email: '',
        role: 'editor',
        password: '',
        password_confirmation: '',
    });

    function createUser(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const name = form.data.name;
        form.post('/cms/utilizadores', {
            onSuccess: () => {
                form.reset();
                dialog.current?.close();
                setCreated('Utilizador criado: ' + name);
            },
        });
    }

    return (
        <Shell title={title}>
            <div className="cms-heading">
                <h1>{title}</h1>
                {userRoles && (
                    <button
                        className="cms-button cms-with-icon"
                        type="button"
                        onClick={() => {
                            setCreated('');
                            dialog.current?.showModal();
                        }}
                    >
                        <Plus aria-hidden="true" />
                        Novo utilizador
                    </button>
                )}
            </div>
            {created && (
                <p className="cms-notice" role="status">
                    {created}
                </p>
            )}
            {userRoles && (
                <dialog
                    className="cms-media-dialog cms-create-dialog"
                    ref={dialog}
                    aria-labelledby="cms-new-user-title"
                    onCancel={(event) => {
                        if (form.processing) event.preventDefault();
                    }}
                    onClose={() =>
                        form.resetAndClearErrors(
                            'password',
                            'password_confirmation',
                        )
                    }
                >
                    <div className="cms-heading">
                        <h2 id="cms-new-user-title">Novo utilizador</h2>
                        <button
                            type="button"
                            className="cms-control cms-with-icon"
                            aria-label="Fechar"
                            disabled={form.processing}
                            onClick={() => dialog.current?.close()}
                        >
                            <X aria-hidden="true" />
                        </button>
                    </div>
                    <form className="cms-stack" onSubmit={createUser}>
                        <label>
                            Nome
                            <input
                                required
                                name="name"
                                maxLength={255}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            {form.errors.name && (
                                <small className="cms-error">
                                    {form.errors.name}
                                </small>
                            )}
                        </label>
                        <label>
                            Email de acesso
                            <input
                                required
                                name="email"
                                type="email"
                                autoComplete="off"
                                maxLength={255}
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                            />
                            {form.errors.email && (
                                <small className="cms-error">
                                    {form.errors.email}
                                </small>
                            )}
                        </label>
                        <label>
                            Função
                            <select
                                name="role"
                                value={form.data.role}
                                onChange={(e) =>
                                    form.setData('role', e.target.value)
                                }
                            >
                                {Object.entries(userRoles).map(
                                    ([value, label]) => (
                                        <option value={value} key={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                            {form.errors.role && (
                                <small className="cms-error">
                                    {form.errors.role}
                                </small>
                            )}
                        </label>
                        <label>
                            Palavra-passe
                            <input
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required
                                value={form.data.password}
                                onChange={(e) =>
                                    form.setData('password', e.target.value)
                                }
                            />
                            {form.errors.password && (
                                <small className="cms-error">
                                    {form.errors.password}
                                </small>
                            )}
                        </label>
                        <label>
                            Repetir palavra-passe
                            <input
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                                value={form.data.password_confirmation}
                                onChange={(e) =>
                                    form.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                            />
                        </label>
                        <button
                            className="cms-button"
                            disabled={form.processing}
                        >
                            {form.processing ? 'A criar…' : 'Criar utilizador'}
                        </button>
                    </form>
                </dialog>
            )}
            {items.data.length ? (
                <div className="cms-table-wrap">
                    <table className="cms-table">
                        <thead>
                            <tr>
                                {columns.map((column) => (
                                    <th key={column} scope="col">
                                        {column}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {items.data.map((row, i) => (
                                <tr key={i}>
                                    {row.map((value, j) => (
                                        <td key={j}>{value}</td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <p>Ainda não há registos nesta área.</p>
            )}
            {(items.prev_page_url || items.next_page_url) && (
                <nav
                    className="cms-actions cms-admin-pagination"
                    aria-label="Paginação"
                >
                    {items.prev_page_url && (
                        <Link
                            className="cms-control"
                            href={items.prev_page_url}
                        >
                            Anterior
                        </Link>
                    )}
                    {items.next_page_url && (
                        <Link
                            className="cms-control"
                            href={items.next_page_url}
                        >
                            Seguinte
                        </Link>
                    )}
                </nav>
            )}
        </Shell>
    );
}
