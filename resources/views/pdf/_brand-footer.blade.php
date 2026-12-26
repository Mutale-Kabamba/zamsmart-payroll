@php
    $__brand = \App\Support\CompanyBrand::for($company ?? null);
    $__zamLogo = $__brand['show_zamsmart_footer'] ? \App\Support\CompanyBrand::zamLogoDataUri() : null;
@endphp
<style>
    .zs-brand-footer {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        border-collapse: collapse;
        background: {{ $__brand['show_zamsmart_footer'] ? '#05214f' : $__brand['primary'] }};
        color: #ffffff;
        font-family: "DejaVu Sans", sans-serif;
    }
    .zs-brand-footer td {
        padding: 7px 18px;
        vertical-align: middle;
        border: none;
    }
    .zs-brand-footer .zs-slogan {
        text-align: right;
        font-size: 8.5pt;
        letter-spacing: 0.2px;
        color: #e2eefb;
    }
    .zs-brand-footer .zs-custom-text {
        text-align: center;
        font-size: 8pt;
        color: #e2eefb;
    }
</style>
@if($__brand['show_zamsmart_footer'])
    <table class="zs-brand-footer">
        <tr>
            <td style="width: 45%; text-align: left;">
                @if($__zamLogo)
                    <img src="{{ $__zamLogo }}" alt="ZamSmart Payroll" style="height: 18px; vertical-align: middle;">
                @else
                    <span style="font-weight: bold; font-size: 9pt; color: #ffffff;">ZamSmart Payroll</span>
                @endif
            </td>
            <td class="zs-slogan" style="width: 55%;">
                {{ $__brand['slogan'] }}
            </td>
        </tr>
    </table>
@elseif(! empty($__brand['footer_text']))
    <table class="zs-brand-footer">
        <tr>
            <td class="zs-custom-text">{{ $__brand['footer_text'] }}</td>
        </tr>
    </table>
@endif
