import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/**
 * Brand logo mark shown in the app shell, auth screens, and student area.
 * Renders the Living Stones logo image; sizing is controlled by `className`.
 */
export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/livingstone.jpeg"
            alt="Living Stones"
            className={cn('size-8 rounded-md object-contain', className)}
            {...props}
        />
    );
}
