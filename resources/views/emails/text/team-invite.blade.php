ZAMSMART PAYROLL — TEAM INVITATION

Hello {{ strtok($member->name, ' ') }},

{{ $inviter->name }} has added you to {{ $member->company->name }} on ZamSmart Payroll as {{ $member->roleLabel() }}.

Create your password (link expires in 3 days):
{{ $setPasswordUrl }}

Your sign-in email: {{ $member->email }}

If you weren't expecting this, you can ignore this email.
