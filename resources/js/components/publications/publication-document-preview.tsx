import { Eye, EyeOff, FileText } from 'lucide-react';
import { useState } from 'react';

type Props = {
    fileName: string;
    mimeType: string;
    previewUrl: string;
};

export default function PublicationDocumentPreview({
    fileName,
    mimeType,
    previewUrl,
}: Props) {
    const [expanded, setExpanded] = useState(false);
    const isPdf = mimeType === 'application/pdf';
    const isImage = mimeType === 'image/jpeg' || mimeType === 'image/png';

    return (
        <div className="mt-3">
            <button
                type="button"
                aria-expanded={expanded}
                onClick={() => setExpanded((current) => !current)}
                className="inline-flex min-h-9 items-center gap-2 rounded-lg border border-replika-surface-alt bg-white px-3 py-2 text-xs font-bold text-replika-accent-5 transition-colors hover:bg-replika-background-alt focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5"
            >
                {expanded ? <EyeOff size={15} /> : <Eye size={15} />}
                {expanded ? 'Tutup pratinjau' : 'Lihat pratinjau'}
            </button>

            {expanded && (
                <div className="mt-3 overflow-hidden rounded-xl border border-replika-surface-alt bg-replika-background-alt">
                    {isPdf ? (
                        <iframe
                            title={`Pratinjau ${fileName}`}
                            src={previewUrl}
                            className="h-[min(72vh,760px)] w-full bg-white"
                            loading="lazy"
                            referrerPolicy="no-referrer"
                        />
                    ) : isImage ? (
                        <div className="flex max-h-[760px] items-center justify-center p-3">
                            <img
                                src={previewUrl}
                                alt={`Pratinjau ${fileName}`}
                                className="max-h-[720px] max-w-full rounded-lg object-contain"
                                loading="lazy"
                                referrerPolicy="no-referrer"
                            />
                        </div>
                    ) : (
                        <div className="flex items-center gap-3 p-5 text-sm text-slate-600">
                            <FileText size={20} />
                            Pratinjau tidak tersedia untuk format dokumen ini.
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
