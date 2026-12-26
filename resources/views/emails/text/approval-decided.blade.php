ZAMSMART PAYROLL — {{ $approved ? 'APPROVED' : 'NOT APPROVED' }}

Hello {{ strtok($recipient->name, ' ') }},

{{ $summary }}
{{ $approved ? 'has been approved.' : 'was not approved.' }}
@if($note)

Note: {{ $note }}
@endif

Sign in to ZamSmart Payroll to see the details.
