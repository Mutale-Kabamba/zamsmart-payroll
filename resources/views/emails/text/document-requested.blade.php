@php $count = $documents->count(); @endphp
{{ $company->name }} — ACTION REQUIRED

Hello {{ $employee->first_name }},

HR has asked you to upload the following {{ $count === 1 ? 'document' : 'documents' }} through your self-service portal:

@foreach($documents as $i => $doc)
{{ $i + 1 }}. {{ $doc->title }}@if($doc->due_date) (due {{ $doc->due_date->format('j M Y') }})@endif

@if($doc->instructions)
   {{ $doc->instructions }}
@endif

@endforeach
Upload in your portal: {{ route('portal.index') }}

How to upload:
1. Sign in to your self-service portal.
2. Find the request under My Documents.
3. Upload a clear PDF or photo. HR will review it and let you know if anything else is needed.

--
Sent by ZamSmart Payroll on behalf of {{ $company->name }}.
