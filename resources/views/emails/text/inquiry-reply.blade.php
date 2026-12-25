Hello {{ strtok($inquiry->name, ' ') }},

{{ $reply->body }}

Kind regards,
{{ $reply->author?->name ?? 'The ZamSmart Payroll team' }}
ZamSmart Payroll

---
Your message ({{ $inquiry->created_at->format('j M Y') }}, {{ $inquiry->topic }}):
{{ \Illuminate\Support\Str::limit($inquiry->message, 600) }}

Reply to this email to continue the conversation.
