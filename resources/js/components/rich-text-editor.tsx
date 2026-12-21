import { useEffect, useRef } from 'react';

import { Button } from '@/components/ui/button';

/** Toolbar actions mapped to execCommand calls. */
const TOOLS: { command: string; label: string; title: string }[] = [
    { command: 'bold', label: 'B', title: 'Bold' },
    { command: 'italic', label: 'I', title: 'Italic' },
    { command: 'underline', label: 'U', title: 'Underline' },
    { command: 'formatBlock:h2', label: 'H2', title: 'Heading' },
    { command: 'formatBlock:h3', label: 'H3', title: 'Subheading' },
    { command: 'insertUnorderedList', label: '• List', title: 'Bullet list' },
    { command: 'insertOrderedList', label: '1. List', title: 'Numbered list' },
    { command: 'createLink', label: 'Link', title: 'Insert link' },
];

/**
 * Lightweight contentEditable rich-text editor.
 *
 * Emits sanitized-on-save HTML; the server enforces the final allowlist.
 */
export default function RichTextEditor({
    value,
    onChange,
    id,
}: {
    value: string;
    onChange: (html: string) => void;
    id?: string;
}) {
    const ref = useRef<HTMLDivElement>(null);

    // Sync external value edits (e.g. opening a different record) without
    // clobbering the caret while the user is typing.
    useEffect(() => {
        if (ref.current && ref.current.innerHTML !== value) {
            ref.current.innerHTML = value;
        }
    }, [value]);

    /** Run a toolbar command, then push the new HTML up. */
    function exec(command: string, argument?: string) {
        ref.current?.focus();

        if (command.startsWith('formatBlock:')) {
            document.execCommand('formatBlock', false, command.split(':')[1]);
        } else if (command === 'createLink') {
            const url = window.prompt('Link URL');

            if (url) {
                document.execCommand('createLink', false, url);
            }
        } else {
            document.execCommand(command, false, argument);
        }

        onChange(ref.current?.innerHTML ?? '');
    }

    return (
        <div className="rounded-md border border-input shadow-xs">
            <div
                role="toolbar"
                aria-label="Formatting"
                className="flex flex-wrap gap-1 border-b p-1"
            >
                {TOOLS.map((tool) => (
                    <Button
                        key={tool.command}
                        type="button"
                        variant="ghost"
                        size="sm"
                        title={tool.title}
                        className="h-7 px-2 text-xs"
                        onClick={() => exec(tool.command)}
                    >
                        {tool.label}
                    </Button>
                ))}
            </div>
            <div
                id={id}
                ref={ref}
                role="textbox"
                aria-multiline="true"
                contentEditable
                suppressContentEditableWarning
                onInput={() => onChange(ref.current?.innerHTML ?? '')}
                className="min-h-40 px-3 py-2 text-sm leading-relaxed outline-none"
            />
        </div>
    );
}
