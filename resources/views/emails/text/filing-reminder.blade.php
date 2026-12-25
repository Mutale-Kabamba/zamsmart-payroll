ZAMSMART PAYROLL — COMPLIANCE REMINDER

These returns for {{ $companyName }} are not yet marked as filed and paid:

@foreach($items as $item)
- {{ $item['label'] }} ({{ $item['period_label'] }}): K {{ number_format($item['amount'], 2) }} — {{ $item['overdue'] ? 'OVERDUE since' : 'due' }} {{ $item['due'] }}
@endforeach

Open the compliance centre: {{ $url }}

Once filed and paid, record the receipt number in ZamSmart and these reminders stop.
