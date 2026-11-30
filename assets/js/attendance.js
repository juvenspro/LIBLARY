/**
 * Attendance System Logic for UNILAK Library
 * 
 * Features:
 * - NFC attendance handling
 * - Form validation
 * - Real-time updates
 * - Student lookup
 */

class AttendanceSystem {
    constructor(options = {}) {
        this.options = {
            apiUrl: '../actions/',
            debug: false,
            autoRefresh: true,
            refreshInterval: 30000, // 30 seconds
            ...options
        };
        
        this.currentStudent = null;
        this.currentMode = 'nfc'; // 'nfc' or 'manual'
        this.isCheckingIn = false;
        this.refreshTimer = null;
        this.nfcScanner = null;
        
        this._init();
    }
    
    /**
     * Initialize the attendance system
     * @private
     */
    _init() {
        this._bindEvents();
        this._checkDeviceCompatibility();
        this._startAutoRefresh();
        
        if (this.options.debug) {
            console.log('Attendance System initialized');
        }
    }
    
    /**
     * Bind DOM events
     * @private
     */
    _bindEvents() {
        // Mode switcher
        document.querySelectorAll('.mode-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this._switchMode(e));
        });
        
        // Attender type change
        const attenderType = document.getElementById('attender_type');
        if (attenderType) {
            attenderType.addEventListener('change', (e) => this._handleAttenderTypeChange(e));
        }
        
        // Occupation change
        const occupation = document.querySelector('select[name="occupation"]');
        if (occupation) {
            occupation.addEventListener('change', (e) => this._handleOccupationChange(e));
        }
        
        // Action change (computer field)
        const action = document.getElementById('action') || document.querySelector('select[name="action"]');
        if (action) {
            action.addEventListener('change', (e) => this._handleActionChange(e));
        }
        
        // Form submission
        // (Handled in inline attendance.php instead)
        // const nfcForm = document.getElementById('nfcForm');
        // if (nfcForm) {
        //     nfcForm.addEventListener('submit', (e) => this._handleNFCSubmit(e));
        // }
        
        // const manualForm = document.getElementById('manualForm');
        // if (manualForm) {
        //     manualForm.addEventListener('submit', (e) => this._handleManualSubmit(e));
        // }
        
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => this._handleSearch(e));
        }
    }
    
    /**
     * Check device compatibility
     * @private
     */
    _checkDeviceCompatibility() {
        if (typeof Device !== 'undefined' && Device.isMobile()) {
            // On mobile, show NFC notice
            const nfcNotice = document.getElementById('nfcNotice');
            if (nfcNotice) {
                nfcNotice.classList.add('show');
            }
            
            // Check NFC support
            if (typeof NFC !== 'undefined') {
                const compat = NFC.checkCompatibility();
                if (!compat.supported) {
                    this._showMessage('⚠️ NFC not supported on this device. Use manual entry instead.', 'warning');
                }
            }
        }
    }
    
    /**
     * Switch between NFC and manual mode
     * @private
     */
    _switchMode(event) {
        const mode = event.currentTarget.getAttribute('data-mode');
        this.currentMode = mode;
        
        // Update UI
        document.querySelectorAll('.mode-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        event.currentTarget.classList.add('active');
        
        // Show/hide sections
        document.getElementById('nfc-section').classList.toggle('active', mode === 'nfc');
        document.getElementById('manual-section').classList.toggle('active', mode === 'manual');
        
        if (mode === 'nfc' && typeof NFC !== 'undefined') {
            this._checkNFCReady();
        }
    }
    
    /**
     * Handle attender type change
     * @private
     */
    _handleAttenderTypeChange(event) {
        const type = event.target.value;
        
        // Hide all fields
        document.getElementById('reg-box').classList.add('hidden');
        document.getElementById('faculty-box').classList.add('hidden');
        document.getElementById('id-box').classList.add('hidden');
        document.getElementById('phone-box').classList.add('hidden');
        document.getElementById('occupation-box').classList.add('hidden');
        document.getElementById('lecturer-category-box').classList.add('hidden');
        document.getElementById('national-id-box').classList.add('hidden');
        
        // Show relevant fields
        if (type === "Student") {
            document.getElementById('reg-box').classList.remove('hidden');
            document.getElementById('faculty-box').classList.remove('hidden');
        } else if (type === "Lecturer") {
            document.getElementById('lecturer-category-box').classList.remove('hidden');
            document.getElementById('national-id-box').classList.remove('hidden');
        } else if (type === "Visitor") {
            document.getElementById('id-box').classList.remove('hidden');
            document.getElementById('phone-box').classList.remove('hidden');
            document.getElementById('occupation-box').classList.remove('hidden');
        }
    }
    
    /**
     * Handle occupation change
     * @private
     */
    _handleOccupationChange(event) {
        const occupation = event.target.value;
        const otherInput = document.querySelector('input[name="occupation_other"]');
        
        if (otherInput) {
            if (occupation === "Other") {
                otherInput.classList.remove('hidden');
                otherInput.focus();
            } else {
                otherInput.classList.add('hidden');
                otherInput.value = '';
            }
        }
    }
    
    /**
     * Handle action change (show/hide computer field)
     * @private
     */
    _handleActionChange(event) {
        const action = event.target.value;
        const computerBox = document.getElementById('computer-box') || 
                           document.getElementById('computer-box-manual');
        
        if (computerBox) {
            if (action === "Computer Access") {
                computerBox.style.display = 'block';
                if (computerBox.querySelector('input')) {
                    computerBox.querySelector('input').focus();
                }
            } else {
                computerBox.style.display = 'none';
            }
        }
    }
    
    /**
     * Start NFC scanning
     */
    async startNFCScan() {
        if (typeof NFC === 'undefined') {
            this._showMessage('NFC library not loaded', 'error');
            return;
        }
        
        try {
            this._updateNFCStatus('🔍 Scanning... Tap NFC card now!', 'scanning');
            
            const nfcData = await NFC.quickScan();
            
            if (nfcData && nfcData.serialNumber) {
                this._updateNFCStatus('✅ Card detected! Looking up student...', 'success');
                await this._lookupStudent(nfcData.serialNumber);
            }
            
        } catch (error) {
            this._updateNFCStatus('❌ ' + error.message, 'error');
            console.error('NFC Scan Error:', error);
        }
    }
    
    /**
     * Lookup student by NFC UID
     * @private
     */
    async _lookupStudent(nfcUid) {
        try {
            const response = await fetch(this.options.apiUrl + 'nfc_lookup.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'nfc_uid=' + encodeURIComponent(nfcUid)
            });

            // Guard: parse text first so we can detect HTML errors
            const text = await response.text();
            let data = null;
            try {
                data = JSON.parse(text);
            } catch (err) {
                console.error('Expected JSON but got:', text);
                this._updateNFCStatus('❌ Lookup failed: Invalid server response', 'error');
                this._showMessage('Lookup failed: server returned invalid response', 'error');
                return;
            }
            
            if (data.success) {
                this.currentStudent = data.student;
                this._displayStudentInfo(data.student);
                this._updateNFCStatus('✅ Student found! Select action below.', 'success');
                
                // Set NFC UID in form
                const nfcUidField = document.getElementById('nfc_uid');
                if (nfcUidField) {
                    nfcUidField.value = nfcUid;
                }
                
                // Show form
                const nfcForm = document.getElementById('nfcForm');
                if (nfcForm) {
                    nfcForm.style.display = 'block';
                }
                
                // Update submit button text
                const submitBtn = document.getElementById('nfcSubmitBtn');
                if (submitBtn) {
                    submitBtn.textContent = data.is_checked_in ? 
                        '↩️ Check Out Student' : 
                        '✅ Check In Student';
                }
                
            } else {
                this._updateNFCStatus('❌ ' + data.message, 'error');
                this._showMessage(data.message, 'error');
            }
            
        } catch (error) {
            this._updateNFCStatus('❌ Lookup failed: ' + error.message, 'error');
            console.error('Student Lookup Error:', error);
        }
    }
    
    /**
     * Display student information
     * @private
     */
    _displayStudentInfo(student) {
        document.getElementById('studentName').textContent = student.full_name;
        document.getElementById('studentReg').textContent = student.reg_number;
        document.getElementById('studentFaculty').textContent = student.faculty;
        document.getElementById('studentCampus').textContent = student.campus;
        
        // Show student info box
        const studentInfo = document.getElementById('studentInfo');
        if (studentInfo) {
            studentInfo.style.display = 'block';
        }
    }
    
    /**
     * Handle NFC form submission
     * @private
     */
    _handleNFCSubmit(event) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        
        // Validate required fields
        const action = formData.get('action');
        if (!action) {
            this._showMessage('Please select an action', 'error');
            return;
        }
        
        // If computer access, require computer code
        if (action === 'Computer Access') {
            const computerCode = formData.get('computer_code');
            if (!computerCode || computerCode.trim() === '') {
                this._showMessage('Please enter computer code for computer access', 'error');
                return;
            }
        }
        
        // Submit form
        this.isCheckingIn = true;
        form.submit();
    }
    
    /**
     * Handle manual form submission
     * @private
     */
    _handleManualSubmit(event) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        
        // Validate required fields
        const attenderType = formData.get('attender_type');
        const fullName = formData.get('full_name');
        const action = formData.get('action');
        
        if (!attenderType || !fullName || !action) {
            this._showMessage('Please fill all required fields', 'error');
            return;
        }
        
        // Additional validation based on type
        if (attenderType === 'Student') {
            const regNumber = formData.get('reg_number');
            const faculty = formData.get('faculty');
            
            if (!regNumber || !faculty) {
                this._showMessage('Please fill student registration and faculty', 'error');
                return;
            }
        }
        
        // If computer access, require computer code
        if (action === 'Computer Access') {
            const computerCode = formData.get('computer_code');
            if (!computerCode || computerCode.trim() === '') {
                this._showMessage('Please enter computer code for computer access', 'error');
                return;
            }
        }
        
        // Submit form
        form.submit();
    }
    
    /**
     * Handle search input
     * @private
     */
    _handleSearch(event) {
        const searchTerm = event.target.value.toLowerCase();
        const rows = document.querySelectorAll('#studentsTable tr, #librariansTable tr, tbody tr');
        
        rows.forEach(row => {
            const rowText = row.textContent.toLowerCase();
            row.style.display = rowText.includes(searchTerm) ? '' : 'none';
        });
    }
    
    /**
     * Update NFC status display
     * @private
     */
    _updateNFCStatus(message, type = 'info') {
        const statusElement = document.getElementById('nfcStatus');
        if (!statusElement) return;
        
        statusElement.innerHTML = message;
        
        // Clear previous classes
        statusElement.classList.remove('status-scanning', 'status-success', 'status-error', 'status-info');
        
        // Add new class
        if (type === 'scanning') {
            statusElement.classList.add('status-scanning');
        } else if (type === 'success') {
            statusElement.classList.add('status-success');
        } else if (type === 'error') {
            statusElement.classList.add('status-error');
        } else {
            statusElement.classList.add('status-info');
        }
    }
    
    /**
     * Show message to user
     * @private
     */
    _showMessage(message, type = 'info') {
        // Create message element
        const messageDiv = document.createElement('div');
        messageDiv.className = `message message-${type}`;
        messageDiv.innerHTML = message;
        
        // Add to page
        const container = document.querySelector('.attendance-container, .lending-container, .returns-container');
        if (container) {
            container.insertBefore(messageDiv, container.firstChild);
            
            // Remove after 5 seconds
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.parentNode.removeChild(messageDiv);
                }
            }, 5000);
        } else {
            alert(message);
        }
    }
    
    /**
     * Check if NFC is ready
     * @private
     */
    _checkNFCReady() {
        if (typeof NFC !== 'undefined') {
            const compat = NFC.checkCompatibility();
            if (!compat.supported) {
                this._showMessage(compat.message, 'warning');
            }
        }
    }
    
    /**
     * Start auto-refresh for "Currently Inside" list
     * @private
     */
    _startAutoRefresh() {
        if (this.options.autoRefresh && !this.refreshTimer) {
            this.refreshTimer = setInterval(() => {
                this._refreshCurrentlyInside();
            }, this.options.refreshInterval);
        }
    }
    
    /**
     * Refresh "Currently Inside" list
     * @private
     */
    async _refreshCurrentlyInside() {
        // This would need to be implemented based on your specific needs
        // Could use AJAX to fetch updated list
        if (this.options.debug) {
            console.log('Refreshing currently inside list...');
        }
    }
    
    /**
     * Stop auto-refresh
     */
    stopAutoRefresh() {
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
            this.refreshTimer = null;
        }
    }
    
    /**
     * Get current student info
     */
    getCurrentStudent() {
        return this.currentStudent;
    }
    
    /**
     * Get current mode
     */
    getCurrentMode() {
        return this.currentMode;
    }
    
    /**
     * Set mode
     */
    setMode(mode) {
        if (mode === 'nfc' || mode === 'manual') {
            this.currentMode = mode;
            
            // Trigger UI update
            const btn = document.querySelector(`.mode-btn[data-mode="${mode}"]`);
            if (btn) {
                btn.click();
            }
        }
    }
    
    /**
     * Clean up
     */
    destroy() {
        this.stopAutoRefresh();
        
        if (this.nfcScanner) {
            this.nfcScanner.stopScanning();
        }
        
        // Remove event listeners
        // (In a real implementation, we'd keep track of bound events)
    }
}

/**
 * Global attendance system instance
 */
let Attendance = null;

/**
 * Initialize attendance system
 */
function initAttendanceSystem(options) {
    if (!Attendance) {
        Attendance = new AttendanceSystem(options);
    }
    return Attendance;
}

/**
 * Quick helper functions
 */
const AttendanceHelper = {
    // Quick NFC scan
    scanNFC: async function() {
        if (!Attendance) {
            await initAttendanceSystem();
        }
        return await Attendance.startNFCScan();
    },
    
    // Switch to manual mode
    switchToManual: function() {
        if (!Attendance) {
            initAttendanceSystem();
        }
        Attendance.setMode('manual');
    },
    
    // Switch to NFC mode
    switchToNFC: function() {
        if (!Attendance) {
            initAttendanceSystem();
        }
        Attendance.setMode('nfc');
    },
    
    // Show message
    showMessage: function(message, type = 'info') {
        if (Attendance) {
            Attendance._showMessage(message, type);
        } else {
            alert(message);
        }
    }
};

// Auto-initialize on pages with attendance features
document.addEventListener('DOMContentLoaded', function() {
    const hasAttendance = document.querySelector('.attendance-container, #nfc-section, #manual-section');
    const hasLending = document.querySelector('.lending-container');
    const hasReturns = document.querySelector('.returns-container');
    
    if (hasAttendance || hasLending || hasReturns) {
        initAttendanceSystem({
            debug: window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1'
        });
    }
});

// Export for Node.js/CommonJS
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { AttendanceSystem, Attendance, AttendanceHelper, initAttendanceSystem };
}

// Make available globally for browser
if (typeof window !== 'undefined') {
    window.AttendanceSystem = AttendanceSystem;
    window.Attendance = Attendance;
    window.AttendanceHelper = AttendanceHelper;
    window.initAttendanceSystem = initAttendanceSystem;
}