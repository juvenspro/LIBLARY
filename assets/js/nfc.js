/**
 * Web NFC utility for the UNILAK Library Attendance System.
 * Designed for Chrome on NFC-enabled Android phones.
 */
class NFCScanner {
    constructor(options = {}) {
        this.options = {
            timeout: 0, // 0 = keep scanning until stopScanning() is called
            debug: false,
            ...options
        };

        this.isSupported = ('NDEFReader' in window);
        this.isScanning = false;
        this.currentReader = null;
        this.abortController = null;
        this.timeoutId = null;
        this.onScanCallback = null;
        this.onErrorCallback = null;
        this.onStatusCallback = null;
    }

    isNFCSupported() {
        return this.isSupported && window.isSecureContext;
    }

    getCompatibilityInfo() {
        const ua = navigator.userAgent.toLowerCase();
        let browser = 'Unknown';
        let platform = 'Unknown';

        if (ua.includes('edg/')) browser = 'Edge';
        else if (ua.includes('chrome/')) browser = 'Chrome';
        else if (ua.includes('firefox/')) browser = 'Firefox';
        else if (ua.includes('safari/')) browser = 'Safari';

        if (ua.includes('android')) platform = 'Android';
        else if (ua.includes('iphone') || ua.includes('ipad')) platform = 'iOS';
        else if (ua.includes('windows')) platform = 'Windows';
        else if (ua.includes('mac')) platform = 'macOS';
        else if (ua.includes('linux')) platform = 'Linux';

        const supported = this.isSupported && window.isSecureContext;
        let message = 'Ready to scan NFC cards';

        if (!window.isSecureContext) {
            message = 'Web NFC requires HTTPS (or localhost during development).';
        } else if (!this.isSupported) {
            message = platform === 'iOS'
                ? 'Web NFC is not supported on iPhone/iPad. Use an NFC-enabled Android phone with Chrome.'
                : 'Web NFC is not available in this browser. Use Chrome on an NFC-enabled Android phone.';
        }

        return {
            supported,
            browser,
            platform,
            secureContext: window.isSecureContext,
            message
        };
    }

    async startScanning(onScan, onError, onStatus) {
        this.onScanCallback = onScan || null;
        this.onErrorCallback = onError || null;
        this.onStatusCallback = onStatus || null;

        const compatibility = this.getCompatibilityInfo();
        if (!compatibility.supported) {
            const error = new Error(compatibility.message);
            this._handleError(error);
            throw error;
        }

        if (this.isScanning) {
            this._updateStatus('NFC scanner is already active. Tap a card on the back of the phone.');
            return true;
        }

        try {
            this.abortController = new AbortController();
            this.currentReader = new NDEFReader();

            this.currentReader.addEventListener('readingerror', () => {
                this._updateStatus('Could not read this NFC card. Hold it still and try again.');
            });

            this.currentReader.addEventListener('reading', (event) => {
                this._handleScan(event);
            });

            this._updateStatus('Requesting NFC access...');
            await this.currentReader.scan({ signal: this.abortController.signal });
            this.isScanning = true;
            this._updateStatus('NFC is active. Tap a student card on the back of the Android phone.');
            this._startTimeout();
            return true;
        } catch (error) {
            this.isScanning = false;
            this.currentReader = null;
            this.abortController = null;
            this._handleError(error);
            throw error;
        }
    }

    stopScanning() {
        if (this.abortController) {
            try { this.abortController.abort(); } catch (e) {}
        }

        this.abortController = null;
        this.currentReader = null;
        this.isScanning = false;
        this._clearTimeout();
        this._updateStatus('NFC scanning stopped.');
    }

    async scanSingleCard() {
        return new Promise((resolve, reject) => {
            this.startScanning(
                (data) => {
                    this.stopScanning();
                    resolve(data);
                },
                (error) => {
                    this.stopScanning();
                    reject(error);
                }
            ).catch(reject);
        });
    }

    async writeToCard(records) {
        const compatibility = this.getCompatibilityInfo();
        if (!compatibility.supported) {
            throw new Error(compatibility.message);
        }

        const writer = new NDEFReader();
        await writer.write({ records });
        return true;
    }

    _handleScan(event) {
        try {
            const records = [];
            if (event.message && event.message.records) {
                event.message.records.forEach((record) => {
                    records.push({
                        recordType: record.recordType,
                        mediaType: record.mediaType || '',
                        data: this._decodeRecordData(record)
                    });
                });
            }

            const nfcData = {
                serialNumber: event.serialNumber || '',
                uid: NFCScanner.normalizeUID(event.serialNumber || ''),
                message: event.message,
                timestamp: new Date().toISOString(),
                records
            };

            // Some tags/browsers may not expose a serial number. In that case,
            // use the first readable NDEF record as an application identifier.
            if (!nfcData.uid) {
                const firstValue = records.find((record) => record.data && String(record.data).trim() !== '');
                if (firstValue) nfcData.uid = NFCScanner.normalizeUID(firstValue.data, false);
            }

            this._clearTimeout();
            this._startTimeout();
            this._updateStatus('NFC card detected.');

            if (this.onScanCallback) this.onScanCallback(nfcData);
        } catch (error) {
            this._handleError(error);
        }
    }

    _handleError(error) {
        const friendly = NFCScanner.friendlyError(error);
        this._updateStatus('Error: ' + friendly);
        if (this.onErrorCallback) this.onErrorCallback(new Error(friendly));
        if (this.options.debug) console.error('NFC error:', error);
    }

    _updateStatus(message) {
        if (this.onStatusCallback) this.onStatusCallback(message);
    }

    _startTimeout() {
        this._clearTimeout();
        if (!this.options.timeout || this.options.timeout <= 0) return;

        this.timeoutId = setTimeout(() => {
            if (this.isScanning) this._updateStatus('NFC is active. Still waiting for a card...');
        }, this.options.timeout);
    }

    _clearTimeout() {
        if (this.timeoutId) {
            clearTimeout(this.timeoutId);
            this.timeoutId = null;
        }
    }

    _decodeRecordData(record) {
        try {
            if (!record.data) return '';
            const decoder = new TextDecoder(record.encoding || 'utf-8');
            return decoder.decode(record.data);
        } catch (e) {
            try {
                return Array.from(new Uint8Array(record.data || []))
                    .map((b) => b.toString(16).padStart(2, '0'))
                    .join('');
            } catch (ignored) {
                return '';
            }
        }
    }

    static normalizeUID(value, hexOnly = true) {
        if (value === null || value === undefined) return '';
        let uid = String(value).trim();
        if (!uid) return '';

        // Web NFC serial numbers are commonly returned as colon/dash separated hex.
        if (hexOnly) {
            uid = uid.replace(/[^0-9a-fA-F]/g, '').toUpperCase();
        } else {
            uid = uid.replace(/^UID\s*[:=-]?\s*/i, '').trim();
        }
        return uid;
    }

    static friendlyError(error) {
        const name = error && error.name ? error.name : '';
        if (name === 'NotAllowedError') return 'NFC permission was denied. Allow NFC access in Chrome and try again.';
        if (name === 'NotSupportedError') return 'This phone or NFC card is not supported by Web NFC.';
        if (name === 'SecurityError') return 'Web NFC requires HTTPS and an allowed NFC permission.';
        if (name === 'AbortError') return 'NFC scanning was stopped.';
        return (error && error.message) ? error.message : 'Unable to start NFC scanning.';
    }
}

const NFC = {
    scanner: null,

    init(options = {}) {
        if (!this.scanner) this.scanner = new NFCScanner(options);
        return this.scanner;
    },

    async quickScan() {
        return await this.init().scanSingleCard();
    },

    checkCompatibility() {
        return this.init().getCompatibilityInfo();
    },

    getUID(data) {
        if (!data) return '';
        if (data.uid) return String(data.uid).trim();
        if (data.serialNumber) return NFCScanner.normalizeUID(data.serialNumber);
        return '';
    },

    showCompatibilityAlert() {
        const compat = this.checkCompatibility();
        if (!compat.supported) {
            alert(
                'Web NFC is not available.\n\n' + compat.message +
                '\n\nUse Chrome on an NFC-enabled Android phone and open the system through HTTPS.'
            );
            return false;
        }
        return true;
    }
};

if (typeof window !== 'undefined') {
    window.NFCScanner = NFCScanner;
    window.NFC = NFC;
}
