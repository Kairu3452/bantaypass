import QRCode from 'qrcode';

const options = { errorCorrectionLevel: 'M', margin: 1, width: 240, color: { dark: '#0b1b33', light: '#ffffff' } };

document.querySelectorAll('canvas[data-qr]').forEach((canvas) => {
    QRCode.toCanvas(canvas, canvas.dataset.qr, options);
});

// "Download pass": a small PNG card the resident can forward to the visitor.
document.querySelectorAll('[data-qr-download]').forEach((button) => {
    button.addEventListener('click', async () => {
        const token = document.querySelector('canvas[data-qr]').dataset.qr;
        const qr = document.createElement('canvas');
        await QRCode.toCanvas(qr, token, { ...options, width: 360 });

        const card = document.createElement('canvas');
        card.width = 440;
        card.height = 520;
        const ctx = card.getContext('2d');
        ctx.fillStyle = '#0b1b33';
        ctx.fillRect(0, 0, card.width, card.height);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(20, 90, 400, 400);
        ctx.drawImage(qr, 40, 110, 360, 360);
        ctx.fillStyle = '#a5f2d4';
        ctx.font = 'bold 26px system-ui, sans-serif';
        ctx.fillText('BantayPass', 24, 48);
        ctx.fillStyle = '#cbd5e1';
        ctx.font = '14px system-ui, sans-serif';
        ctx.fillText('Show this signed pass at the lobby. Single use.', 24, 74);

        const link = document.createElement('a');
        link.download = button.dataset.qrDownload;
        link.href = card.toDataURL('image/png');
        link.click();
    });
});
