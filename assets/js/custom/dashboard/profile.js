/**
 * Dashboard Profile JavaScript
 * Path: assets/js/custom/dashboard/profile.js
 */

(function() {
    'use strict';

    // =============================================
    // CONFIGURATION
    // =============================================
    const CONFIG = {
        maxFileSize: 2097152, // 2MB in bytes
        allowedFileTypes: ['image/jpeg', 'image/jpg', 'image/png'],
        minPasswordLength: 6,
        alertAutoDismiss: 5000 // 5 seconds
    };

    // =============================================
    // UTILITY FUNCTIONS
    // =============================================

    /**
     * Get element by ID safely
     */
    function getElement(id) {
        return document.getElementById(id);
    }

    /**
     * Show alert message
     */
    function showAlert(message, type) {
        type = type || 'danger';
        alert(message);
    }

    /**
     * Add loading state to button
     */
    function setButtonLoading(button, loading) {
        if (!button) return;
        
        if (loading) {
            button.classList.add('loading');
            button.disabled = true;
        } else {
            button.classList.remove('loading');
            button.disabled = false;
        }
    }

    // =============================================
    // PASSWORD FUNCTIONS
    // =============================================

    /**
     * Toggle Password Visibility
     */
    function togglePassword(fieldId) {
        var field = getElement(fieldId);
        var icon = getElement('icon-' + fieldId);
        
        if (!field || !icon) return;
        
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    /**
     * Check Password Match (realtime)
     */
    function checkPasswordMatch() {
        var password = getElement('password');
        var confirmPassword = getElement('confirm_password');
        var matchDiv = getElement('passwordMatch');
        
        if (!password || !confirmPassword || !matchDiv) return;
        
        var passValue = password.value;
        var confirmValue = confirmPassword.value;
        
        if (!confirmValue) {
            matchDiv.innerHTML = '';
            return;
        }
        
        if (passValue === confirmValue) {
            matchDiv.innerHTML = '<small style="color:#28a745;"><i class="fas fa-check-circle"></i> Password cocok</small>';
        } else {
            matchDiv.innerHTML = '<small style="color:#dc3545;"><i class="fas fa-times-circle"></i> Password tidak cocok</small>';
        }
    }

    /**
     * Validate password strength
     */
    function validatePasswordStrength(password) {
        if (password.length < CONFIG.minPasswordLength) {
            return {
                valid: false,
                message: 'Password minimal ' + CONFIG.minPasswordLength + ' karakter'
            };
        }
        return { valid: true };
    }

    // =============================================
    // FILE UPLOAD FUNCTIONS
    // =============================================

    /**
     * Update File Label and Preview
     */
    function updateFileLabel(input) {
        var label = getElement('fotoLabel');
        
        if (!input.files || !input.files[0]) return;
        
        var file = input.files[0];
        
        // Update label
        if (label) {
            label.textContent = file.name;
        }
        
        // Validate file type
        if (CONFIG.allowedFileTypes.indexOf(file.type) === -1) {
            showAlert('Format file tidak didukung! Gunakan JPG, JPEG, atau PNG.');
            resetFileInput(input);
            return;
        }
        
        // Validate size
        if (file.size > CONFIG.maxFileSize) {
            showAlert('Ukuran file terlalu besar! Maksimal 2MB.');
            resetFileInput(input);
            return;
        }
        
        // Show preview
        showImagePreview(file);
    }

    /**
     * Show image preview
     */
    function showImagePreview(file) {
        var previewContainer = getElement('previewContainer');
        var previewImage = getElement('previewImage');
        
        if (!previewContainer || !previewImage) return;
        
        var reader = new FileReader();
        reader.onload = function(e) {
            previewContainer.style.display = 'flex';
            previewImage.src = e.target.result;
        };
        reader.onerror = function() {
            showAlert('Gagal membaca file gambar.');
        };
        reader.readAsDataURL(file);
    }

    /**
     * Reset file input
     */
    function resetFileInput(input) {
        var label = getElement('fotoLabel');
        
        if (input) input.value = '';
        if (label) label.textContent = 'Pilih foto...';
    }

    /**
     * Remove Preview
     */
    function removePreview() {
        var fileInput = getElement('foto');
        var previewContainer = getElement('previewContainer');
        
        resetFileInput(fileInput);
        
        if (previewContainer) {
            previewContainer.style.display = 'none';
        }
    }

    // =============================================
    // FORM VALIDATION
    // =============================================

    /**
     * Validate Form before submit
     */
    function validateForm() {
        var password = getElement('password');
        var currentPassword = getElement('current_password');
        var confirmPassword = getElement('confirm_password');
        
        if (!password || !currentPassword || !confirmPassword) {
            return confirm('Simpan perubahan profil?');
        }
        
        var passValue = password.value;
        var currentValue = currentPassword.value;
        var confirmValue = confirmPassword.value;

        // Jika mengisi password baru, wajib isi password lama
        if (passValue && !currentValue) {
            showAlert('Password lama wajib diisi jika ingin mengubah password!');
            currentPassword.focus();
            return false;
        }

        // Validasi konfirmasi password
        if (passValue && passValue !== confirmValue) {
            showAlert('Konfirmasi password tidak sesuai!');
            confirmPassword.focus();
            return false;
        }

        // Validasi panjang password
        var strengthCheck = validatePasswordStrength(passValue);
        if (passValue && !strengthCheck.valid) {
            showAlert(strengthCheck.message);
            password.focus();
            return false;
        }
        
        return confirm('Simpan perubahan profil?');
    }

    /**
     * Validate required fields
     */
    function validateRequiredFields() {
        var requiredFields = document.querySelectorAll('[required]');
        var isValid = true;
        
        requiredFields.forEach(function(field) {
            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                isValid = false;
            } else {
                field.classList.remove('is-invalid');
            }
        });
        
        return isValid;
    }

    // =============================================
    // ALERT FUNCTIONS
    // =============================================

    /**
     * Auto dismiss alerts
     */
    function initAlertAutoDismiss() {
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(function(alert) {
                fadeOutAndRemove(alert);
            });
        }, CONFIG.alertAutoDismiss);
    }

    /**
     * Fade out and remove element
     */
    function fadeOutAndRemove(element) {
        if (!element) return;
        
        element.style.transition = 'opacity 0.5s';
        element.style.opacity = '0';
        
        setTimeout(function() {
            if (element.parentNode) {
                element.parentNode.removeChild(element);
            }
        }, 500);
    }

    /**
     * Manual dismiss alert
     */
    function dismissAlert(button) {
        var alert = button.closest('.alert');
        if (alert) {
            fadeOutAndRemove(alert);
        }
    }

    // =============================================
    // EVENT LISTENERS
    // =============================================

    /**
     * Initialize all event listeners
     */
    function initEventListeners() {
        // Password match listener
        var confirmPasswordField = getElement('confirm_password');
        var passwordField = getElement('password');
        
        if (confirmPasswordField) {
            confirmPasswordField.addEventListener('input', checkPasswordMatch);
        }
        if (passwordField) {
            passwordField.addEventListener('input', checkPasswordMatch);
        }
        
        // File input change listener
        var fotoInput = getElement('foto');
        if (fotoInput) {
            fotoInput.addEventListener('change', function() {
                updateFileLabel(this);
            });
        }
        
        // Close button listeners for alerts
        document.querySelectorAll('.alert .close').forEach(function(button) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                dismissAlert(this);
            });
        });
        
        // Form submit listener
        var form = getElement('formProfile');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (!validateRequiredFields()) {
                    e.preventDefault();
                    showAlert('Mohon lengkapi semua field yang wajib diisi!');
                    return false;
                }
            });
        }
        
        // Input validation on blur
        document.querySelectorAll('.form-control').forEach(function(input) {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.classList.add('is-invalid');
                } else {
                    this.classList.remove('is-invalid');
                }
            });
            
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
            });
        });
    }

    // =============================================
    // INITIALIZATION
    // =============================================

    /**
     * Initialize Profile Page
     */
    function initProfile() {
        console.log('=== Profile Form Initializing ===');
        
        // Initialize event listeners
        initEventListeners();
        
        // Initialize alert auto dismiss
        initAlertAutoDismiss();
        
        console.log('✅ Profile page initialized successfully!');
    }

    // =============================================
    // EXPORT / GLOBAL ACCESS
    // =============================================

    // Make functions available globally
    window.ProfilePage = {
        init: initProfile,
        togglePassword: togglePassword,
        updateFileLabel: updateFileLabel,
        removePreview: removePreview,
        validateForm: validateForm,
        checkPasswordMatch: checkPasswordMatch
    };

    // Backward compatibility - expose functions globally
    window.togglePassword = togglePassword;
    window.updateFileLabel = updateFileLabel;
    window.removePreview = removePreview;
    window.validateForm = validateForm;
    window.checkPasswordMatch = checkPasswordMatch;

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfile);
    } else {
        initProfile();
    }

    // jQuery fallback (if available)
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function($) {
            // Custom file input with jQuery
            $('.custom-file-input').on('change', function() {
                var fileName = $(this).val().split('\\').pop();
                $(this).next('.custom-file-label').html(fileName || 'Pilih foto...');
            });
        });
    }

})();