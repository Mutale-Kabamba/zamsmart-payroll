ZAMSMART PAYROLL — EMPLOYER ACCOUNT

Hello {{ $firstName }},

@switch($event)
@case('received')
Thank you for registering {{ $employer->name }} on ZamSmart Payroll. We are checking your company details and documents.

What happens next:
1. We review your application, usually within one to two working days.
2. You get an email when your account is approved.
3. You sign in, add your employees and run your first payroll.

Check status: {{ route('account.status') }}
@break
@case('approved')
{{ $employer->name }} has been verified. Your account is ready.

Sign in: {{ \App\Support\CompanyBrand::loginUrl($employer) }}
@break
@case('rejected')
We were unable to verify {{ $employer->name }} with the information provided.

Reason: {{ $employer->rejection_reason }}

Update your details or documents and apply again: {{ route('account.status') }}
@break
@case('suspended')
Access to ZamSmart Payroll for {{ $employer->name }} has been suspended. Your data is kept safe.

Reason: {{ $employer->suspended_reason }}

To resolve this, reply to this email.
@break
@case('reactivated')
Access for {{ $employer->name }} has been restored.

Sign in: {{ \App\Support\CompanyBrand::loginUrl($employer) }}
@break
@endswitch

--
ZamSmart Payroll
