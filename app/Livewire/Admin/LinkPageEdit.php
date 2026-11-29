<?php

namespace App\Livewire\Admin;

use App\Models\Link;
use App\Models\Page;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class LinkPageEdit extends Component
{
    #[Locked]
    public int $pageID;

    public string $title;

    public string $description;

    /** @var list<string> */
    public array $groups = [];

    public bool $isPublic;

    /** @var Collection<int, \stdClass> */
    public Collection $links;

    public function mount(int $id): void
    {
        $this->pageID = $id;
    }

    public function render(): View
    {
        $page = DB::table('pages')->where('id', $this->pageID)->first();
        if ($page === null) {
            abort(404);
        }

        $user = auth()->user();
        if ($user === null) {
            abort(403);
        }

        $userGroups = json_decode($user->groups);
        if (! in_array(config('app.group_admin'), $userGroups)) {
            // Check if one of the groups the user belongs to is allowed to edit the page
            $matchingGroupExists = false;
            foreach ($userGroups as $group) {
                if (in_array($group, json_decode($page->groups))) {
                    $matchingGroupExists = true;
                }
            }
            // If no matching group exist throw a 403 Forbidden error
            if (! $matchingGroupExists) {
                abort(403);
            }
        }

        $this->title = $page->title;
        $this->description = $page->description;
        $this->groups = json_decode($page->groups);
        $this->isPublic = $page->public;

        $links = DB::table('links')->select('id', 'title', 'description', 'link', 'symbol', 'group')
            ->where('page', $this->pageID)
            ->orderBy('order')
            ->get();

        // Replace 0 and 1 from MariaDB with boolean values
        foreach ($links as $link) {
            if ((bool) $link->group) {
                $link->group = true;
            } else {
                $link->group = false;
            }
        }

        $this->links = $links;

        $allGroups = DB::table('groups')->orderBy('name')->get();

        return view('livewire.admin.link-page-edit', [
            'allGroups' => $allGroups,
        ]);
    }

    public function addItem(): RedirectResponse
    {
        $itemsCount = Link::where('page', $this->pageID)->count();
        if ($itemsCount === 0) {
            $position = 0;
        } else {
            $position = Link::where('page', $this->pageID)->max('order') + 1;
        }

        Link::create([
            'page' => $this->pageID,
            'title' => '',
            'description' => '',
            'link' => '',
            'symbol' => '',
            'group' => false,
            'order' => $position,
        ]);

        return redirect()->back();
    }

    public function removeItem(int $id): ?RedirectResponse
    {
        // Get the item
        $item = Link::where('id', $id)->where('page', $this->pageID)->first();

        if (! $item) {
            return null;
        }

        // Delete the item
        $item->delete();

        // Get all siblings of this item
        $siblings = Link::where('page', $this->pageID)
            ->orderBy('order')
            ->get();

        // Update the order
        foreach ($siblings as $index => $s) {
            $s->update([
                'order' => $index,
            ]);
        }

        return redirect()->back();
    }

    public function sortItems(int $id, int $position): void
    {
        $movedItem = Link::where('id', $id)->where('page', $this->pageID)->first();
        if (! $movedItem) {
            return;
        }

        $oldPosition = $movedItem->order;
        $newPosition = $position;

        // Get all items
        $allItems = Link::where('page', $this->pageID)
            ->orderBy('order')
            ->get();

        if ($oldPosition < $newPosition) {
            // Moving down - shift items between oldPosition+1 and newPosition down by 1
            foreach ($allItems as $item) {
                if ($item->id !== $id && $item->order > $oldPosition && $item->order <= $newPosition) {
                    $item->update(['order' => $item->order - 1]);
                }
            }
        } elseif ($oldPosition > $newPosition) {
            // Moving up - shift items between newPosition and oldPosition-1 up by 1
            foreach ($allItems as $item) {
                if ($item->id !== $id && $item->order >= $newPosition && $item->order < $oldPosition) {
                    $item->update(['order' => $item->order + 1]);
                }
            }
        }

        // Set moved item to new position
        $movedItem->update(['order' => $newPosition]);
    }

    public function updateItem(int $key): void
    {
        $link = $this->links->get($key);
        if ($link === null) {
            return;
        }

        Link::updateOrCreate(
            [
                'id' => $link->id,
            ],
            [
                'title' => $link->title,
                'description' => $link->description,
                'link' => $link->link,
                'symbol' => $link->symbol,
                'group' => $link->group,
            ]
        );

        Flux::toast(variant: 'success', text: __('admin.itemUpdated'));
    }

    public function updatePage(): void
    {
        // dd(json_encode($this->groups));
        Page::updateOrCreate(
            [
                'id' => $this->pageID,
            ],
            [
                'title' => $this->title,
                'description' => $this->description,
                'groups' => json_encode($this->groups),
                'public' => $this->isPublic,
            ]
        );

        Flux::toast(variant: 'success', text: __('admin.pageUpdated'));
    }

    public function deletePage(): void
    {
        Link::where('page', $this->pageID)->delete();
        Page::destroy($this->pageID);
        Flux::toast(variant: 'success', text: __('admin.pageDeleted'));
        $this->redirect('/admin', navigate: true);
    }
}
