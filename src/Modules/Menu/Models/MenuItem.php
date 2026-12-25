<?php

namespace Nasirkhan\ModuleManager\Modules\Menu\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Nasirkhan\ModuleManager\Modules\Menu\database\factories\MenuItemFactory;

class MenuItem extends BaseModel
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'menu_items';

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected function casts(): array
    {
        return [
            'route_parameters' => 'array',
            'html_attributes' => 'array',
            'permissions' => 'array',
            'roles' => 'array',
            'custom_data' => 'array',
            'opens_new_tab' => 'boolean',
            'display_settings' => 'array',
            'is_visible' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the menu that owns the menu item.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * Get the parent menu item.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    /**
     * Get the child menu items.
     */
    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * Get all descendants (recursive children).
     */
    public function descendants(): HasMany
    {
        return $this->children()->with('descendants');
    }

    /**
     * Scope: Get only root level items (no parent).
     */
    public function scopeRootLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope: Get only visible items.
     */
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true)
            ->where('is_active', true);
    }

    /**
     * Scope: Get menu items accessible by user with optimized permission checking.
     */
    public function scopeAccessibleByUser($query, $user = null)
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            // Guest users can only see items with no permissions
            return $query->whereNull('permissions');
        }

        // Authenticated users can see items with no permissions OR items they have permission for
        return $query->where(function ($q) {
            $q->whereNull('permissions')
                ->orWhere(function ($subQuery) {
                    // User needs ANY of the item's permissions using Laravel's can()
                    $subQuery->whereNotNull('permissions');
                    // This is complex to do in SQL, better to filter in PHP
                });
        });
    }

    /**
     * Scope: Get items by type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope: Get items by locale.
     */
    public function scopeByLocale($query, $locale)
    {
        return $query->where('locale', $locale);
    }

    /**
     * Check if menu item has children (without database query).
     * Use $item->children collection if already loaded, otherwise query database.
     */
    public function hasChildren(): bool
    {
        // If children relationship is loaded, use that
        if ($this->relationLoaded('children')) {
            return $this->children->isNotEmpty();
        }

        // Otherwise, query database (fallback)
        return $this->children()->count() > 0;
    }

    /**
     * Check if menu item is a dropdown (without database query if children loaded).
     */
    public function isDropdown(): bool
    {
        return $this->type === 'dropdown' || $this->hasChildren();
    }

    /**
     * Check if menu item is external link.
     */
    public function isExternal(): bool
    {
        return $this->type === 'external' ||
               (filter_var($this->url, FILTER_VALIDATE_URL) &&
                ! str_contains($this->url, config('app.url')));
    }

    /**
     * Get the full URL for the menu item.
     */
    public function getFullUrl(): ?string
    {
        // If URL is present, use it directly
        if (! empty($this->url)) {
            return $this->url;
        }

        // If URL is empty, fall back to route_name
        if (! empty($this->route_name)) {
            try {
                return route($this->route_name, $this->route_parameters ?? []);
            } catch (\Exception $e) {
                // If route doesn't exist, return placeholder
                return '#';
            }
        }

        // If both URL and route_name are empty, return placeholder
        return '#';
    }

    /**
     * Check if current menu item is active based on current route.
     */
    public function isCurrentlyActive(): bool
    {
        $currentRoute = request()->route();

        if (! $currentRoute) {
            return false;
        }

        // Check if route name matches
        if ($this->route_name && $currentRoute->getName() === $this->route_name) {
            $parametersMatch = true;

            foreach (($this->route_parameters ?? []) as $key => $value) {
                if ((string) $currentRoute->parameter($key) !== (string) $value) {
                    $parametersMatch = false;
                    break;
                }
            }

            if ($parametersMatch) {
                return true;
            }
        }

        // Check if URL matches
        if ($this->url && request()->is(trim($this->url, '/'))) {
            return true;
        }

        // Check if any child is active
        return $this->children->contains(function ($child) {
            return $child->isCurrentlyActive();
        });
    }

    /**
     * Check if menu item is visible based on time conditions.
     */
    /**
     * Whether to render the icon for this item.
     * Defaults to false so existing rows (null display_settings) show text only.
     */
    public function shouldShowIcon(): bool
    {
        return (bool) ($this->display_settings['show_icon'] ?? false);
    }

    /**
     * Whether to render the text label for this item.
     * Defaults to true so existing rows (null display_settings) show text only.
     */
    public function shouldShowText(): bool
    {
        return (bool) ($this->display_settings['show_text'] ?? true);
    }

    /**
     * Get the display title (using 'name' field from database).
     */
    public function getDisplayTitle(): string
    {
        return $this->name ?? '';
    }

    /**
     * Set the display title (maps to 'name' field).
     */
    public function setDisplayTitle(?string $title): void
    {
        $this->name = $title;
    }

    /**
     * Check if user has permission to see this menu item.
     *
     * Logic:
     *  - No permissions AND no roles → hidden from all authenticated users.
     *    Gate::before in AppServiceProvider transparently bypasses this for super admin
     *    (they can('__admin_only__') hits Gate::before → true).
     *  - Permissions set → passes if user has ANY one (via Laravel Gate, respects Gate::before).
     *  - Roles set       → passes if user has ANY one (via Spatie hasRole).
     *  - Both set        → passes if EITHER group passes (OR logic).
     */
    public function userCanSee($user = null): bool
    {
        $user = $user ?? Auth::user();

        // Guests never see any menu items
        if (! $user) {
            return false;
        }

        $hasPermissions = $this->permissions && is_array($this->permissions) && ! empty($this->permissions);
        $hasRoles = $this->roles && is_array($this->roles) && ! empty($this->roles);

        // No explicit access configured: use a Gate sentinel so Gate::before can authorize
        // super admin automatically. Any non-super-admin fails because '__admin_only__'
        // is not a Spatie permission, so Gate falls through to false.
        if (! $hasPermissions && ! $hasRoles) {
            return $user->can('__admin_only__');
        }

        // Check permissions via Laravel Gate (Gate::before gives super admin automatic access)
        if ($hasPermissions) {
            foreach ($this->permissions as $permission) {
                if ($user->can($permission)) {
                    return true;
                }
            }
        }

        // Check roles via Spatie
        if ($hasRoles) {
            foreach ($this->roles as $role) {
                if ($user->hasRole($role)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get menu item with all visibility checks.
     */
    public function scopeAccessible($query, $user = null)
    {
        return $query->visible();
    }

    /**
     * Create a new factory instance for the model.
     *
     * @return Factory
     */
    protected static function newFactory()
    {
        return MenuItemFactory::new();
    }
}
