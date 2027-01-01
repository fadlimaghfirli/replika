import { useEffect, useRef } from 'react';
import { ChevronDown } from 'lucide-react';
import type { ReactNode } from 'react';

type Props = {
    title: string;
    description?: string;
    children: ReactNode;
    defaultOpen?: boolean;
    id?: string;
};

export default function PublicationAccordionSection({
    title,
    description,
    children,
    defaultOpen = false,
    id,
}: Props) {
    const sectionRef = useRef<HTMLDetailsElement>(null);

    useEffect(() => {
        if (id && window.location.hash === `#${id}` && sectionRef.current) {
            sectionRef.current.open = true;
            sectionRef.current.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    }, [id]);

    return (
        <details
            ref={sectionRef}
            id={id}
            open={defaultOpen}
            className="group scroll-mt-24 border-b border-replika-surface-alt last:border-b-0"
        >
            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 py-5 focus-visible:outline-2 focus-visible:outline-replika-accent-5 [&::-webkit-details-marker]:hidden">
                <span className="min-w-0">
                    <span className="block text-base font-extrabold text-replika-accent-4">
                        {title}
                    </span>
                    {description && (
                        <span className="mt-1 block text-xs text-replika-accent">
                            {description}
                        </span>
                    )}
                </span>
                <ChevronDown
                    size={19}
                    className="shrink-0 text-replika-accent-5 transition-transform group-open:rotate-180"
                />
            </summary>
            <div className="border-t border-replika-surface-alt py-5">
                {children}
            </div>
        </details>
    );
}
