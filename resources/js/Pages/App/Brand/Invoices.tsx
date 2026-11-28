import { Alert, Button, Empty, PageHeader, Pagination, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Invoices({ items, gstin }: any) {
  const t = useT();
  return <>
    <Title>{t('nav.invoices', 'Invoices')}</Title>
    <PageHeader title={t('nav.invoices', 'GST invoices')} />
    {!gstin && <Alert tone="info" className="mb-5" action={<Button href="/app/settings/profile" size="sm" variant="soft">{t('inv.add_gst', 'Add GSTIN')}</Button>}>{t('inv.no_gst', 'Add your GSTIN to claim input tax credit on future invoices.')}</Alert>}
    {items.data.length === 0 ? <Empty icon="file-invoice" title={t('inv.none', 'No invoices yet')} text={t('inv.none_text', 'Every paid booking, plan and ad gets a GST invoice here.')} />
      : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>{t('inv.number', 'Invoice')}</th><th>{t('inv.date', 'Date')}</th><th>{t('inv.for', 'For')}</th><th className="text-right">GST</th><th className="text-right">{t('inv.total', 'Total')}</th><th /></tr></thead>
        <tbody>{items.data.map((i: any) => <tr key={i.id}><td className="font-mono text-xs">{i.number}</td><td>{i.at}</td><td className="capitalize">{i.for}</td><td className="text-right tabular-nums">{rupees(i.tax, true)}</td><td className="text-right font-semibold tabular-nums">{rupees(i.total, true)}</td>
          <td className="text-right"><Button href={`/app/invoices/${i.id}/pdf`} external size="sm" variant="soft" icon="download">PDF</Button></td></tr>)}</tbody></table></div>}
    <Pagination links={items.links} />
  </>;
}
