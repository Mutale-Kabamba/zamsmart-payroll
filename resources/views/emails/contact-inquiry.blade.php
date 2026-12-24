<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Contact Inquiry</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: #05214f; color: #ffffff; padding: 20px 24px; border-bottom: 4px solid #4aa8ff;">
        <h2 style="margin: 0; font-size: 20px;">ZamSmart <span style="color: #4aa8ff;">Payroll</span></h2>
        <p style="margin: 4px 0 0; font-size: 13px; color: #cbd5e1;">New Website Contact Inquiry</p>
    </div>

    <div style="border: 1px solid #e2e8f0; border-top: 0; padding: 24px;">
        <table style="width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 18px;">
            <tr>
                <td style="padding: 6px 0; color: #64748b; width: 130px;"><strong>Topic:</strong></td>
                <td style="padding: 6px 0; color: #05214f; font-weight: bold;">{{ $inquiry['topic'] }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b;"><strong>From:</strong></td>
                <td style="padding: 6px 0;">{{ $inquiry['name'] }} ({{ $inquiry['email'] }})</td>
            </tr>
            @if(!empty($inquiry['company']))
            <tr>
                <td style="padding: 6px 0; color: #64748b;"><strong>Company:</strong></td>
                <td style="padding: 6px 0;">{{ $inquiry['company'] }}</td>
            </tr>
            @endif
            @if(!empty($inquiry['phone']))
            <tr>
                <td style="padding: 6px 0; color: #64748b;"><strong>Phone / WhatsApp:</strong></td>
                <td style="padding: 6px 0;">{{ $inquiry['phone'] }}</td>
            </tr>
            @endif
        </table>

        <div style="background: #f8fafc; border-left: 4px solid #4aa8ff; padding: 14px 16px; white-space: pre-line; font-size: 14px; color: #334155;">{{ $inquiry['message'] }}</div>

        <p style="margin-top: 20px; font-size: 12px; color: #64748b;">
            Hit <strong>Reply</strong> to respond directly to {{ $inquiry['name'] }} at {{ $inquiry['email'] }}.
        </p>
    </div>
</body>
</html>
