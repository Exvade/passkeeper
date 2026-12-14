@props(['name' => 'pin', 'label' => 'PIN', 'focus' => false, 'hideLabel' => false])
@php $message = ($errors ?? null)?->first($name); @endphp
<div class="field {{ $message ? 'has-error' : '' }}">
    <label for="{{ $attributes->get('id', $name) }}" @class(['sr-only' => $hideLabel])>{{ $label }}</label>
    <div class="pin">
        <input type="password" id="{{ $attributes->get('id', $name) }}" name="{{ $name }}" inputmode="numeric"
            maxlength="6" autocomplete="off" data-1p-ignore data-lpignore="true" data-label="{{ $label }}" required
            @if ($focus) autofocus @endif>
        <div class="pin-cells" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
    </div>
    <p class="err" role="alert">{{ $message }}</p>
</div>
