/**
 * ============================================
 * FILE: assets/js/custom/templates/header.js
 * JavaScript untuk Template Header SIGAJI
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Live Clock (Update setiap detik)
 * - Logout confirmation with SweetAlert2
 * ============================================
 */

// ============================================
// LIVE CLOCK FUNCTION
// ============================================
function updateClock() {
    var now = new Date();
    
    // Format tanggal: 23 Dec 2025
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var day = now.getDate();
    var month = months[now.getMonth()];
    var year = now.getFullYear();
    
    // Format jam: 21:15
    var hours = now.getHours().toString().padStart(2, '0');
    var minutes = now.getMinutes().toString().padStart(2, '0');
    
    // Gabungkan
    var timeString = day + ' ' + month + ' ' + year + ', ' + hours + ':' + minutes;
    
    var liveTimeEl = document.getElementById('live-time');
    if (liveTimeEl) {
        liveTimeEl.textContent = timeString;
    }
}

// ============================================
// CONFIRM LOGOUT FUNCTION
// ============================================
function confirmLogout() {
    // Try SweetAlert2 first
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Logout?',
            text: "Yakin ingin keluar dari sistem?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Logout',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = SIGAJI_CONFIG.logoutUrl;
            }
        });
    } else {
        // Fallback to confirm
        if (confirm('Yakin ingin keluar dari sistem?')) {
            window.location.href = SIGAJI_CONFIG.logoutUrl;
        }
    }
}

// Make confirmLogout available globally
window.confirmLogout = confirmLogout;

// ============================================
// INITIALIZE HEADER
// ============================================
function initHeader() {
    console.log('=== SIGAJI Header v2.0 INITIALIZED ===');
    
    // Start live clock
    updateClock();
    setInterval(updateClock, 1000);
    
    console.log('✓ Live clock started');
}

// ============================================
// DOM READY - Initialize
// ============================================
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHeader);
} else {
    initHeader();
}