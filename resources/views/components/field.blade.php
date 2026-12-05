@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => [], 'required' => false, 'hint' => null, 'placeholder' => null])
<div {{ $attributes }}>
    <label class="label" for="{{ $name }}">{{ $label }}@if($required)<span class="text-red-500"> *</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" placeholder="{{ $placeholder }}" class="input" @required($required)>{{ old($name, $value) }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" class="input" @required($required)>
            <option value="">— pilih —</option>
            @foreach($options as $k => $v)
                <option value="{{ $k }}" @selected((string) old($name, $value) === (string) $k)>{{ $v }}</option>
            @endforeach
        </select>
    @elseif($type === 'rupiah')
        <input id="{{ $name }}" type="text" inputmode="numeric" data-rupiah name="{{ $name }}" value="{{ old($name, $value) }}" placeholder="{{ $placeholder ?? 'Contoh: 100.000' }}" class="input font-bold" @required($required)>
    @else
        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" class="input" @required($required)>
    @endif
    @if($hint)<p class="mt-1.5 text-xs text-stone-400">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
</div>
