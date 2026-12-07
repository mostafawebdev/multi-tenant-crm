@csrf
@if ($lead->exists)
    @method('patch')
@endif

<div class="grid-2">
    <div class="field">
        <label for="name">Name</label>
        <input type="text" name="name" id="name" value="{{ old('name', $lead->name) }}" required>
    </div>
    <div class="field">
        <label for="company">Company</label>
        <input type="text" name="company" id="company" value="{{ old('company', $lead->company) }}">
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email', $lead->email) }}">
    </div>
    <div class="field">
        <label for="phone">Phone</label>
        <input type="text" name="phone" id="phone" value="{{ old('phone', $lead->phone) }}">
    </div>
    <div class="field">
        <label for="source">Source</label>
        <input type="text" name="source" id="source" value="{{ old('source', $lead->source) }}" placeholder="referral, website, cold call">
    </div>
    <div class="field">
        <label for="value">Value (EGP)</label>
        <input type="number" name="value" id="value" min="0" step="1"
               value="{{ old('value', $lead->exists ? intdiv($lead->value_cents, 100) : '') }}">
    </div>
    <div class="field">
        <label for="pipeline_stage_id">Stage</label>
        <select name="pipeline_stage_id" id="pipeline_stage_id">
            @foreach ($stages as $stage)
                <option value="{{ $stage->id }}" @selected((int) old('pipeline_stage_id', $lead->pipeline_stage_id) === $stage->id)>
                    {{ $stage->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="owner_id">Owner</label>
        <select name="owner_id" id="owner_id">
            <option value="">Unassigned</option>
            @foreach ($owners as $owner)
                <option value="{{ $owner->id }}" @selected((int) old('owner_id', $lead->owner_id) === $owner->id)>
                    {{ $owner->name }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="field">
    <label for="notes">Notes</label>
    <textarea name="notes" id="notes" rows="3">{{ old('notes', $lead->notes) }}</textarea>
</div>

<button class="btn" type="submit">{{ $lead->exists ? 'Save changes' : 'Create lead' }}</button>
