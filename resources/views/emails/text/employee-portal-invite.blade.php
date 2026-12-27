ZAMSMART PAYROLL — YOUR PORTAL LOGIN IS READY

Hello {{ strtok($user->name, ' ') }},

{{ $employer->name }} has set up a ZamSmart Payroll portal account for you, where you can view your payslips, request leave and upload documents.

Sign-in email: {{ $user->email }}
Temporary password: {{ $temporaryPassword }}

@if($verifyUrl)
First, confirm your email address (link expires in {{ $expiry }}):
{{ $verifyUrl }}

If the link has expired, sign in with the details above and request a new one.
@else
Sign in: {{ \App\Support\CompanyBrand::loginUrl($employer) }}
@endif

You'll be asked to choose your own password the first time you sign in. Keep this email private, and delete it once you've changed your password.
