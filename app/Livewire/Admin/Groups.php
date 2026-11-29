<?php

namespace App\Livewire\Admin;

use App\Models\Group;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Groups extends Component
{
    /** @var Collection<int, \stdClass> */
    public Collection $groups;

    public function render(): View
    {
        $groups = DB::table('groups')->get();
        $this->groups = $groups;

        return view('livewire.admin.groups');
    }

    public function createGroup(): void
    {
        Group::create([
            'name' => '',
            'identifier' => '',
        ]);
    }

    public function updateGroup(int $key): void
    {
        $group = $this->groups->get($key);
        if ($group === null) {
            return;
        }

        Group::updateOrCreate(
            [
                'id' => $group->id,
            ],
            [
                'name' => $group->name,
                'identifier' => $group->identifier,
            ]
        );

        Flux::toast(variant: 'success', text: __('admin.groupUpdated'));
    }

    public function deleteGroup(int $key): void
    {
        Group::destroy($key);
    }
}
