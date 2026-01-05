<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-header">
                <a href="/" class="logo">Tick'n Go</a>
                <p>Create your account to start booking tickets.</p>
            </div>

            <div class="auth-form">
                <div id="registerError" class="alert alert-error hidden"></div>
                
                <form id="registerForm">
                    <div class="form-group">
                        <label class="form-label" for="full_name">Full Name (as per ID)</label>
                        <input type="text" id="full_name" name="full_name" class="form-input" placeholder="Enter your full name" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="nik">NIK (16 digits)</label>
                        <input type="text" id="nik" name="nik" class="form-input" placeholder="Enter your 16-digit NIK" maxlength="16" pattern="\d{16}" required>
                        <small class="text-muted">Your NIK is encrypted and used for verification.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone_number">Phone Number</label>
                        <input type="tel" id="phone_number" name="phone_number" class="form-input" placeholder="e.g., 081234567890" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="role">Account Type</label>
                        <select id="role" name="role" class="form-input form-select" onchange="toggleEOFields()">
                            <option value="user">Regular User (Buy Tickets)</option>
                            <option value="eo">Event Organizer (Sell Tickets)</option>
                        </select>
                        <small class="text-muted">Event Organizers can create and manage events.</small>
                    </div>
                    <!-- EO Document Upload Fields (Hidden by default) -->
                    <div id="eoDocumentFields" style="display: none;">
                        <div class="alert alert-info" style="margin-bottom: 16px;">
                            <i class="fas fa-info-circle"></i> <strong>Event Organizer Registration:</strong> Please upload the required documents. Your account will be pending admin approval.
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="eo_profile_doc">EO Profile Document (PDF) *</label>
                            <input type="file" id="eo_profile_doc" name="eo_profile_doc" class="form-input" accept=".pdf" required>
                            <small class="text-muted">Max file size: 5MB</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="ktp_doc">KTP of EO Owner (PDF/JPG/PNG) *</label>
                            <input type="file" id="ktp_doc" name="ktp_doc" class="form-input" accept=".pdf,.jpg,.jpeg,.png" required>
                            <small class="text-muted">Max file size: 5MB</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-input" placeholder="Min. 6 characters" minlength="6" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirmPassword">Confirm Password</label>
                        <input type="password" id="confirmPassword" name="confirmPassword" class="form-input" placeholder="Re-enter your password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Already have an account? <a href="/login">Login here</a></p>
                </div>
            </div>

            <div style="text-align: center; margin-top: 24px;">
                <a href="/" class="btn btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <script>
        function toggleEOFields() {
            const roleSelect = document.getElementById('role');
            const eoFields = document.getElementById('eoDocumentFields');
            const eoProfileDoc = document.getElementById('eo_profile_doc');
            const ktpDoc = document.getElementById('ktp_doc');
            
            if (roleSelect.value === 'eo') {
                eoFields.style.display = 'block';
                eoProfileDoc.setAttribute('required', 'required');
                ktpDoc.setAttribute('required', 'required');
            } else {
                eoFields.style.display = 'none';
                eoProfileDoc.removeAttribute('required');
                ktpDoc.removeAttribute('required');
            }
        }
    </script>
    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/auth.js"></script>
</body>
</html>