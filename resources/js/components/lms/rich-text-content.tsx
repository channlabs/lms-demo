import { cn } from '@/lib/utils';

/**
 * Typography for HTML produced by RichTextEditor (shared so the editor looks like the rendered output).
 */
export const richTextContentClassName = cn(
    'text-sm leading-relaxed break-words',
    '[&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:font-semibold',
    '[&_h3]:mt-4 [&_h3]:mb-2 [&_h3]:text-lg [&_h3]:font-semibold',
    '[&_p]:my-2 [&_strong]:font-semibold',
    '[&_li]:my-1 [&_ol]:my-2 [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:my-2 [&_ul]:list-disc [&_ul]:pl-6',
    '[&_blockquote]:my-3 [&_blockquote]:border-l-4 [&_blockquote]:pl-4 [&_blockquote]:text-muted-foreground',
    '[&_a]:text-primary [&_a]:underline [&_a]:underline-offset-4',
    '[&_code]:rounded [&_code]:bg-muted [&_code]:px-1 [&_code]:py-0.5 [&_code]:font-mono [&_code]:text-xs',
    '[&_pre]:my-3 [&_pre]:overflow-x-auto [&_pre]:rounded-md [&_pre]:bg-muted [&_pre]:p-3 [&_pre_code]:bg-transparent [&_pre_code]:p-0',
);

type RichTextContentProps = {
    /** Must be HTML that the server has already sanitized. */
    html: string;
    className?: string;
};

export function RichTextContent({ html, className }: RichTextContentProps) {
    return (
        <div
            className={cn(richTextContentClassName, className)}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}
