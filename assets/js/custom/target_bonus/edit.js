/**
 * ============================================
 * FILE: assets/js/custom/target_bonus/edit.js
 * JavaScript untuk halaman Edit Target Bonus
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Money format input (Indonesian style)
 * - Live preview update
 * - Form submit handler (remove dots)
 * - Initial preview on load
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var TARGET_BONUS_EDIT_CONFIG = {
    baseUrl: '',
    targetId: 0
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setTargetBonusEditConfig(config) {
    TARGET_BONUS_EDIT_CONFIG = Object.assign(TARGET_BONUS_EDIT_CONFIG, config);
}

// ============================================
// FORMAT NUMBER (Indonesian style)
// ============================================
function formatNumber(value) {
    if (!value) return '0';
    return value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// ============================================
// UNFORMAT NUMBER (remove dots)
// ============================================
function unformatNumber(value) {
    if (!value) return '';
    return value.toString().replace(/\./g, '');
}

// ============================================
// ESCAPE HTML
// ============================================
function escapeHtml(text) {
    if (!text) return '';
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// ============================================
// SETUP MONEY FORMAT INPUT
// ============================================
function setupMoneyFormat($) {
    $('.money-format').on('input', function() {
        var value = $(this).val().replace(/\D/g, '');
        $(this).val(formatNumber(value));
        updatePreview($);
    });
    
    console.log('✓ Money format setup');
}

// ============================================
// SETUP INPUT CHANGE HANDLER
// ============================================
function setupInputChange($) {
    $('input').on('input change', function() {
        updatePreview($);
    });
    
    console.log('✓ Input change handler setup');
}

// ============================================
// SETUP FORM SUBMIT
// ============================================
function setupFormSubmit($) {
    $('form').on('submit', function() {
        // Remove dots from money fields before submit
        $('.money-format').each(function() {
            $(this).val(unformatNumber($(this).val()));
        });
    });
    
    console.log('✓ Form submit handler setup');
}

// ============================================
// UPDATE PREVIEW
// ============================================
function updatePreview($) {
    var nama = escapeHtml($('#nama_target').val()) || '-';
    var omsetMin = $('#omset_min').val() || '0';
    var omsetMax = $('#omset_max').val() || 'Tidak terbatas';
    var bonus = $('#bonus').val() || '0';
    var target = $('#target_harian').val() || '0';
    var status = $('#is_active').is(':checked') ? 
        '<span class="badge badge-success">Aktif</span>' : 
        '<span class="badge badge-secondary">Nonaktif</span>';

    var html = '<div class="row">' +
        '<div class="col-md-6">' +
            '<p class="mb-2"><strong>Nama Target:</strong> ' + nama + '</p>' +
            '<p class="mb-2"><strong>Range Omset:</strong> Rp ' + omsetMin + ' - ' + 
            (omsetMax !== 'Tidak terbatas' ? 'Rp ' + omsetMax : omsetMax) + '</p>' +
        '</div>' +
        '<div class="col-md-6">' +
            '<p class="mb-2"><strong>Bonus:</strong> <span class="text-success">Rp ' + bonus + '</span></p>' +
            '<p class="mb-2"><strong>Target Harian:</strong> ' + target + ' pcs</p>' +
            '<p class="mb-0"><strong>Status:</strong> ' + status + '</p>' +
        '</div>' +
    '</div>';

    $('#preview_content').html(html);
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Target Bonus Edit v2.0 INITIALIZED ===');
    
    // Setup all handlers
    setupMoneyFormat($);
    setupInputChange($);
    setupFormSubmit($);
    
    // Initial preview (important for edit page)
    updatePreview($);
    
    console.log('✓ All handlers initialized');
}

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForjQuery() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForjQuery, 100);
        return;
    }
    
    jQuery(document).ready(initPage);
})();