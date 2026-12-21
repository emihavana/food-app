export const kes = (n) => 'KES ' + Number(n).toLocaleString('en-KE')

export const statusLabels = {
  pending: 'Waiting for payment',
  paid: 'Ready for pickup',
  collected: 'Collected',
  failed: 'Payment failed',
}

export const statusStyles = {
  pending: 'bg-amber-100 text-amber-700',
  paid: 'bg-green-100 text-green-700',
  collected: 'bg-slate-100 text-slate-600',
  failed: 'bg-red-100 text-red-700',
}

export const when = (iso) =>
  new Date(iso).toLocaleString('en-KE', { dateStyle: 'medium', timeStyle: 'short' })
