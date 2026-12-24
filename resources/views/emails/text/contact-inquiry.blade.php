New ZamSmart Payroll Contact Inquiry

Topic: {{ $inquiry['topic'] }}
From: {{ $inquiry['name'] }} <{{ $inquiry['email'] }}>
@if(!empty($inquiry['company']))Company: {{ $inquiry['company'] }}
@endif
@if(!empty($inquiry['phone']))Phone / WhatsApp: {{ $inquiry['phone'] }}
@endif

Message:
{{ $inquiry['message'] }}
