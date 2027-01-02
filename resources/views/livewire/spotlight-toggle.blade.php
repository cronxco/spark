<button
  type="button"
  class="btn btn-ghost h-11 min-w-11 px-3"
  aria-label="Search"
  title="Search"
  wire:click="$dispatch('spotlight.toggle')"
  data-hotkey="/">
  <x-icon name="fas.magnifying-glass" class="size-5" aria-hidden="true" />
  <span class="hidden lg:inline">Search</span>
</button>
