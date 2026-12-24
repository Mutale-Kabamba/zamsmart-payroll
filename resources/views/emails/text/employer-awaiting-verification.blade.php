ZAMSMART PAYROLL — {{ $resubmitted ? 'EMPLOYER RE-APPLIED' : 'NEW EMPLOYER' }} AWAITING VERIFICATION

{{ $employer->name }} {{ $resubmitted ? 'has corrected its application and applied again' : 'has signed up' }}.

TPIN:          {{ $employer->tpin ?: '—' }}
PACRA number:  {{ $employer->pacra_number ?: '—' }}
Contact email: {{ $employer->email ?: '—' }}
Phone:         {{ $employer->phone ?: '—' }}
Submitted:     {{ $employer->submitted_at?->format('j M Y, H:i') }}

Review: {{ route('platform.employers.show', $employer) }}
