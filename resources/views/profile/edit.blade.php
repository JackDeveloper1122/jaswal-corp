@extends($layout . '.layouts.app')

@section('content')
    <style>
        .profile-photo-wrap {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            border: 3px solid #eef4ff;
        }

        .profile-photo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-photo-actions .text-muted {
            font-size: 0.8rem;
        }

        @media (max-width: 575.98px) {
            .profile-photo-section {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Profile Photo -->
    <div class="jc-card shadow-sm border-0 mb-4">
        <div class="card-header bg-white p-4">
            <h5 class="mb-0 fw-bold" style="color: #0d1b44;">Profile Photo</h5>
        </div>
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-4 profile-photo-section">
                <div class="profile-photo-wrap">
                    <img src="{{ auth()->user()->profile_photo_url }}" alt="Profile photo" id="profilePhotoPreview">
                </div>
                <div class="profile-photo-actions">
                    <input type="file" id="profilePhotoInput" accept="image/png,image/jpeg,image/webp" class="d-none">
                    <button type="button" class="btn btn-sm fw-bold px-3" id="profilePhotoBtn"
                        style="background-color: #eef4ff; color: #3b5998; border: 1px solid #d0dfff;">
                        <i class="fa-solid fa-camera me-1"></i> Upload New Photo
                    </button>
                    <div class="text-muted mt-2">JPG, PNG, or WEBP. Max 2MB.</div>
                    <div class="small fw-semibold mt-1 d-none" id="profilePhotoStatus"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Details -->
    <div class="jc-card shadow-sm border-0 mb-4">
        <div class="card-header bg-white p-4">
            <h5 class="mb-0 fw-bold" style="color: #0d1b44;">Profile Details</h5>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('profile.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase text-muted">Full Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', auth()->user()->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase text-muted">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', auth()->user()->email) }}" required>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn fw-bold px-4" style="background-color: #001867; color: white; border: none;">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="jc-card shadow-sm border-0">
        <div class="card-header bg-white p-4">
            <h5 class="mb-0 fw-bold" style="color: #0d1b44;">Change Password</h5>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('profile.password.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-uppercase text-muted">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-uppercase text-muted">New Password</label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-uppercase text-muted">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn fw-bold px-4" style="background-color: #001867; color: white; border: none;">
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const input = document.getElementById('profilePhotoInput');
            const btn = document.getElementById('profilePhotoBtn');
            const preview = document.getElementById('profilePhotoPreview');
            const status = document.getElementById('profilePhotoStatus');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            btn.addEventListener('click', function () {
                input.click();
            });

            input.addEventListener('change', function () {
                const file = input.files[0];
                if (!file) return;

                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(file);

                status.textContent = 'Uploading...';
                status.classList.remove('d-none', 'text-success', 'text-danger');

                const formData = new FormData();
                formData.append('photo', file);

                fetch("{{ route('profile.photo.update') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data.success) {
                            status.textContent = 'Photo updated!';
                            status.classList.add('text-success');
                            document.querySelectorAll('.user-profile img, .jc-sidebar-pro__user img').forEach(function (img) {
                                img.src = data.photo_url;
                            });
                            preview.src = data.photo_url;
                        } else {
                            status.textContent = data.message || 'Upload failed.';
                            status.classList.add('text-danger');
                        }
                    })
                    .catch(function () {
                        status.textContent = 'Upload failed. Please try again.';
                        status.classList.add('text-danger');
                    });
            });
        })();
    </script>
@endsection
