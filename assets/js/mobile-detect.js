/**
 * Mobile Device Detection for UNILAK Library System
 * 
 * Features:
 * - Detect mobile/tablet/desktop
 * - Screen size detection
 * - Touch capability detection
 * - Browser/OS detection
 */

class DeviceDetector {
    constructor() {
        this.userAgent = navigator.userAgent.toLowerCase();
        this.screen = window.screen;
        this.touchEnabled = 'ontouchstart' in window || 
                           navigator.maxTouchPoints > 0 || 
                           navigator.msMaxTouchPoints > 0;
        
        this._detectDevice();
        this._detectBrowser();
        this._detectOS();
        this._detectScreen();
    }
    
    /**
     * Detect device type
     * @private
     */
    _detectDevice() {
        // Mobile detection
        const isMobile = /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini/i.test(this.userAgent);
        
        // Tablet detection (more specific)
        const isTablet = /ipad|tablet|playbook|silk/i.test(this.userAgent) || 
                        (isMobile && this.screen.width >= 768);
        
        // Desktop detection
        const isDesktop = !isMobile && !isTablet;
        
        // Smartphone detection (mobile but not tablet)
        const isSmartphone = isMobile && !isTablet;
        
        this.device = {
            isMobile: isMobile,
            isTablet: isTablet,
            isDesktop: isDesktop,
            isSmartphone: isSmartphone,
            type: this._getDeviceType(isMobile, isTablet, isDesktop)
        };
    }
    
    /**
     * Get device type string
     * @private
     */
    _getDeviceType(isMobile, isTablet, isDesktop) {
        if (isTablet) return 'tablet';
        if (isMobile) return 'mobile';
        if (isDesktop) return 'desktop';
        return 'unknown';
    }
    
    /**
     * Detect browser
     * @private
     */
    _detectBrowser() {
        let browser = 'unknown';
        let version = 'unknown';
        
        // Chrome
        if (this.userAgent.includes('chrome') && !this.userAgent.includes('edg')) {
            browser = 'chrome';
            const match = this.userAgent.match(/chrome\/(\d+)/);
            if (match) version = match[1];
        }
        // Firefox
        else if (this.userAgent.includes('firefox')) {
            browser = 'firefox';
            const match = this.userAgent.match(/firefox\/(\d+)/);
            if (match) version = match[1];
        }
        // Safari
        else if (this.userAgent.includes('safari') && !this.userAgent.includes('chrome')) {
            browser = 'safari';
            const match = this.userAgent.match(/version\/(\d+)/);
            if (match) version = match[1];
        }
        // Edge
        else if (this.userAgent.includes('edg')) {
            browser = 'edge';
            const match = this.userAgent.match(/edg\/(\d+)/);
            if (match) version = match[1];
        }
        // Opera
        else if (this.userAgent.includes('opera') || this.userAgent.includes('opr')) {
            browser = 'opera';
            const match = this.userAgent.match(/(?:opera|opr)\/(\d+)/);
            if (match) version = match[1];
        }
        
        this.browser = {
            name: browser,
            version: version,
            full: navigator.userAgent
        };
    }
    
    /**
     * Detect operating system
     * @private
     */
    _detectOS() {
        let os = 'unknown';
        let version = 'unknown';
        
        // Android
        if (this.userAgent.includes('android')) {
            os = 'android';
            const match = this.userAgent.match(/android\s([\d.]+)/);
            if (match) version = match[1];
        }
        // iOS
        else if (this.userAgent.includes('iphone') || this.userAgent.includes('ipad')) {
            os = 'ios';
            const match = this.userAgent.match(/os\s([\d_]+)/);
            if (match) version = match[1].replace(/_/g, '.');
        }
        // Windows
        else if (this.userAgent.includes('windows')) {
            os = 'windows';
            if (this.userAgent.includes('windows nt 10')) version = '10';
            else if (this.userAgent.includes('windows nt 6.3')) version = '8.1';
            else if (this.userAgent.includes('windows nt 6.2')) version = '8';
            else if (this.userAgent.includes('windows nt 6.1')) version = '7';
        }
        // macOS
        else if (this.userAgent.includes('mac os')) {
            os = 'macos';
            const match = this.userAgent.match(/mac os x\s([\d_]+)/);
            if (match) version = match[1].replace(/_/g, '.');
        }
        // Linux
        else if (this.userAgent.includes('linux')) {
            os = 'linux';
        }
        
        this.os = {
            name: os,
            version: version
        };
    }
    
    /**
     * Detect screen information
     * @private
     */
    _detectScreen() {
        this.screenInfo = {
            width: window.innerWidth,
            height: window.innerHeight,
            pixelRatio: window.devicePixelRatio || 1,
            orientation: this._getOrientation(),
            isPortrait: window.innerHeight > window.innerWidth,
            isLandscape: window.innerWidth > window.innerHeight
        };
    }
    
    /**
     * Get screen orientation
     * @private
     */
    _getOrientation() {
        if (window.screen.orientation) {
            return window.screen.orientation.type;
        } else if (window.innerHeight > window.innerWidth) {
            return 'portrait';
        } else {
            return 'landscape';
        }
    }
    
    /**
     * Get device information
     */
    getInfo() {
        return {
            device: this.device,
            browser: this.browser,
            os: this.os,
            screen: this.screenInfo,
            touchEnabled: this.touchEnabled,
            userAgent: navigator.userAgent
        };
    }
    
    /**
     * Check if device is mobile (phone)
     */
    isMobile() {
        return this.device.isMobile;
    }
    
    /**
     * Check if device is tablet
     */
    isTablet() {
        return this.device.isTablet;
    }
    
    /**
     * Check if device is desktop
     */
    isDesktop() {
        return this.device.isDesktop;
    }
    
    /**
     * Check if device is smartphone
     */
    isSmartphone() {
        return this.device.isSmartphone;
    }
    
    /**
     * Get device type
     */
    getDeviceType() {
        return this.device.type;
    }
    
    /**
     * Check screen size breakpoints
     */
    getScreenSize() {
        const width = this.screenInfo.width;
        
        if (width < 576) return 'xs';      // Extra small (phones)
        if (width < 768) return 'sm';      // Small (phones landscape)
        if (width < 992) return 'md';      // Medium (tablets)
        if (width < 1200) return 'lg';     // Large (small laptops)
        return 'xl';                       // Extra large (desktops)
    }
    
    /**
     * Check if screen is small (mobile)
     */
    isSmallScreen() {
        const size = this.getScreenSize();
        return size === 'xs' || size === 'sm';
    }
    
    /**
     * Check if screen is medium (tablet)
     */
    isMediumScreen() {
        return this.getScreenSize() === 'md';
    }
    
    /**
     * Check if screen is large (desktop)
     */
    isLargeScreen() {
        const size = this.getScreenSize();
        return size === 'lg' || size === 'xl';
    }
    
    /**
     * Apply device-specific classes to body
     */
    applyBodyClasses() {
        const body = document.body;
        const info = this.getInfo();
        
        // Clear existing device classes
        body.classList.remove('device-mobile', 'device-tablet', 'device-desktop');
        body.classList.remove('os-android', 'os-ios', 'os-windows', 'os-macos', 'os-linux');
        body.classList.remove('browser-chrome', 'browser-firefox', 'browser-safari', 'browser-edge');
        body.classList.remove('touch-enabled', 'no-touch');
        
        // Add device type class
        body.classList.add('device-' + info.device.type);
        
        // Add OS class
        body.classList.add('os-' + info.os.name);
        
        // Add browser class
        body.classList.add('browser-' + info.browser.name);
        
        // Add touch class
        if (info.touchEnabled) {
            body.classList.add('touch-enabled');
        } else {
            body.classList.add('no-touch');
        }
        
        // Add screen size class
        body.classList.add('screen-' + this.getScreenSize());
    }
    
    /**
     * Check if NFC is likely supported
     */
    isNFCLikelySupported() {
        // NFC requires Chrome on Android
        return this.browser.name === 'chrome' && 
               this.os.name === 'android' &&
               parseFloat(this.browser.version) >= 89;
    }
    
    /**
     * Get recommended interface mode
     */
    getRecommendedInterface() {
        if (this.isMobile() || this.isTablet()) {
            return 'mobile';
        } else {
            return 'desktop';
        }
    }
}

/**
 * Global device detection instance
 */
const Device = new DeviceDetector();

/**
 * Initialize device detection on page load
 */
function initDeviceDetection() {
    // Apply classes to body
    Device.applyBodyClasses();
    
    // Add resize handler for responsive updates
    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            Device._detectScreen();
            Device.applyBodyClasses();
        }, 250);
    });
    
    return Device;
}

/**
 * Quick device check functions
 */
const DeviceHelper = {
    isMobile: () => Device.isMobile(),
    isTablet: () => Device.isTablet(),
    isDesktop: () => Device.isDesktop(),
    getType: () => Device.getDeviceType(),
    getScreenSize: () => Device.getScreenSize(),
    shouldShowMobileUI: () => Device.isMobile() || Device.isTablet(),
    isNFCSupportedDevice: () => Device.isNFCLikelySupported()
};

// Auto-initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDeviceDetection);
} else {
    initDeviceDetection();
}

// Export for Node.js/CommonJS
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { DeviceDetector, Device, DeviceHelper, initDeviceDetection };
}

// Make available globally for browser
if (typeof window !== 'undefined') {
    window.DeviceDetector = DeviceDetector;
    window.Device = Device;
    window.DeviceHelper = DeviceHelper;
}