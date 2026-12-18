import { ImageOff } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';

/**
 * An image from the media library. With no address, or one that fails to load, it shows a grey "No image" tile
 * instead of a broken-image icon (an <img src=""> also makes the browser fetch the page itself again).
 */
export function MediaImage({ src, alt, className }: { src?: string | null; alt: string; className?: string }) {
    const [failed, setFailed] = useState(false);

    if (!src || failed) {
        return (
            <div role="img" aria-label={alt ? `${alt} (image unavailable)` : 'Image unavailable'} className={cn('flex flex-col items-center justify-center gap-1 bg-muted text-xs text-muted-foreground', className)}>
                <ImageOff className="h-5 w-5" aria-hidden="true" />
                <span>No image</span>
            </div>
        );
    }

    return <img src={src} alt={alt} loading="lazy" className={className} onError={() => setFailed(true)} />;
}
