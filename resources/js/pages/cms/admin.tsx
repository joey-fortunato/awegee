import { Link, router, useForm } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import Shell from '@/layouts/cms-layout';

type UserRow = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    own: boolean;
};

type Data = {
    data: (string[] | UserRow)[];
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
    const [notice, setNotice] = useState('');
    const [deleteError, setDeleteError] = useState('');
    const [deleting, setDeleting] = useState(false);
    const [editing, setEditing] = useState<UserRow | null>(null);
    const form = useForm({
        name: '',
        email: '',
        role: 'editor',
        password: '',
        password_confirmation: '',
    });

    function openUser(user: UserRow | null) {
        setEditing(user);
        setNotice('');
        setDeleteError('');
        form.clearErrors();
        form.setData({
            name: user?.name ?? '',
            email: user?.email ?? '',
            role: user ? (user.role ?? '') : 'editor',
            password: '',
            password_confirmation: '',
        });
        dialog.current?.showModal();
    }

    function saveUser(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const name = form.data.name;
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                dialog.current?.close();
                setNotice(
                    editing
                        ? 'Utilizador actualizado: ' + name
                        : 'Utilizador criado: ' + name,
                );
            },
        };
        if (editing) {
            form.patch('/cms/utilizadores/' + editing.id, options);
        } else {
            form.post('/cms/utilizadores', options);
        }
    }

    function deleteUser(user: UserRow) {
        if (
            !window.confirm(
                'Eliminar a conta de ' +
                    user.name +
                    '? Esta acção é definitiva.',
            )
        )
            return;
        setNotice('');
        setDeleteError('');
        setDeleting(true);
        router.delete('/cms/utilizadores/' + user.id, {
            preserveScroll: true,
            onSuccess: () => setNotice('Utilizador eliminado: ' + user.name),
            onError: (errors) =>
                setDeleteError(
                    errors.user || 'Não foi possível eliminar a conta.',
                ),
            onFinish: () => setDeleting(false),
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
                        onClick={() => openUser(null)}
                    >
                        <Plus aria-hidden="true" />
                        Novo utilizador
                    </button>
                )}
            </div>
            {notice && (
                <p className="cms-notice" role="status">
                    {notice}
                </p>
            )}
            {deleteError && (
                <p className="cms-error" role="alert">
                    {deleteError}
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
                        <h2 id="cms-new-user-title">
                            {editing ? 'Editar utilizador' : 'Novo utilizador'}
                        </h2>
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
                    <form className="cms-stack" onSubmit={saveUser}>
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
                                required
                                disabled={editing?.own}
                                value={form.data.role}
                                onChange={(e) =>
                                    form.setData('role', e.target.value)
                                }
                            >
                                {form.data.role === '' && (
                                    <option value="">
                                        Sem acesso editorial
                                    </option>
                                )}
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
                            {editing
                                ? 'Nova palavra-passe (opcional)'
                                : 'Palavra-passe'}
                            <input
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required={!editing}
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
                                required={!editing || !!form.data.password}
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
                            {form.processing
                                ? 'A guardar…'
                                : editing
                                  ? 'Actualizar utilizador'
                                  : 'Criar utilizador'}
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
                                {userRoles && <th scope="col">Acções</th>}
                            </tr>
                        </thead>
                        <tbody>
                            {items.data.map((row, i) =>
                                Array.isArray(row) ? (
                                    <tr key={i}>
                                        {row.map((value, j) => (
                                            <td key={j}>{value}</td>
                                        ))}
                                    </tr>
                                ) : (
                                    <tr key={row.id}>
                                        <td>{row.name}</td>
                                        <td>{row.email}</td>
                                        <td>
                                            {userRoles?.[row.role ?? ''] ??
                                                'Sem acesso editorial'}
                                        </td>
                                        <td>
                                            <div className="cms-actions">
                                                <button
                                                    type="button"
                                                    className="cms-control"
                                                    onClick={() =>
                                                        openUser(row)
                                                    }
                                                >
                                                    Editar
                                                </button>
                                                {!row.own && (
                                                    <button
                                                        type="button"
                                                        className="cms-control"
                                                        disabled={deleting}
                                                        onClick={() =>
                                                            deleteUser(row)
                                                        }
                                                    >
                                                        Eliminar
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ),
                            )}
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
