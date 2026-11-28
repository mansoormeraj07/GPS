{{-- Company detail fields, shared by "Register company" and "Edit company". $company may be null. --}}
@php $c = $company ?? null; @endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="form-label">Company name *</label>
        <input id="name" name="name" value="{{ old('name', $c?->name) }}" required maxlength="120" class="form-input" @error('name') aria-invalid="true" @enderror>
        @error('name') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-input">
            @foreach (\App\Enums\CompanyStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected(old('status', $c?->status?->value ?? 'trial') === $case->value)>{{ $case->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="timezone" class="form-label">Time zone</label>
        <input id="timezone" name="timezone" value="{{ old('timezone', $c?->timezone ?? 'Asia/Dubai') }}" class="form-input" @error('timezone') aria-invalid="true" @enderror>
        <p class="form-hint">For example Asia/Dubai, Asia/Riyadh, Europe/London</p>
        @error('timezone') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="max_vehicles" class="form-label">Vehicle limit</label>
        <input id="max_vehicles" name="max_vehicles" type="number" min="1" value="{{ old('max_vehicles', $c?->max_vehicles ?? 3) }}" class="form-input">
        <p class="form-hint">Set automatically when you give the company a subscription plan.</p>
        @error('max_vehicles') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="max_users" class="form-label">User limit</label>
        <input id="max_users" name="max_users" type="number" min="1" value="{{ old('max_users', $c?->max_users ?? 2) }}" class="form-input">
        <p class="form-hint">Set automatically by the subscription, too.</p>
        @error('max_users') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="contact_name" class="form-label">Contact person</label>
        <input id="contact_name" name="contact_name" value="{{ old('contact_name', $c?->contact_name) }}" class="form-input">
    </div>

    <div>
        <label for="contact_phone" class="form-label">Contact phone</label>
        <input id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $c?->contact_phone) }}" class="form-input">
    </div>

    <div class="sm:col-span-2">
        <label for="contact_email" class="form-label">Contact email</label>
        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $c?->contact_email) }}" class="form-input" @error('contact_email') aria-invalid="true" @enderror>
        @error('contact_email') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>
