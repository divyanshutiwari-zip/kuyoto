import { useState } from 'react';
import { Alert, Button, Field, I, Input, Modal, Select, Textarea } from '@/Components/ui';
import { useT } from '@/lib/i18n';

export function ReviewModal({ onClose, onSubmit }: any) {
  const t = useT();
  const [rating, setRating] = useState(5);
  const [comment, setComment] = useState('');
  return <Modal open onClose={onClose} title={t('bk.leave_review', 'Leave a review')} footer={<Button onClick={() => { onSubmit({ rating, comment }); onClose(); }}>{t('bk.submit_review', 'Post review')}</Button>}>
    <div className="flex gap-1 text-3xl mb-4">{[1, 2, 3, 4, 5].map((n) => <button key={n} type="button" onClick={() => setRating(n)} className={n <= rating ? 'text-accent' : 'text-line'} aria-label={`${n} stars`}><I n="star" /></button>)}</div>
    <Textarea rows={4} value={comment} onChange={(e: any) => setComment(e.target.value)} placeholder={t('bk.review_ph', 'What went well? What could be better?')} />
  </Modal>;
}

export function DisputeModal({ onClose, onSubmit, reasons }: any) {
  const t = useT();
  const [d, setD] = useState({ reason: reasons[0], description: '', links: '' });
  return <Modal open onClose={onClose} title={t('bk.dispute', 'Report a problem')} footer={<Button variant="danger" disabled={d.description.length < 20} onClick={() => { onSubmit({ ...d, links: d.links.split(/\s+/).filter(Boolean) }); onClose(); }}>{t('bk.open_dispute', 'Open dispute')}</Button>}>
    <Alert tone="warning" className="mb-4">{t('bk.dispute_info', 'Payment is frozen while our team reviews. Both sides can add evidence. Most cases close in 3 working days.')}</Alert>
    <div className="space-y-4">
      <Field label={t('bk.reason', 'Reason')}><Select value={d.reason} onChange={(e: any) => setD({ ...d, reason: e.target.value })} options={reasons.map((r: string) => ({ value: r, label: t('dispute.' + r, r.replace(/_/g, ' ')) }))} /></Field>
      <Field label={t('bk.what_happened', 'What happened?')} help={t('bk.min20', 'At least 20 characters')}><Textarea rows={5} value={d.description} onChange={(e: any) => setD({ ...d, description: e.target.value })} /></Field>
      <Field label={t('bk.evidence', 'Links to evidence')} optional><Input value={d.links} onChange={(e: any) => setD({ ...d, links: e.target.value })} placeholder="https://…" /></Field>
    </div>
  </Modal>;
}
