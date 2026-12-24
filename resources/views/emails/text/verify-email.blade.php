ZAMSMART PAYROLL — CONFIRM YOUR EMAIL ADDRESS

Hello {{ strtok($user->name, ' ') }},

@if($user->role === \App\Models\User::ROLE_EMPLOYEE && $user->company)
{{ $user->company->name }} has set up a ZamSmart Payroll portal account for you, where you can view your payslips, request leave and upload documents.

@endif
Please confirm that {{ $user->email }} is your email address. We use it to sign you in and to send you important account and payroll notices.

Confirm your email (link expires in {{ $expiry }}):
{{ $verifyUrl }}

If the link has expired, sign in and request a new one. If you didn't create a ZamSmart Payroll account, you can ignore this email.
