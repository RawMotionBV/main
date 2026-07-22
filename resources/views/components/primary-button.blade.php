<button {{ $attributes->merge(['type' => 'submit', 'class' => 'gc-btn-primary !w-auto shrink-0 inline-flex justify-center px-5']) }}>
    {{ $slot }}
</button>
