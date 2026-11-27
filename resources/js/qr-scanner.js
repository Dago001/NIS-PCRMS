import { BrowserMultiFormatReader, NotFoundException } from '@zxing/library';

document.addEventListener('DOMContentLoaded', () => {
    const startBtn = document.getElementById('startQrScanBtn');
    const stopBtn = document.getElementById('stopQrScanBtn');
    const cameraSelect = document.getElementById('cameraDeviceSelect');
    const statusBox = document.getElementById('qrScannerStatus');
    const videoEl = document.getElementById('qrVideoPreview');
    const manualInput = document.getElementById('manualReferenceInput');
    const lookupForm = document.getElementById('qrLookupForm');

    if (!startBtn || !videoEl) {
        return;
    }

    const codeReader = new BrowserMultiFormatReader();
    let isScanning = false;

    const setStatus = (message, type = 'info') => {
        if (!statusBox) return;
        statusBox.className = `nis-alert nis-alert-${type}`;
        statusBox.textContent = message;
    };

    const stopScanner = () => {
        try {
            codeReader.reset();
        } catch (e) {
            // Ignore cleanup errors
        }
        isScanning = false;
        if (startBtn) startBtn.disabled = false;
        if (stopBtn) stopBtn.disabled = true;
    };

    const loadCameras = async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Camera API is unavailable on this browser or requires HTTPS. Use the manual tracking reference search below.', 'warning');
            startBtn.disabled = true;
            return [];
        }

        try {
            const devices = await codeReader.listVideoInputDevices();
            if (cameraSelect && devices.length > 0) {
                cameraSelect.innerHTML = '';
                devices.forEach((dev, index) => {
                    const opt = document.createElement('option');
                    opt.value = dev.deviceId;
                    opt.textContent = dev.label || `Camera ${index + 1}`;
                    // Prefer rear camera on smartphones
                    if (/back|rear|environment/i.test(dev.label)) {
                        opt.selected = true;
                    }
                    cameraSelect.appendChild(opt);
                });
                cameraSelect.disabled = false;
            }
            return devices;
        } catch (err) {
            setStatus('Unable to enumerate cameras. Grant camera permission or use manual reference lookup.', 'warning');
            return [];
        }
    };

    startBtn.addEventListener('click', async () => {
        if (isScanning) return;
        setStatus('Requesting camera permission...', 'info');
        startBtn.disabled = true;

        try {
            let devices = await loadCameras();
            const selectedDeviceId = cameraSelect && cameraSelect.value ? cameraSelect.value : (devices[0]?.deviceId || null);

            isScanning = true;
            if (stopBtn) stopBtn.disabled = false;
            setStatus('Camera active. Position the NIS-PCRMS QR label inside the frame.', 'success');

            await codeReader.decodeFromVideoDevice(selectedDeviceId, videoEl, (result, err) => {
                if (result) {
                    const scannedText = result.getText().trim();
                    stopScanner();
                    setStatus('QR Code detected. Resolving authenticated passport record...', 'success');

                    if (manualInput && lookupForm) {
                        manualInput.value = scannedText;
                        lookupForm.submit();
                    }
                } else if (err && !(err instanceof NotFoundException)) {
                    // Transient decode frame noise is normal; ignore unless fatal
                }
            });
        } catch (error) {
            stopScanner();
            const name = error?.name || '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                setStatus('Camera permission was denied. Enable camera access in browser settings or use the manual tracking lookup below.', 'danger');
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setStatus('No camera device was detected on this terminal. Use the manual tracking reference search below.', 'warning');
            } else {
                setStatus('Camera initialisation failed. Ensure HTTPS is active or use the manual tracking lookup below.', 'danger');
            }
        }
    });

    if (stopBtn) {
        stopBtn.addEventListener('click', () => {
            stopScanner();
            setStatus('Scanner stopped. Click "Start Camera Scanner" to resume.', 'info');
        });
    }

    window.addEventListener('beforeunload', stopScanner);
});
