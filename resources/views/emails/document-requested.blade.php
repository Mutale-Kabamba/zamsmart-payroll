<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Document Upload Request</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.5; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #0f766e; margin-bottom: 8px;">{{ $company->name }}</h2>
    <p>Hello {{ $employee->first_name }},</p>
    <p>HR has requested that you upload the following {{ $documents->count() === 1 ? 'document' : 'documents' }} through your Employee Self-Service Portal:</p>

    <ul style="padding-left: 18px; margin: 16px 0;">
        @foreach($documents as $doc)
            <li style="margin-bottom: 10px;">
                <strong>{{ $doc->title }}</strong>
                @if($doc->due_date)
                    <span style="color: #b45309; font-size: 12px;">(Due: {{ $doc->due_date->format('d M Y') }})</span>
                @endif
                @if($doc->instructions)
                    <div style="color: #475569; font-size: 13px; margin-top: 2px;">{{ $doc->instructions }}</div>
                @endif
            </li>
        @endforeach
    </ul>

    <p style="margin: 20px 0;">
        <a href="{{ route('portal.index') }}" style="display: inline-block; background: #0f766e; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: bold;">
            Open My Self-Service Portal
        </a>
    </p>

    <p style="font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 12px; margin-top: 24px;">
        Sent by ZamSmart Payroll on behalf of {{ $company->name }}.
    </p>
</body>
</html>
