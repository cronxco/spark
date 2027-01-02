{{--
    A button that asks before something is lost for good (CDF 12.13).
    The slot says what goes and what stays. wire: and x-on: attributes run when the
    person confirms; every other attribute goes on the button that opens the question.
    Pass form="id" to submit an ordinary form instead. Don't put this inside a dropdown:
    the closed menu would hide the question too.
--}}
@props([
    'title',
    'confirm',
    'cancel' => 'Keep it',
    'label' => null,
    'icon' => null,
    'form' => null,
])

@php
    $action = $attributes->filter(fn ($value, $key) => Str::startsWith($key, ['wire:', 'x-on:']) && $key !== 'wire:key');
    $trigger = $attributes->reject(fn ($value, $key) => Str::startsWith($key, ['wire:', 'x-on:']));
    $id = 'confirm-' . md5($title . $confirm . $form . $action);
@endphp

<div class="contents" @if ($attributes->has('wire:key')) wire:key="{{ $attributes->get('wire:key') }}" @endif>
    <button
        type="button"
        aria-haspopup="dialog"
        @if (! $label) aria-label="{{ $confirm }}" title="{{ $confirm }}" @endif
        onclick="this.nextElementSibling.showModal()"
        {{ $trigger->class(['btn']) }}>
        @if ($icon)
            <x-icon :name="$icon" class="size-4" aria-hidden="true" />
        @endif
        {{ $label }}
    </button>
    <dialog class="modal text-left font-normal whitespace-normal" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-text" wire:ignore.self>
        <div class="modal-box bg-base-raised shadow-floating">
            <h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $title }}</h2>
            <p id="{{ $id }}-text" class="mt-2 text-sm text-base-content/70">{{ $slot }}</p>
            <div class="modal-action">
                <button type="button" class="btn btn-ghost h-11" onclick="this.closest('dialog').close()" autofocus>{{ $cancel }}</button>
                <button
                    type="{{ $form ? 'submit' : 'button' }}"
                    @if ($form) form="{{ $form }}" @endif
                    class="btn btn-error h-11"
                    onclick="this.closest('dialog').close()"
                    {{ $action }}>{{ $confirm }}</button>
            </div>
        </div>
        <div class="modal-backdrop">
            <button type="button" tabindex="-1" aria-hidden="true" onclick="this.closest('dialog').close()">Close</button>
        </div>
    </dialog>
</div>
