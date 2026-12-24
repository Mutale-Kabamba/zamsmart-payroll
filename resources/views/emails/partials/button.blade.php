{{-- Bulletproof email button. Expects: $url, $label. Optional: $variant ('solid'|'outline') --}}
@php $outline = ($variant ?? 'solid') === 'outline'; @endphp
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="display:inline-table; margin:0 12px 12px 0;">
    <tr>
        <td bgcolor="{{ $outline ? '#ffffff' : '#4aa8ff' }}" style="background-color:{{ $outline ? '#ffffff' : '#4aa8ff' }}; border:2px solid #4aa8ff;">
            <a href="{{ $url }}" target="_blank"
               style="display:inline-block; padding:12px 28px; font-family:'Titillium Web','Segoe UI',Helvetica,Arial,sans-serif; font-size:16px; font-weight:600; color:{{ $outline ? '#4aa8ff' : '#ffffff' }}; text-decoration:none;">
                {{ $label }}
            </a>
        </td>
    </tr>
</table>
