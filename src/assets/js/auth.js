/**
 * Tick'n Go - Authentication JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    // Login form handler
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }

    // Register form handler
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
    }
});

/**
 * Handle login form submission
 */
async function handleLogin(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const errorDiv = document.getElementById('loginError');
    
    // Get form data
    const email = form.querySelector('#email').value.trim();
    const password = form.querySelector('#password').value;
    
    // Validate
    if (!email || !password) {
        showFormError(errorDiv, 'Please fill in all fields');
        return;
    }
    
    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;"></span> Logging in...';
    
    try {
        const response = await apiFetch('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
        });
        const urlParams = new URLSearchParams(window.location.search);
        let redirect = urlParams.get('redirect');

        // Always send EO to EO dashboard
        if (response.user.role === 'eo') {
            redirect = '/eo';
        } else if (!redirect) {
            redirect = response.user.role === 'admin' ? '/admin' : '/dashboard';
        }

        window.location.href = redirect;
    } catch (error) {
        showFormError(errorDiv, error.message);
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Login';
    }
}

/**
 * Handle register form submission
 */
async function handleRegister(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const errorDiv = document.getElementById('registerError');
    
    // Check for role selection
    const roleSelect = form.querySelector('#role');
    const isEO = roleSelect && roleSelect.value === 'eo';
    
    // Build FormData object (for file uploads if EO)
    let formData;
    let requestBody;
    let contentType = 'application/json';
    
    if (isEO && form.querySelector('#eo_profile_doc').files.length > 0) {
        // Use FormData for multipart/form-data
        formData = new FormData(form);
        formData.delete('confirmPassword'); // Remove confirmPassword
        requestBody = formData;
        contentType = null; // Let browser set it with boundary
    } else {
        // Use JSON for regular registration
        formData = {
            email: form.querySelector('#email').value.trim(),
            password: form.querySelector('#password').value,
            confirmPassword: form.querySelector('#confirmPassword').value,
            full_name: form.querySelector('#full_name').value.trim(),
            nik: form.querySelector('#nik').value.trim(),
            phone_number: form.querySelector('#phone_number').value.trim(),
        };
        
        if (roleSelect) {
            formData.role = roleSelect.value;
        }
        
        delete formData.confirmPassword;
        requestBody = JSON.stringify(formData);
    }
    
    // Get values for validation
    const email = form.querySelector('#email').value.trim();
    const password = form.querySelector('#password').value;
    const confirmPassword = form.querySelector('#confirmPassword').value;
    const fullName = form.querySelector('#full_name').value.trim();
    const nik = form.querySelector('#nik').value.trim();
    const phoneNumber = form.querySelector('#phone_number').value.trim();
    
    // Validate
    if (!email || !password || !fullName || !nik || !phoneNumber) {
        showFormError(errorDiv, 'Please fill in all fields');
        return;
    }
    
    if (password !== confirmPassword) {
        showFormError(errorDiv, 'Passwords do not match');
        return;
    }
    
    if (password.length < 6) {
        showFormError(errorDiv, 'Password must be at least 6 characters');
        return;
    }
    
    if (!/^\d{16}$/.test(nik)) {
        showFormError(errorDiv, 'NIK must be exactly 16 digits');
        return;
    }
    
    // Validate EO documents if EO registration
    if (isEO) {
        const eoProfileDoc = form.querySelector('#eo_profile_doc');
        const ktpDoc = form.querySelector('#ktp_doc');
        
        if (!eoProfileDoc.files.length || !ktpDoc.files.length) {
            showFormError(errorDiv, 'Please upload both EO Profile Document and KTP');
            return;
        }
        
        // Validate file sizes
        if (eoProfileDoc.files[0].size > 5 * 1024 * 1024) {
            showFormError(errorDiv, 'EO Profile Document must be less than 5MB');
            return;
        }
        if (ktpDoc.files[0].size > 5 * 1024 * 1024) {
            showFormError(errorDiv, 'KTP document must be less than 5MB');
            return;
        }
    }
    
    // Remove confirmPassword before sending
    delete formData.confirmPassword;
    
    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;"></span> Creating account...';
    
    try {
        const fetchOptions = {
            method: 'POST',
            body: requestBody,
        };
        
        // Only set Content-Type for JSON
        if (contentType) {
            fetchOptions.headers = { 'Content-Type': contentType };
        }
        
        const response = await fetch('/api/auth/register', fetchOptions);
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.error || 'Registration failed');
        }
        
        // CHANGED: pending EO => notify + redirect to login
        if (data.pending_verification) {
            if (typeof showNotification === 'function') {
                showNotification(data.message || 'EO registration submitted. Please wait for admin approval.', 'info');
            } else {
                alert(data.message || 'EO registration submitted. Please wait for admin approval.');
            }
            setTimeout(() => {
                window.location.href = '/login';
            }, 1200);
            return;
        }
        
        // Redirect based on role
        if (data.user.role === 'eo') {
            window.location.href = '/eo';
        } else {
            window.location.href = '/dashboard';
        }
    } catch (error) {
        showFormError(errorDiv, error.message);
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-user-plus"></i> Create Account';
    }
}

/**
 * Show form error message
 */
function showFormError(errorDiv, message) {
    if (errorDiv) {
        errorDiv.textContent = message;
        errorDiv.classList.remove('hidden');
    }
}