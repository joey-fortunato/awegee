import { Link, router } from '@inertiajs/react';
import Shell from '@/layouts/cms-layout';
import { editorialLanguage } from '@/lib/editorial-language';

type Contact = {
    id: string;
    email: string;
    language: string;
    consented_at: string;
    unsubscribed_at: string | null;
};
type Props = {
    contacts: {
        data: Contact[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export default function Contacts({ contacts }: Props) {
    return (
        <Shell title="Contactos da newsletter">
            <Link className="cms-back" href="/cms">
                ← Conteúdos
            </Link>
            <div className="cms-heading">
                <h1>Contactos da newsletter</h1>
            </div>
            <ul className="cms-list">
                {contacts.data.map((contact) => (
                    <li key={contact.id}>
                        <div>
                            <strong>{contact.email}</strong>
                            <small>
                                {editorialLanguage(contact.language)} ·
                                Consentimento em{' '}
                                {new Date(
                                    contact.consented_at,
                                ).toLocaleDateString('pt-PT')}
                            </small>
                        </div>
                        {contact.unsubscribed_at ? (
                            <span className="cms-status">Cancelada</span>
                        ) : (
                            <button
                                className="cms-control"
                                type="button"
                                onClick={() =>
                                    router.patch(
                                        '/cms/contactos/' +
                                            contact.id +
                                            '/cancelar',
                                    )
                                }
                            >
                                Cancelar subscrição
                            </button>
                        )}
                    </li>
                ))}
            </ul>
            {!contacts.data.length && <p>Ainda não há subscrições.</p>}
            <nav className="cms-actions" aria-label="Paginação">
                {contacts.prev_page_url && (
                    <Link href={contacts.prev_page_url}>Anterior</Link>
                )}
                {contacts.next_page_url && (
                    <Link href={contacts.next_page_url}>Seguinte</Link>
                )}
            </nav>
        </Shell>
    );
}
