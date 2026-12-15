{{--
    Komponen Kop Surat Resmi Global — Pondok Pesantren Putra-Putri Al-Fithroh
    =========================================================================
    Cara pakai di template PDF surat manapun:
        @include('pdf.components.kop-resmi-alfithroh', ['unit' => 'L'])  // Putra (0898-6626-0009)
        @include('pdf.components.kop-resmi-alfithroh', ['unit' => 'P'])  // Putri (0857-1328-5438)
        @include('pdf.components.kop-resmi-alfithroh')                   // Umum (Pa & Pi)

    Opsional override: 'logoBase64', 'subtitle', 'name', 'address'
--}}
@php
    $kopUnit     = $unit ?? null;
    $kopLogo     = $logoBase64 ?? \App\Support\KopResmiAlFithroh::logoBase64();
    $kopSubtitle = !empty($subtitle) ? $subtitle : \App\Support\KopResmiAlFithroh::SUBTITLE;
    $kopName     = !empty($name) ? $name : \App\Support\KopResmiAlFithroh::NAME;
    $kopAddress  = \App\Support\KopResmiAlFithroh::resolveAddress($address ?? null, $kopUnit);
    $kopIsLong   = mb_strlen(trim((string) $kopName)) > 14;
@endphp
<div class="kop-wrapper">
    <table class="kop-table">
        <tr>
            @if($kopLogo)
                <td class="kop-logo-cell">
                    <img src="{{ $kopLogo }}" alt="Logo Al-Fithroh" class="kop-logo">
                </td>
            @endif
            <td class="kop-text-cell" @if(!$kopLogo) style="padding-right:0;" @endif>
                @if(!empty($kopSubtitle))
                    <div class="kop-subtitle">{{ $kopSubtitle }}</div>
                @endif
                <div class="kop-title {{ $kopIsLong ? 'long-name' : '' }}">{{ $kopName }}</div>
                @if(!empty($kopAddress))
                    <div class="kop-address">{{ $kopAddress }}</div>
                @endif
            </td>
        </tr>
    </table>
</div>
