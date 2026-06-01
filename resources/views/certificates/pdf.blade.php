<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate — {{ $certificate->certificate_number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Base ── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 32px 16px; }

        /* ── Print toolbar ── */
        .toolbar {
            width: 100%; max-width: 780px; margin-bottom: 20px;
            display: flex; align-items: center; justify-between; gap-12;
        }
        .toolbar h1 { font-size: 14px; font-weight: 600; color: #475569; }
        .toolbar-actions { display: flex; gap: 10px; }
        .btn-print {
            display: inline-flex; align-items: center; gap-8px; padding: 10px 20px;
            background: #1D4ED8; color: #fff; border: none; border-radius: 8px;
            font-size: 14px; font-weight: 600; cursor: pointer; transition: background .15s;
        }
        .btn-print:hover { background: #1e40af; }
        .btn-back {
            display: inline-flex; align-items: center; gap: 6px; padding: 10px 16px;
            background: #fff; color: #374151; border: 1px solid #d1d5db; border-radius: 8px;
            font-size: 14px; font-weight: 500; cursor: pointer; text-decoration: none;
        }
        .btn-back:hover { background: #f9fafb; }

        /* ── Certificate card ── */
        .cert-wrapper { width: 100%; max-width: 780px; }
        .cert {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
            position: relative;
        }

        /* Decorative outer border */
        .cert::before {
            content: '';
            position: absolute; inset: 12px;
            border: 2px solid #dbeafe;
            border-radius: 10px;
            pointer-events: none;
            z-index: 1;
        }

        /* ── Header ── */
        .cert-header {
            background: linear-gradient(135deg, #1D4ED8 0%, #3730a3 100%);
            color: #fff;
            padding: 36px 48px 28px;
            text-align: center;
            position: relative;
        }
        .cert-header::after {
            content: '';
            position: absolute; bottom: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #F59E0B, #EF4444, #8B5CF6, #3B82F6, #10B981);
        }
        .cert-logo { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 16px; }
        .cert-logo-icon {
            width: 44px; height: 44px; background: rgba(255,255,255,.2); border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
        }
        .cert-logo-icon svg { width: 24px; height: 24px; }
        .cert-logo-name { font-size: 20px; font-weight: 800; letter-spacing: -.3px; }
        .cert-logo-sub { font-size: 11px; opacity: .75; font-weight: 400; margin-top: 2px; }
        .cert-title { font-size: 28px; font-weight: 800; letter-spacing: -.5px; margin-bottom: 4px; }
        .cert-subtitle { font-size: 13px; opacity: .8; font-weight: 400; }

        @if($certificate->isValid())
        .cert-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.3);
            border-radius: 100px; padding: 6px 16px; font-size: 12px; font-weight: 600;
            margin-top: 14px;
        }
        .cert-badge-dot { width: 7px; height: 7px; background: #4ade80; border-radius: 50%; display: inline-block; }
        @endif

        /* ── Body ── */
        .cert-body { padding: 36px 48px; }

        .cert-number-block {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;
            padding: 16px 20px; text-align: center; margin-bottom: 28px;
        }
        .cert-number-label { font-size: 10px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
        .cert-number { font-family: 'Courier New', monospace; font-size: 22px; font-weight: 700; color: #1e3a5f; letter-spacing: 2px; }

        .cert-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px; }
        .cert-field { }
        .cert-field-label { font-size: 10px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .8px; margin-bottom: 4px; }
        .cert-field-value { font-size: 15px; font-weight: 600; color: #1e293b; }
        .cert-field-value.mono { font-family: 'Courier New', monospace; font-size: 13px; }
        .cert-field-span { grid-column: 1 / -1; }

        .cert-divider { border: none; border-top: 1px solid #f1f5f9; margin: 24px 0; }

        /* ── Hash / Security ── */
        .cert-security {
            background: #fafafa; border: 1px dashed #cbd5e1; border-radius: 8px;
            padding: 14px 16px; margin-bottom: 24px;
        }
        .cert-security-label { font-size: 10px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .8px; margin-bottom: 6px; }
        .cert-security-hash { font-family: 'Courier New', monospace; font-size: 11px; color: #475569; word-break: break-all; line-height: 1.6; }

        /* ── Expiry notice ── */
        .cert-expiry-notice {
            background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px;
            padding: 10px 14px; margin-bottom: 20px; font-size: 12px; color: #92400e;
        }

        /* ── Footer ── */
        .cert-footer {
            border-top: 1px solid #f1f5f9;
            padding: 20px 48px;
            display: flex; align-items: center; justify-content: space-between;
            background: #fafbff;
        }
        .cert-footer-left { }
        .cert-footer-org { font-size: 13px; font-weight: 700; color: #1e3a5f; }
        .cert-footer-tagline { font-size: 11px; color: #94a3b8; margin-top: 2px; }
        .cert-footer-right { text-align: right; }
        .cert-footer-issued { font-size: 11px; color: #94a3b8; }
        .cert-footer-date { font-size: 13px; font-weight: 600; color: #374151; margin-top: 1px; }

        .cert-verify-url {
            text-align: center; font-size: 11px; color: #94a3b8;
            padding: 12px 48px; border-top: 1px solid #f1f5f9;
        }

        /* ── Print styles ── */
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .cert { border: none; border-radius: 0; box-shadow: none; page-break-inside: avoid; }
            .cert::before { border-color: #c7d7f0; }
            @page { margin: 8mm; size: A4; }
        }

        /* ── Screen only ── */
        @media screen {
            .cert-wrapper { margin-bottom: 40px; }
        }
    </style>
</head>
<body>

{{-- ── Print toolbar (screen only) ── --}}
<div class="toolbar">
    <div>
        <h1>Certificate Download</h1>
        @if($access && $access->expires_at)
        <p style="font-size:12px;color:#64748b;margin-top:4px;">
            Your access expires on <strong>{{ $access->expires_at->format('d M Y \a\t H:i') }}</strong>
        </p>
        @endif
    </div>
    <div class="toolbar-actions">
        <a href="{{ route('certificates.access.view', $certificate) }}" class="btn-back">
            ← Back
        </a>
        <button class="btn-print" onclick="window.print()">
            <svg style="width:16px;height:16px;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print / Save as PDF
        </button>
    </div>
</div>

{{-- ── Certificate ── --}}
<div class="cert-wrapper">
<div class="cert">

    {{-- Header --}}
    <div class="cert-header">
        <div class="cert-logo">
            <div class="cert-logo-icon">
                <svg fill="none" stroke="#fff" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div>
                <div class="cert-logo-name">VerifyOwners</div>
                <div class="cert-logo-sub">Africa's Trusted Asset Verification Network</div>
            </div>
        </div>
        <div class="cert-title">Certificate of Ownership</div>
        <div class="cert-subtitle">This certifies that the asset described below has been verified and registered</div>
        @if($certificate->isValid())
        <div style="display:flex;justify-content:center;margin-top:14px;">
            <div class="cert-badge">
                <span class="cert-badge-dot"></span>
                VERIFIED &amp; ACTIVE
            </div>
        </div>
        @else
        <div style="display:flex;justify-content:center;margin-top:14px;">
            <div class="cert-badge" style="background:rgba(239,68,68,.2);border-color:rgba(239,68,68,.4);">
                {{ $certificate->is_revoked ? 'REVOKED' : 'EXPIRED' }}
            </div>
        </div>
        @endif
    </div>

    {{-- Body --}}
    <div class="cert-body">

        {{-- Certificate number --}}
        <div class="cert-number-block">
            <div class="cert-number-label">Certificate Number</div>
            <div class="cert-number">{{ $certificate->certificate_number }}</div>
        </div>

        @if($access && $access->expires_at)
        <div class="cert-expiry-notice">
            ⏱ This downloaded copy is valid for viewing. Your access expires on
            <strong>{{ $access->expires_at->format('d M Y') }}</strong>.
        </div>
        @endif

        {{-- Asset details --}}
        <div class="cert-grid">
            <div class="cert-field cert-field-span">
                <div class="cert-field-label">Asset Name</div>
                <div class="cert-field-value" style="font-size:17px;">{{ $certificate->asset->title }}</div>
            </div>
            <div class="cert-field">
                <div class="cert-field-label">Asset Number</div>
                <div class="cert-field-value mono">{{ $certificate->asset->asset_number }}</div>
            </div>
            <div class="cert-field">
                <div class="cert-field-label">Asset Category</div>
                <div class="cert-field-value">{{ $certificate->asset->asset_type_label }}</div>
            </div>
            @if($certificate->asset->location_address)
            <div class="cert-field cert-field-span">
                <div class="cert-field-label">Location</div>
                <div class="cert-field-value">{{ $certificate->asset->location_address }}{{ $certificate->asset->state ? ', ' . $certificate->asset->state : '' }}</div>
            </div>
            @endif
        </div>

        <hr class="cert-divider">

        {{-- Owner --}}
        <div class="cert-grid">
            <div class="cert-field">
                <div class="cert-field-label">Registered Owner</div>
                <div class="cert-field-value" style="font-size:16px;">{{ $certificate->asset->owner->name }}</div>
            </div>
            @if($certificate->issuedBy)
            <div class="cert-field">
                <div class="cert-field-label">Issued By</div>
                <div class="cert-field-value">VerifyOwners Platform</div>
            </div>
            @endif
            <div class="cert-field">
                <div class="cert-field-label">Issue Date</div>
                <div class="cert-field-value">{{ $certificate->issued_at->format('d F Y') }}</div>
            </div>
            @if($certificate->expires_at)
            <div class="cert-field">
                <div class="cert-field-label">Certificate Expiry</div>
                <div class="cert-field-value {{ $certificate->expires_at->isPast() ? 'style=color:#dc2626' : '' }}">
                    {{ $certificate->expires_at->format('d F Y') }}
                </div>
            </div>
            @endif
        </div>

        <hr class="cert-divider">

        {{-- Security hash --}}
        <div class="cert-security">
            <div class="cert-security-label">Digital Verification Hash</div>
            <div class="cert-security-hash">{{ $certificate->hash }}</div>
        </div>

        {{-- Vehicle / electronics details --}}
        @if($certificate->asset->vehicle)
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;margin-bottom:16px;">
            <div class="cert-security-label" style="margin-bottom:10px;">Vehicle Details</div>
            <div class="cert-grid" style="gap:12px;">
                <div class="cert-field">
                    <div class="cert-field-label">Make / Model</div>
                    <div class="cert-field-value" style="font-size:13px;">{{ $certificate->asset->vehicle->make }} {{ $certificate->asset->vehicle->model }} ({{ $certificate->asset->vehicle->year }})</div>
                </div>
                <div class="cert-field">
                    <div class="cert-field-label">Plate Number</div>
                    <div class="cert-field-value mono" style="font-size:13px;">{{ $certificate->asset->vehicle->plate_number ?: 'N/A' }}</div>
                </div>
                @if($certificate->asset->vehicle->vin_number)
                <div class="cert-field cert-field-span">
                    <div class="cert-field-label">VIN / Chassis</div>
                    <div class="cert-field-value mono" style="font-size:12px;">{{ $certificate->asset->vehicle->vin_number }}</div>
                </div>
                @endif
            </div>
        </div>
        @endif

        @if($certificate->asset->electronics)
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;margin-bottom:16px;">
            <div class="cert-security-label" style="margin-bottom:10px;">Device Details</div>
            <div class="cert-grid" style="gap:12px;">
                <div class="cert-field">
                    <div class="cert-field-label">Brand / Model</div>
                    <div class="cert-field-value" style="font-size:13px;">{{ $certificate->asset->electronics->brand }} {{ $certificate->asset->electronics->model }}</div>
                </div>
                @if($certificate->asset->electronics->serial_number)
                <div class="cert-field">
                    <div class="cert-field-label">Serial Number</div>
                    <div class="cert-field-value mono" style="font-size:12px;">{{ $certificate->asset->electronics->serial_number }}</div>
                </div>
                @endif
                @if($certificate->asset->electronics->imei)
                <div class="cert-field">
                    <div class="cert-field-label">IMEI</div>
                    <div class="cert-field-value mono" style="font-size:12px;">{{ $certificate->asset->electronics->imei }}</div>
                </div>
                @endif
            </div>
        </div>
        @endif
    </div>

    {{-- Footer --}}
    <div class="cert-footer">
        <div class="cert-footer-left">
            <div class="cert-footer-org">VerifyOwners</div>
            <div class="cert-footer-tagline">Africa's Trusted Asset & Ownership Verification Network</div>
        </div>
        <div style="text-align:center;flex:1;">
            <div style="display:inline-block;border:2px solid #1D4ED8;border-radius:8px;padding:6px 16px;">
                <div style="font-size:9px;font-weight:700;color:#1D4ED8;letter-spacing:1px;text-transform:uppercase;">Officially Verified</div>
                <div style="font-size:11px;color:#374151;margin-top:2px;">VerifyOwners Platform</div>
            </div>
        </div>
        <div class="cert-footer-right">
            <div class="cert-footer-issued">Certificate issued on</div>
            <div class="cert-footer-date">{{ $certificate->issued_at->format('d M Y') }}</div>
        </div>
    </div>

    <div class="cert-verify-url">
        Verify online at: <strong>{{ url('/verify/' . $certificate->certificate_number) }}</strong>
        &nbsp;·&nbsp; Scan Count: {{ number_format($certificate->scan_count) }}
        &nbsp;·&nbsp; Generated: {{ now()->format('d M Y H:i') }} WAT
    </div>
</div>
</div>

<script>
// Auto-open print dialog for direct download flow
window.addEventListener('load', function () {
    // Small delay to ensure fonts are loaded before print
    setTimeout(function () {
        if (window.location.search.includes('autoprint=1')) {
            window.print();
        }
    }, 800);
});
</script>
</body>
</html>
