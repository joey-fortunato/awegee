import { Link } from '@inertiajs/react';
import Shell from '@/layouts/cms-layout';

export default function Overview({
    counts,
}: {
    counts: Record<string, number>;
}) {
    return (
        <Shell title="Visão geral">
            <div className="cms-heading">
                <h1>Visão geral</h1>
            </div>
            <dl className="cms-grid">
                {Object.entries(counts).map(([label, value]) => (
                    <div className="cms-panel cms-panel-body" key={label}>
                        <dt>{label}</dt>
                        <dd className="cms-metric">{value}</dd>
                    </div>
                ))}
            </dl>
            <div className="cms-actions">
                <Link href="/cms/artigos" className="cms-button">
                    Gerir artigos
                </Link>
                <Link
                    href="/cms/newsletters"
                    className="cms-button cms-button-light"
                >
                    Gerir newsletters
                </Link>
                <Link href="/cms/media" className="cms-button cms-button-light">
                    Abrir biblioteca
                </Link>
            </div>
        </Shell>
    );
}
