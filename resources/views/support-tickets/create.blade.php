@extends($layout)

@section('title', 'New Inquiry')
@section('activeNav', 'inquiries')
@include('support-tickets.styles')

@section('content')
    <div class="support-page support-page-customer">
        <header class="support-header">
            <div>
                <h1 class="support-title">Submit an inquiry</h1>
                <div class="support-subtitle">A receptionist at the selected branch will review your request.</div>
            </div>
            <a class="support-button support-button-secondary" href="{{ route($routePrefix.'.index') }}">Back to inquiries</a>
        </header>

        @if ($errors->any())
            <div class="support-error-box" role="alert">
                Please correct the highlighted fields and try again.
            </div>
        @endif

        <section class="support-panel">
            <form method="POST" action="{{ route($routePrefix.'.store') }}">
                @csrf
                <div class="support-form-grid">
                    <div class="support-field">
                        <label for="subject">Subject</label>
                        <input class="support-input" id="subject" name="subject" value="{{ old('subject') }}" maxlength="255" required>
                        @error('subject') <span class="support-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="support-field">
                        <label for="category">Category</label>
                        <select id="category" name="category" required>
                            <option value="">Select a category</option>
                            @foreach (\App\Models\SupportTicket::CATEGORIES as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('category') <span class="support-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="support-field">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id" required>
                            <option value="">Select a branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        @error('branch_id') <span class="support-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="support-field">
                        <label for="property_id">Related property <span class="support-muted">(optional)</span></label>
                        <select id="property_id" name="property_id">
                            <option value="">No property reference</option>
                            @foreach ($properties as $property)
                                <option value="{{ $property->id }}" @selected(old('property_id') == $property->id)>
                                    {{ $property->title }}{{ $property->branch ? ' — '.$property->branch->name : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('property_id') <span class="support-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="support-field">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority" required>
                            @foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('priority') <span class="support-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="support-field support-field-full">
                        <label for="description">Describe your inquiry</label>
                        <textarea id="description" name="description" maxlength="10000" required>{{ old('description') }}</textarea>
                        @error('description') <span class="support-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div style="margin-top: 18px;">
                    <button class="support-button" type="submit">Submit inquiry</button>
                </div>
            </form>
        </section>
    </div>
@endsection
