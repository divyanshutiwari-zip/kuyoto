import { useEditor, EditorContent } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import { useEffect } from 'react';
import { cx } from '@/lib/format';
import { I } from './ui';

/** WYSIWYG for CMS rich text, blog and help articles. Output is sanitised again on the server. */
export default function RichEditor({ value, onChange, placeholder = 'Start writing…', onImage, minimal }: { value: string; onChange: (html: string) => void; placeholder?: string; onImage?: () => Promise<string | null>; minimal?: boolean }) {
  const editor = useEditor({
    extensions: [StarterKit.configure({ heading: { levels: [2, 3, 4] } }), Underline, Link.configure({ openOnClick: false, HTMLAttributes: { rel: 'noopener' } }), Image, Placeholder.configure({ placeholder }), TextAlign.configure({ types: ['heading', 'paragraph'] })],
    content: value || '', immediatelyRender: false,
    onUpdate: ({ editor }) => onChange(editor.getHTML()),
    editorProps: { attributes: { class: 'prose-k max-w-none px-4 py-3 min-h-[220px]' } },
  });
  useEffect(() => { if (editor && value !== editor.getHTML()) editor.commands.setContent(value || '', false); }, [value]);
  if (!editor) return <div className="input h-[260px] skeleton" />;
  const B = ({ on, icon, run, title }: any) => <button type="button" title={title} onClick={run} className={cx('size-8 grid place-items-center rounded-xs text-sm', on ? 'bg-brand/15 text-brandink' : 'text-muted hover:bg-surface2 hover:text-ink')}><I n={icon} /></button>;
  const link = () => { const prev = editor.getAttributes('link').href; const url = window.prompt('Link URL', prev || 'https://'); if (url === null) return; url === '' ? editor.chain().focus().unsetLink().run() : editor.chain().focus().setLink({ href: url }).run(); };
  return <div className="rounded-sm border border-line bg-bg focus-within:border-brand">
    <div className="flex flex-wrap gap-0.5 border-b border-line p-1.5 sticky top-0 bg-bg z-10 rounded-t-sm">
      {!minimal && <><B title="Heading" icon="heading" on={editor.isActive('heading', { level: 2 })} run={() => editor.chain().focus().toggleHeading({ level: 2 }).run()} />
        <B title="Subheading" icon="text-height" on={editor.isActive('heading', { level: 3 })} run={() => editor.chain().focus().toggleHeading({ level: 3 }).run()} /></>}
      <B title="Bold" icon="bold" on={editor.isActive('bold')} run={() => editor.chain().focus().toggleBold().run()} />
      <B title="Italic" icon="italic" on={editor.isActive('italic')} run={() => editor.chain().focus().toggleItalic().run()} />
      <B title="Underline" icon="underline" on={editor.isActive('underline')} run={() => editor.chain().focus().toggleUnderline().run()} />
      <B title="Bullets" icon="list-ul" on={editor.isActive('bulletList')} run={() => editor.chain().focus().toggleBulletList().run()} />
      <B title="Numbered" icon="list-ol" on={editor.isActive('orderedList')} run={() => editor.chain().focus().toggleOrderedList().run()} />
      <B title="Quote" icon="quote-left" on={editor.isActive('blockquote')} run={() => editor.chain().focus().toggleBlockquote().run()} />
      <B title="Link" icon="link" on={editor.isActive('link')} run={link} />
      {!minimal && <><B title="Align left" icon="align-left" on={editor.isActive({ textAlign: 'left' })} run={() => editor.chain().focus().setTextAlign('left').run()} />
        <B title="Center" icon="align-center" on={editor.isActive({ textAlign: 'center' })} run={() => editor.chain().focus().setTextAlign('center').run()} />
        {onImage && <B title="Image" icon="image" run={async () => { const u = await onImage(); if (u) editor.chain().focus().setImage({ src: u }).run(); }} />}
        <B title="Divider" icon="minus" run={() => editor.chain().focus().setHorizontalRule().run()} /></>}
      <B title="Undo" icon="rotate-left" run={() => editor.chain().focus().undo().run()} />
    </div>
    <EditorContent editor={editor} />
  </div>;
}
