import { Title } from '@/Components/ui';
import { usePage } from '@inertiajs/react';
import NearYou from '@/Components/NearYou';
import { RenderSections } from '@/Sections';

export default function Page({ sections, preview }: any) {
  const { auth } = usePage().props as any;
  return <>
    <Title />
    {preview && <div className="fixed bottom-24 lg:bottom-6 left-1/2 -translate-x-1/2 z-toast badge badge-accent px-4 py-2 text-sm shadow-lg">Preview — hidden sections are outlined</div>}
    {sections[0]?.type?.startsWith('hero') && !auth?.creator ? <>
      <RenderSections sections={sections.slice(0, 1)} />
      <NearYou className="py-8 sm:py-10" />
      <RenderSections sections={sections.slice(1)} />
    </> : <RenderSections sections={sections} />}
    {sections.length === 0 && <div className="container-k py-32 text-center text-muted">This page has no sections yet.</div>}
  </>;
}
