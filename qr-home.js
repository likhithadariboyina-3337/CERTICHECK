
document.addEventListener("DOMContentLoaded", () => {

    const startBtn = document.getElementById("startQrCamera");
    const stopBtn = document.getElementById("stopQrCamera");
    const uploadInput = document.getElementById("qrImageUpload");
    const status = document.getElementById("qr-status");

    if (!startBtn || !stopBtn || !uploadInput) return;

    let scanner = null;
    let scanning = false;
    let processing = false;

    function verifyScannedCode(decodedText) {

        if (processing) return;

        processing = true;

        status.textContent = "QR code detected! Verifying certificate...";

        let certId = decodedText.trim();

        try {
            const parsedUrl = new URL(decodedText);

            const id = parsedUrl.searchParams.get("cert_id");

            if (id) {
                certId = id;
            } else if (parsedUrl.origin === window.location.origin) {
                const pathId = parsedUrl.searchParams.get("id");

                if (pathId) {
                    certId = pathId;
                }
            } else {
                processing = false;
                status.textContent =
                    "This QR code does not contain a supported CertiCheck verification ID.";
                return;
            }

        } catch (error) {
            // Plain certificate ID is also supported.
        }

        if (!/^[a-zA-Z0-9_-]+$/.test(certId)) {
            processing = false;
            status.textContent = "Invalid QR code content.";
            return;
        }

        if (scanner && scanning) {
            scanner.stop().catch(() => {});
        }

        window.location.href =
            "verify.php?cert_id=" + encodeURIComponent(certId);
    }

    startBtn.addEventListener("click", async () => {

        if (scanning) return;

        try {

            if (!window.Html5Qrcode) {
                throw new Error("QR scanner library could not be loaded.");
            }

            scanner = new Html5Qrcode("qr-reader");

            await scanner.start(
                { facingMode: "environment" },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 }
                },
                verifyScannedCode,
                () => {}
            );

            scanning = true;

            startBtn.disabled = true;
            stopBtn.disabled = false;

            status.textContent = "Camera started. Point it at a QR code.";

        } catch (error) {

            status.textContent =
                "Camera could not start. Allow camera permission and try again. " +
                (error.message || "");

        }

    });

    stopBtn.addEventListener("click", async () => {

        if (scanner && scanning) {

            try {
                await scanner.stop();
                await scanner.clear();

                scanning = false;

                startBtn.disabled = false;
                stopBtn.disabled = true;

                status.textContent = "Camera stopped.";

            } catch (error) {
                status.textContent = "Unable to stop camera.";
            }
        }

    });

    uploadInput.addEventListener("change", async (event) => {

        const file = event.target.files[0];

        if (!file) return;

        try {

            if (!window.Html5Qrcode) {
                throw new Error("QR scanner library could not be loaded.");
            }

            status.textContent = "Reading uploaded QR image...";

            const imageScanner = new Html5Qrcode("qr-reader");

            const result = await imageScanner.scanFile(file, true);

            verifyScannedCode(result);

        } catch (error) {

            processing = false;

            status.textContent =
                "Unable to read QR code. Please select a clear QR image.";

        } finally {

            uploadInput.value = "";

        }

    });

});
