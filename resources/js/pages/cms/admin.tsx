import { Link } from '@inertiajs/react';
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
}: {
    title: string;
    columns: string[];
    items: Data;
}) {
    return (
        <Shell title={title}>
            <div className="cms-heading">
                <h1>{title}</h1>
            </div>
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
