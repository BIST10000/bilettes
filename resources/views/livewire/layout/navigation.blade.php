<?php

use App\Enums\UserRole;
use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }
}; ?>

<nav class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex h-16 items-center justify-between">
        <a href="{{ route('home') }}" wire:navigate><x-application-logo class="block h-9 w-auto fill-current text-gray-800" /></a>
        <div class="flex items-center gap-5 text-sm">
            @if(auth()->user()->role === UserRole::Admin)
                <a href="{{ route('admin.events.index') }}" class="font-semibold text-green-900">Админ-панель</a>
            @endif
            <a href="{{ route('profile') }}" wire:navigate>Профиль</a>
            <button wire:click="logout" class="text-gray-600 hover:text-gray-900">Выйти</button>
        </div>
    </div>
</nav>
