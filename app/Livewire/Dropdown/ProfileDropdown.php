<?php

namespace App\Livewire\Dropdown;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class ProfileDropdown extends Component
{
    public function render(): View
    {
        return view('livewire.dropdown.profile-dropdown');
    }
}
