/**
 * ============================================
 * FILE: assets/js/custom/auth/login.js
 * JavaScript untuk halaman Login SIGAJI
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Form validation (only on submit)
 * - Password toggle visibility
 * - Demo credentials click
 * - Loading state on submit
 * - Enter key navigation
 * - Auto-focus username
 * ============================================
 */

(function() {
    'use strict';
    
    // =============================================
    // ELEMENTS
    // =============================================
    var form = document.getElementById('loginForm');
    var btnLogin = document.getElementById('btnLogin');
    var usernameInput = document.getElementById('username');
    var passwordInput = document.getElementById('password');
    var usernameError = document.getElementById('usernameError');
    var passwordError = document.getElementById('passwordError');
    var togglePassword = document.getElementById('togglePassword');
    var toggleIcon = document.getElementById('toggleIcon');
    
    // =============================================
    // VALIDATION FUNCTIONS
    // =============================================
    
    /**
     * Show error for input field
     */
    function showError(input, errorElement, message) {
        input.classList.add('is-invalid');
        errorElement.querySelector('span').textContent = message;
        errorElement.classList.add('show');
    }
    
    /**
     * Hide error for input field
     */
    function hideError(input, errorElement) {
        input.classList.remove('is-invalid');
        errorElement.classList.remove('show');
    }
    
    /**
     * Clear all errors
     */
    function clearAllErrors() {
        hideError(usernameInput, usernameError);
        hideError(passwordInput, passwordError);
    }
    
    /**
     * Validate form - ONLY when submit button clicked
     */
    function validateForm() {
        var isValid = true;
        var firstInvalidField = null;
        
        // Clear previous errors
        clearAllErrors();
        
        // Validate Username
        var usernameValue = usernameInput.value.trim();
        
        if (!usernameValue) {
            showError(usernameInput, usernameError, 'Username tidak boleh kosong');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = usernameInput;
        } else if (usernameValue.length < 3) {
            showError(usernameInput, usernameError, 'Username minimal 3 karakter');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = usernameInput;
        } else if (usernameValue.length > 50) {
            showError(usernameInput, usernameError, 'Username maksimal 50 karakter');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = usernameInput;
        } else if (!/^[a-zA-Z0-9_]+$/.test(usernameValue)) {
            showError(usernameInput, usernameError, 'Username hanya boleh huruf, angka, dan underscore');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = usernameInput;
        }
        
        // Validate Password
        var passwordValue = passwordInput.value;
        
        if (!passwordValue) {
            showError(passwordInput, passwordError, 'Password tidak boleh kosong');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = passwordInput;
        } else if (passwordValue.length < 6) {
            showError(passwordInput, passwordError, 'Password minimal 6 karakter');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = passwordInput;
        }
        
        // Focus first invalid field
        if (firstInvalidField) {
            firstInvalidField.focus();
        }
        
        return isValid;
    }
    
    // =============================================
    // SETUP EVENT LISTENERS
    // =============================================
    function setupEventListeners() {
        // Clear error when user starts typing (only if there's already an error showing)
        usernameInput.addEventListener('input', function() {
            if (this.classList.contains('is-invalid')) {
                hideError(this, usernameError);
            }
        });
        
        passwordInput.addEventListener('input', function() {
            if (this.classList.contains('is-invalid')) {
                hideError(this, passwordError);
            }
        });
        
        // Toggle password visibility
        togglePassword.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        });
        
        // Form submission - ONLY validate when clicking submit button
        form.addEventListener('submit', function(e) {
            // Validate form
            if (!validateForm()) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            btnLogin.classList.add('loading');
            btnLogin.disabled = true;
        });
        
        // Demo credentials click
        var demoItems = document.querySelectorAll('.demo-item');
        demoItems.forEach(function(item) {
            item.addEventListener('click', function() {
                var username = this.dataset.username;
                var password = this.dataset.password;
                
                usernameInput.value = username;
                passwordInput.value = password;
                
                // Clear any errors
                clearAllErrors();
                
                // Visual feedback
                var self = this;
                this.style.backgroundColor = '#dbeafe';
                setTimeout(function() {
                    self.style.backgroundColor = '';
                }, 200);
                
                usernameInput.focus();
            });
        });
        
        // Enter key navigation
        usernameInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                passwordInput.focus();
            }
        });
        
        console.log('✓ Event listeners setup');
    }
    
    // =============================================
    // INITIALIZE
    // =============================================
    function initPage() {
        console.log('=== SIGAJI Login v2.0 INITIALIZED ===');
        
        // Setup event listeners
        setupEventListeners();
        
        // Auto-focus username on page load
        if (!usernameInput.value) {
            usernameInput.focus();
        }
        
        console.log('✅ SIGAJI Login Page Ready');
    }
    
    // =============================================
    // DOM READY
    // =============================================
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPage);
    } else {
        initPage();
    }
    
})();