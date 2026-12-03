/**
 * MyCourtConnect Form Validation System
 * Provides real-time form validation with visual feedback
 */

class FormValidator {
    constructor() {
        this.validators = {
            required: (value) => value.trim() !== '',
            email: (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value),
            password: (value) => value.length >= 6,
            phone: (value) => /^[0-9+\-\s()]{10,}$/.test(value),
            nic: (value) => /^[0-9]{9}[vVxX]$|^[0-9]{12}$/.test(value),
            username: (value) => /^[a-zA-Z0-9_]{3,20}$/.test(value),
            name: (value) => /^[a-zA-Z\s]{2,50}$/.test(value),
            barNumber: (value) => /^[A-Z0-9]{3,20}$/.test(value),
            year: (value) => {
                const year = parseInt(value);
                const currentYear = new Date().getFullYear();
                return year >= 1950 && year <= currentYear;
            },
            confirmPassword: (value, originalValue) => value === originalValue,
            checkboxGroup: (value, selector) => {
                const checkboxes = document.querySelectorAll(selector);
                return Array.from(checkboxes).some(checkbox => checkbox.checked);
            }
        };
        
        this.errorMessages = {
            required: 'This field is required',
            email: 'Please enter a valid email address',
            password: 'Password must be at least 6 characters long',
            phone: 'Please enter a valid phone number',
            nic: 'Please enter a valid NIC number',
            username: 'Username must be 3-20 characters long and contain only letters, numbers, and underscores',
            name: 'Please enter a valid name (letters and spaces only)',
            barNumber: 'Please enter a valid bar membership number',
            year: 'Please enter a valid year',
            confirmPassword: 'Passwords do not match',
            checkboxGroup: 'Please select at least one option'
        };
        
        this.init();
    }
    
    init() {
        // Initialize validation on page load
        document.addEventListener('DOMContentLoaded', () => {
            this.setupFormValidation();
            this.setupPasswordStrength();
            this.setupRealTimeValidation();
        });
    }
    
    setupFormValidation() {
        const forms = document.querySelectorAll('form[data-validate="true"]');
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        });
    }
    
    setupRealTimeValidation() {
        const inputs = document.querySelectorAll('input[data-validate], select[data-validate]');
        inputs.forEach(input => {
            // Validate on blur (when user leaves field)
            input.addEventListener('blur', () => {
                this.validateField(input);
            });
            
            // Clear validation on focus (when user clicks back into field)
            input.addEventListener('focus', () => {
                this.clearFieldValidation(input);
            });
            
            // Real-time validation for certain field types
            if (input.type === 'email' || input.type === 'password' || input.hasAttribute('data-realtime')) {
                input.addEventListener('input', () => {
                    // Debounce validation to avoid excessive calls
                    clearTimeout(input.validationTimeout);
                    input.validationTimeout = setTimeout(() => {
                        this.validateField(input);
                    }, 300);
                });
            }
        });
    }
    
    setupPasswordStrength() {
        const passwordInputs = document.querySelectorAll('input[type="password"][data-strength="true"]');
        passwordInputs.forEach(input => {
            // Create password strength indicator
            const strengthIndicator = this.createPasswordStrengthIndicator();
            input.parentNode.appendChild(strengthIndicator);
            
            input.addEventListener('input', () => {
                this.updatePasswordStrength(input, strengthIndicator);
            });
        });
    }
    
    createPasswordStrengthIndicator() {
        const container = document.createElement('div');
        container.className = 'password-strength';
        container.innerHTML = '<div class="password-strength-bar"></div>';
        return container;
    }
    
    updatePasswordStrength(input, indicator) {
        const password = input.value;
        const strength = this.calculatePasswordStrength(password);
        
        indicator.className = `password-strength ${strength.level} ${password ? 'show' : ''}`;
    }
    
    calculatePasswordStrength(password) {
        let score = 0;
        
        // Length
        if (password.length >= 6) score++;
        if (password.length >= 8) score++;
        
        // Character variety
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^a-zA-Z0-9]/.test(password)) score++;
        
        if (score <= 2) return { level: 'weak', score };
        if (score <= 4) return { level: 'medium', score };
        return { level: 'strong', score };
    }
    
    validateForm(form) {
        let isValid = true;
        const inputs = form.querySelectorAll('input[data-validate], select[data-validate]');
        
        inputs.forEach(input => {
            if (!this.validateField(input)) {
                isValid = false;
            }
        });
        
        // Update submit button state
        const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitButton) {
            submitButton.disabled = !isValid;
        }
        
        return isValid;
    }
    
    validateField(input) {
        const rules = input.dataset.validate.split('|');
        const value = input.value;
        let isValid = true;
        let errorMessage = '';
        
        for (let rule of rules) {
            const [validationType, ...params] = rule.split(':');
            
            if (validationType === 'confirmPassword') {
                // Special handling for password confirmation
                const originalPasswordInput = document.querySelector(params[0] || 'input[name="password"]');
                const originalValue = originalPasswordInput ? originalPasswordInput.value : '';
                
                if (!this.validators[validationType](value, originalValue)) {
                    isValid = false;
                    errorMessage = this.errorMessages[validationType];
                    break;
                }
            } else if (this.validators[validationType]) {
                if (!this.validators[validationType](value)) {
                    isValid = false;
                    errorMessage = this.errorMessages[validationType];
                    break;
                }
            }
        }
        
        this.updateFieldValidation(input, isValid, errorMessage);
        return isValid;
    }
    
    updateFieldValidation(input, isValid, errorMessage = '') {
        const formGroup = input.closest('.form-group') || input.parentNode;
        const existingError = formGroup.querySelector('.error-message');
        
        // Remove existing validation classes
        input.classList.remove('is-valid', 'is-invalid');
        formGroup.classList.remove('valid', 'invalid');
        
        if (input.value.trim() === '') {
            // Empty field - neutral state
            return;
        }
        
        if (isValid) {
            // Valid field
            input.classList.add('is-valid');
            formGroup.classList.add('valid');
            
            // Remove error message
            if (existingError) {
                existingError.remove();
            }
        } else {
            // Invalid field
            input.classList.add('is-invalid');
            formGroup.classList.add('invalid');
            
            // Add or update error message
            if (existingError) {
                existingError.textContent = errorMessage;
            } else {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message show';
                errorDiv.textContent = errorMessage;
                formGroup.appendChild(errorDiv);
            }
        }
    }
    
    clearFieldValidation(input) {
        const formGroup = input.closest('.form-group') || input.parentNode;
        
        // Don't clear if field has value and is already validated
        if (input.value.trim() !== '') return;
        
        input.classList.remove('is-valid', 'is-invalid');
        formGroup.classList.remove('valid', 'invalid');
        
        const errorMessage = formGroup.querySelector('.error-message');
        if (errorMessage) {
            errorMessage.classList.remove('show');
            setTimeout(() => {
                if (errorMessage.parentNode) {
                    errorMessage.remove();
                }
            }, 300);
        }
    }
    
    // Public methods for manual validation
    addCustomValidator(name, validatorFunction, errorMessage) {
        this.validators[name] = validatorFunction;
        this.errorMessages[name] = errorMessage;
    }
    
    validateSingle(inputSelector) {
        const input = document.querySelector(inputSelector);
        if (input) {
            return this.validateField(input);
        }
        return false;
    }
    
    resetForm(formSelector) {
        const form = document.querySelector(formSelector);
        if (form) {
            const inputs = form.querySelectorAll('input, select');
            inputs.forEach(input => {
                input.classList.remove('is-valid', 'is-invalid');
                const formGroup = input.closest('.form-group') || input.parentNode;
                formGroup.classList.remove('valid', 'invalid');
                
                const errorMessage = formGroup.querySelector('.error-message');
                if (errorMessage) errorMessage.remove();
            });
        }
    }
}

// Initialize the validator
const formValidator = new FormValidator();

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = FormValidator;
}