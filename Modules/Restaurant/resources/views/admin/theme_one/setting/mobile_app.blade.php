@extends('restaurant::admin.theme_one.component.layout')

@section('content')
<style>
.qr-box        { display:flex;justify-content:center;padding:18px;border-radius:16px;margin-bottom:14px;
                 background:color-mix(in srgb, var(--primary) 6%, white); }
.qr-box canvas { width:260px;height:260px;max-width:100%;background:#fff;border-radius:12px;padding:10px;box-shadow:0 4px 18px rgba(0,0,0,.06); }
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
                <div class="mb-3">
                    <div class="small text-secondary mb-1">Domain</div>
                    <div class="fw-semibold">{{ $domain }}</div>
                </div>
                <div class="mb-3">
                    <div class="small text-secondary mb-1">QR content</div>
                    <div class="qr-payload">{{ $payload }}</div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary flex-fill" id="appQrDownload"><i class="bi bi-download me-1"></i>Download</button>
                    <button type="button" class="btn btn-outline-secondary flex-fill" id="appQrPrint"><i class="bi bi-printer me-1"></i>Print</button>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-soft">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-phone text-success"></i>
                <h5 class="mb-0">How to connect</h5>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li class="mb-2">Install and open the mobile app.</li>
                    <li class="mb-2">Tap <strong>Scan QR code</strong> on the welcome screen.</li>
                    <li>Point the camera at the code on this page. The app will connect to <strong>{{ $domain }}</strong>.</li>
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
    const canvas = document.getElementById('appQrCanvas');
    const payload = @json($payload);
    if (!canvas || typeof qrcode === 'undefined') return;

    const qr = qrcode(0, 'M');
    qr.addData(payload); qr.make();
    const n = qr.getModuleCount(), quiet = 4, size = canvas.width, cell = size / (n + quiet * 2);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, size, size);
    ctx.fillStyle = '#111';
    for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) {
        if (qr.isDark(r, c)) ctx.fillRect(Math.floor((c + quiet) * cell), Math.floor((r + quiet) * cell), Math.ceil(cell), Math.ceil(cell));
    }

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
