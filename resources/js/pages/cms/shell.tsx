import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

export default function Shell({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="cms">
            <Head title={title + ' · AWEGEE'} />
            <header className="cms-header">
                <div className="cms-frame cms-navigation">
                    <Link href="/cms" aria-label="AWEGEE CMS">
                        <img
                            className="cms-brand"
                            src="/awegee/media/edition/logo-drive.webp"
                            alt="AWEGEE"
                        />
                    </Link>
                    <nav aria-label="Menu do CMS">
                        <Link href="/cms">Conteúdos</Link>
                        <Link href="/settings/profile">Conta</Link>
                        <a href="/">Ver site ↗</a>
                    </nav>
                </div>
            </header>
            <main className="cms-frame cms-main">{children}</main>
        </div>
    );
}
