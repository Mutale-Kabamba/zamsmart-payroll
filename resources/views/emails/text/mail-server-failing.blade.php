ZAMSMART PAYROLL — EMAIL SENDER

Hello,

Your own mail server refused {{ $company->name }}'s last few emails, so we've switched back to ZamSmart's server.
Emails are still being delivered, from "{{ $company->name }} via ZamSmart".
@if ($error)

The server said: {{ \Illuminate\Support\Str::limit($error, 300) }}
@endif

Check the server with your IT team, then contact ZamSmart support to switch your own server back on.
