@extends('restaurant::admin.theme_one.component.layout')

@section('content')
<style>
.qr-box        { display:flex;justify-content:center;padding:18px;border-radius:16px;margin-bottom:14px;
                 background:color-mix(in srgb, var(--primary) 6%, white); }
.qr-box canvas { width:260px;height:260px;max-width:100%;background:#fff;border-radius:12px;padding:10px;box-shadow:0 4px 18px rgba(0,0,0,.06); }
.qr-box.sm canvas { width:180px;height:180px; }
.app-meta      { display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px; }
.app-meta div  { background:#f6f8f7;border-radius:12px;padding:10px 12px; }
.app-meta small{ display:block;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em; }
.app-meta b    { font-size:.95rem; }
.qr-payload    { font-family:monospace;font-size:.85rem;background:#f6f8f7;border-radius:10px;padding:10px 12px;word-break:break-all; }
</style>

<div class="page-title mb-4">
    <h2>Mobile App</h2>
    <p>Scan this QR code from the mobile app to connect it to your restaurant.</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-soft">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-qr-code text-success"></i>
                <h5 class="mb-0">Connect QR Code</h5>
            </div>
            <div class="card-body">
                <div class="qr-box"><canvas id="appQrCanvas" width="600" height="600" aria-label="Mobile app QR code"></canvas></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary flex-fill" id="appQrDownload"><i class="bi bi-download me-1"></i>Download</button>
                    <button type="button" class="btn btn-outline-secondary flex-fill" id="appQrPrint"><i class="bi bi-printer me-1"></i>Print</button>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        {{-- Android app download --}}
        <div class="card-soft mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-android2 text-success"></i>
                <h5 class="mb-0">Download the App</h5>
            </div>
            <div class="card-body">
                <!-- @if ($app) -->
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            <div class="app-meta">
                                <div><small>Version</small><b>{{ $app['version_name'] ?? '—' }}</b></div>
                                <div><small>Size</small><b>{{ $app['size_label'] }}</b></div>
                                <div><small>Updated</small><b>{{ $app['built_at']->format('d M Y') }}</b></div>
                            </div>
                            <a href="{{ $downloadUrl }}" download="sajilo-staff-v{{ $app['version_name'] ?? '1' }}.apk" class="btn btn-primary w-100 mb-2"><i class="bi bi-download me-1"></i>Download APK</a>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="appLink" value="{{ $downloadUrl }}" readonly>
                                <button class="btn btn-outline-secondary" type="button" id="appLinkCopy"><i class="bi bi-clipboard"></i> Copy</button>
                            </div>
                            <div class="small text-secondary mt-2">Android only. Staff may need to allow “Install unknown apps” for their browser.</div>
                        </div>
                        <div class="col-md-5 text-center">
                            <div class="qr-box sm mb-1"><canvas id="downloadQrCanvas" width="480" height="480" aria-label="App download QR code"></canvas></div>
                            <div class="small text-secondary">Scan with the phone camera to download</div>
                        </div>
                    </div>
                <!-- @else
                    <div class="text-secondary"><i class="bi bi-hourglass-split me-1"></i>The app isn't available for download yet.</div>
                @endif -->
            </div>
        </div>

        <div class="card-soft">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-phone text-success"></i>
                <h5 class="mb-0">How to connect</h5>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li class="mb-2">Download and install the app{{ $app ? ' using the button above' : '' }}, then open it.</li>
                    <li class="mb-2">Tap <strong>Scan QR code</strong> on the welcome screen.</li>
                    <li>Point the camera at the code on this page. The app will connect to us.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<script>
(function () {
    if (typeof qrcode === 'undefined') return;

    // Draw a QR for the text onto the canvas (white quiet zone around it).
    function drawQr(canvas, text) {
        if (!canvas) return;
        const qr = qrcode(0, 'M');
        qr.addData(text); qr.make();
        const n = qr.getModuleCount(), quiet = 4, size = canvas.width, cell = size / (n + quiet * 2);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, size, size);
        ctx.fillStyle = '#111';
        for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) {
            if (qr.isDark(r, c)) ctx.fillRect(Math.floor((c + quiet) * cell), Math.floor((r + quiet) * cell), Math.ceil(cell), Math.ceil(cell));
        }
    }

    const canvas = document.getElementById('appQrCanvas');
    drawQr(canvas, @json($payload));
    drawQr(document.getElementById('downloadQrCanvas'), @json($downloadUrl));

    const copyBtn = document.getElementById('appLinkCopy');
    copyBtn?.addEventListener('click', () => {
        const input = document.getElementById('appLink');
        (navigator.clipboard ? navigator.clipboard.writeText(input.value) : Promise.reject())
            .catch(() => { input.select(); document.execCommand('copy'); })
            .finally(() => { copyBtn.innerHTML = '<i class="bi bi-check2"></i> Copied'; setTimeout(() => copyBtn.innerHTML = '<i class="bi bi-clipboard"></i> Copy', 1500); });
    });

    document.getElementById('appQrDownload').addEventListener('click', () => {
        const a = document.createElement('a');
        a.download = 'mobile-app-qr.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
    });

    document.getElementById('appQrPrint').addEventListener('click', () => {
        const w = window.open('', '_blank');
        if (!w) return;
        w.document.write(`<!doctype html><title>Mobile App QR</title><body style="font-family:sans-serif;text-align:center;padding:40px">
            <h2 style="margin:0 0 20px">Scan with the mobile app</h2>
            <img src="${canvas.toDataURL('image/png')}" style="width:320px;height:320px" onload="print()"></body>`);
        w.document.close();
    });
})();
</script>
@endpush
